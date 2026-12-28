<?php

namespace App\Models;

use App\Database\Conexao;
use App\Database\Model;
use PDO;

class ProdutoImagemModel extends Model
{
    protected string $tabela = 'produto_imagens';
    protected string $chavePrimaria = 'id';

    protected ?array $fillable = [
        'empresa_id',
        'produto_id',
        'arquivo',
        'miniatura',
        'nome_original',
        'mime',
        'tamanho',
        'ordem',
        'principal',
        'texto_alternativo',
    ];

    public function casts(): array
    {
        return [
            'id'            => 'int',
            'empresa_id'    => 'int',
            'produto_id'    => 'int',
            'tamanho'       => 'int',
            'ordem'         => 'int',
            'principal'     => 'bool',
            'cadastrado_em' => 'datetime',
            'atualizado_em' => 'datetime',
        ];
    }

    /**
     * @return array<int, static>
     */
    public function listarPorProduto(int $produtoId, int $empresaId): array
    {
        return $this->newQuery()
            ->where('empresa_id', $empresaId)
            ->where('produto_id', $produtoId)
            ->orderBy('principal', 'DESC')
            ->orderBy('ordem', 'ASC')
            ->orderBy('id', 'ASC')
            ->get();
    }

    public function buscarPorId(int $id, ?int $empresaId = null): ?static
    {
        if ($empresaId === null || $empresaId <= 0) {
            return null;
        }

        return $this->newQuery()
            ->where('id', $id)
            ->where('empresa_id', $empresaId)
            ->first();
    }

    public function buscarPrincipal(int $produtoId, int $empresaId): ?static
    {
        return $this->newQuery()
            ->where('empresa_id', $empresaId)
            ->where('produto_id', $produtoId)
            ->where('principal', 1)
            ->first();
    }

    public function proximaOrdem(int $produtoId, int $empresaId): int
    {
        $stmt = Conexao::getInstancia()->prepare(
            'SELECT COALESCE(MAX(ordem), -1) + 1 FROM produto_imagens WHERE empresa_id = :empresa_id AND produto_id = :produto_id'
        );
        $stmt->execute([
            'empresa_id' => $empresaId,
            'produto_id' => $produtoId,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function contarPorProduto(int $produtoId, int $empresaId): int
    {
        return $this->newQuery()
            ->where('empresa_id', $empresaId)
            ->where('produto_id', $produtoId)
            ->count();
    }

    public function definirPrincipal(int $imagemId, int $produtoId, int $empresaId): bool
    {
        $db = Conexao::getInstancia();

        $check = $db->prepare(
            'SELECT id FROM produto_imagens WHERE id = :id AND produto_id = :produto_id AND empresa_id = :empresa_id'
        );
        $check->execute([
            'id'         => $imagemId,
            'produto_id' => $produtoId,
            'empresa_id' => $empresaId,
        ]);

        if (!$check->fetchColumn()) {
            return false;
        }

        $db->beginTransaction();

        try {
            $db->prepare(
                'UPDATE produto_imagens SET principal = 0 WHERE empresa_id = :empresa_id AND produto_id = :produto_id'
            )->execute([
                'empresa_id' => $empresaId,
                'produto_id' => $produtoId,
            ]);

            $db->prepare(
                'UPDATE produto_imagens SET principal = 1 WHERE id = :id AND empresa_id = :empresa_id AND produto_id = :produto_id'
            )->execute([
                'id'         => $imagemId,
                'empresa_id' => $empresaId,
                'produto_id' => $produtoId,
            ]);

            $db->commit();

            return true;
        } catch (\Throwable $e) {
            $db->rollBack();

            return false;
        }
    }
}
