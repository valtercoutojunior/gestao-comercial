<?php

namespace App\Models;

use App\Database\Conexao;
use PDO;

class ProdutoCategoriaModel extends CadastroBasicoModel
{
    protected string $tabela = 'produto_categorias';

    protected bool $porEmpresa = true;

    protected ?array $fillable = [
        'empresa_id',
        'parent_id',
        'nome',
        'descricao',
        'status',
    ];

    public function casts(): array
    {
        return [
            'id'            => 'int',
            'empresa_id'    => 'int',
            'parent_id'     => 'int',
            'cadastrado_em' => 'datetime',
            'atualizado_em' => 'datetime',
            'deletado_em'   => 'datetime',
        ];
    }

    protected function saving(): void
    {
        parent::saving();

        $parentId = $this->getAttribute('parent_id');
        if ($parentId === '' || $parentId === 0 || $parentId === '0') {
            $this->setAttribute('parent_id', null);
        } elseif ($parentId !== null) {
            $this->setAttribute('parent_id', (int) $parentId);
        }
    }

    /**
     * Lista categorias principais (sem parent_id) da empresa.
     *
     * @return array<int, static>
     */
    public function buscarPrincipais(?int $empresaId = null, ?int $ignorarId = null): array
    {
        $query = $this->aplicarEscopoEmpresa(
            $this->newQuery()->whereNull('deletado_em')->whereNull('parent_id'),
            $empresaId
        );

        if ($ignorarId !== null && $ignorarId > 0) {
            $query->where('id', '!=', $ignorarId);
        }

        return $query->orderBy('nome', 'ASC')->orderBy('id', 'ASC')->get();
    }

    /**
     * Lista todas as categorias da empresa ordenadas por hierarquia (pai → subcategoria).
     *
     * @return array<int, object>
     */
    public function buscarArvore(?int $empresaId = null, bool $apenasAtivas = false): array
    {
        $empId = $this->resolverEmpresaId($empresaId);
        $sql = "SELECT c.id, c.empresa_id, c.parent_id, c.nome, c.descricao, c.status,
                       c.cadastrado_em, c.atualizado_em, c.deletado_em,
                       p.nome AS parent_nome
                FROM produto_categorias c
                LEFT JOIN produto_categorias p ON p.id = c.parent_id AND p.empresa_id = c.empresa_id
                WHERE c.empresa_id = :empresa_id
                  AND c.deletado_em IS NULL";

        if ($apenasAtivas) {
            $sql .= " AND c.status = 'ativa'";
        }

        $sql .= " ORDER BY COALESCE(p.nome, c.nome) ASC, (c.parent_id IS NOT NULL) ASC, c.nome ASC";

        $stmt = Conexao::getInstancia()->prepare($sql);
        $stmt->execute(['empresa_id' => $empId]);
        $linhas = $stmt->fetchAll(PDO::FETCH_OBJ) ?: [];

        foreach ($linhas as $linha) {
            $linha->id = (int) $linha->id;
            $linha->empresa_id = (int) $linha->empresa_id;
            $linha->parent_id = $linha->parent_id !== null ? (int) $linha->parent_id : null;
            $linha->nivel = $linha->parent_id !== null ? 1 : 0;
            $linha->nome_hierarquico = $linha->parent_nome
                ? $linha->parent_nome . ' > ' . $linha->nome
                : $linha->nome;
        }

        return $linhas;
    }

    public function temSubcategorias(int $id, ?int $empresaId = null): bool
    {
        $empId = $this->resolverEmpresaId($empresaId);
        $stmt = Conexao::getInstancia()->prepare(
            "SELECT 1 FROM produto_categorias
             WHERE empresa_id = :empresa_id
               AND parent_id = :parent_id
               AND deletado_em IS NULL
             LIMIT 1"
        );
        $stmt->execute([
            'empresa_id' => $empId,
            'parent_id'  => $id,
        ]);

        return (bool) $stmt->fetchColumn();
    }
}
