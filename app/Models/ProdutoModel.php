<?php

namespace App\Models;

use App\Database\Conexao;
use App\Database\Model;
use PDO;

class ProdutoModel extends Model
{
    protected string $tabela = 'produtos';
    protected string $chavePrimaria = 'id';

    protected ?array $fillable = [
        'empresa_id',
        'produto_categoria_id',
        'produto_marca_id',
        'unidade_id',
        'codigo',
        'codigo_barras',
        'nome',
        'descricao',
        'tipo',
        'controla_estoque',
        'preco_custo',
        'preco_venda',
        'preco_promocional',
        'promocao_inicio',
        'promocao_fim',
        'estoque_minimo',
        'estoque_maximo',
        'localizacao',
        'observacoes',
        'status',
        'deletado_em',
    ];

    public function casts(): array
    {
        return [
            'id'                   => 'int',
            'empresa_id'           => 'int',
            'produto_categoria_id' => 'int',
            'produto_marca_id'     => 'int',
            'unidade_id'           => 'int',
            'controla_estoque'     => 'bool',
            'preco_custo'          => 'float',
            'preco_venda'          => 'float',
            'preco_promocional'    => 'float',
            'estoque_minimo'       => 'float',
            'estoque_maximo'       => 'float',
            'promocao_inicio'      => 'datetime',
            'promocao_fim'         => 'datetime',
            'cadastrado_em'        => 'datetime',
            'atualizado_em'        => 'datetime',
            'deletado_em'          => 'datetime',
        ];
    }

    protected function saving(): void
    {
        foreach (['codigo', 'codigo_barras', 'nome', 'descricao', 'localizacao', 'observacoes'] as $campo) {
            $valor = $this->getAttribute($campo);
            if (is_string($valor)) {
                $valor = trim($valor);
                if ($campo === 'codigo' && $valor !== '') {
                    $valor = mb_strtoupper($valor, 'UTF-8');
                }
                $this->setAttribute($campo, $valor === '' ? null : $valor);
            }
        }

        foreach (['produto_categoria_id', 'produto_marca_id'] as $fkOpcional) {
            $valor = $this->getAttribute($fkOpcional);
            if ($valor === '' || $valor === 0 || $valor === '0') {
                $this->setAttribute($fkOpcional, null);
            } elseif ($valor !== null) {
                $this->setAttribute($fkOpcional, (int) $valor);
            }
        }

        $tipo = (string) ($this->getAttribute('tipo') ?? 'produto');
        $this->tipo = in_array($tipo, ['produto', 'servico'], true) ? $tipo : 'produto';

        if ($this->tipo === 'servico') {
            $this->controla_estoque = 0;
        } else {
            $this->controla_estoque = !empty($this->getAttribute('controla_estoque')) ? 1 : 0;
        }

        $status = (string) ($this->getAttribute('status') ?? 'ativa');
        $this->status = in_array($status, ['ativa', 'inativa'], true) ? $status : 'ativa';

        $this->preco_custo = number_format(max(0, (float) ($this->getAttribute('preco_custo') ?? 0)), 4, '.', '');
        $this->preco_venda = number_format(max(0, (float) ($this->getAttribute('preco_venda') ?? 0)), 2, '.', '');

        $promo = $this->getAttribute('preco_promocional');
        if ($promo === null || $promo === '' || (float) $promo <= 0) {
            $this->preco_promocional = null;
            $this->promocao_inicio = null;
            $this->promocao_fim = null;
        } else {
            $this->preco_promocional = number_format((float) $promo, 2, '.', '');
        }

        $this->estoque_minimo = number_format(max(0, (float) ($this->getAttribute('estoque_minimo') ?? 0)), 4, '.', '');

        $max = $this->getAttribute('estoque_maximo');
        $this->estoque_maximo = ($max === null || $max === '')
            ? null
            : number_format(max(0, (float) $max), 4, '.', '');
    }

    public function buscarPorId(int $id, ?int $empresaId = null): ?static
    {
        if ($empresaId === null || $empresaId <= 0) {
            return null;
        }

        return $this->newQuery()
            ->where('id', $id)
            ->where('empresa_id', $empresaId)
            ->whereNull('deletado_em')
            ->first();
    }

    public function buscarComDeletados(int $id, int $empresaId): ?static
    {
        return $this->newQuery()
            ->where('id', $id)
            ->where('empresa_id', $empresaId)
            ->first();
    }

    public function buscarDetalhado(int $id, int $empresaId): ?object
    {
        $sql = "SELECT p.*,
                       c.nome AS categoria_nome,
                       c.parent_id AS categoria_parent_id,
                       cp.nome AS categoria_pai_nome,
                       m.nome AS marca_nome,
                       u.nome AS unidade_nome,
                       u.sigla AS unidade_sigla,
                       img.arquivo AS imagem_principal,
                       img.miniatura AS imagem_miniatura
                FROM produtos p
                LEFT JOIN produto_categorias c ON c.id = p.produto_categoria_id AND c.empresa_id = p.empresa_id
                LEFT JOIN produto_categorias cp ON cp.id = c.parent_id AND cp.empresa_id = c.empresa_id
                LEFT JOIN produto_marcas m ON m.id = p.produto_marca_id AND m.empresa_id = p.empresa_id
                LEFT JOIN unidades u ON u.id = p.unidade_id
                LEFT JOIN produto_imagens img ON img.produto_id = p.id AND img.empresa_id = p.empresa_id AND img.principal = 1
                WHERE p.id = :id
                  AND p.empresa_id = :empresa_id
                  AND p.deletado_em IS NULL
                LIMIT 1";

        $stmt = Conexao::getInstancia()->prepare($sql);
        $stmt->execute([
            'id'         => $id,
            'empresa_id' => $empresaId,
        ]);

        $linha = $stmt->fetch(PDO::FETCH_OBJ);

        return $linha ? $this->enriquecerLinha($linha) : null;
    }

    public function buscarPorCodigo(string $codigo, int $empresaId, ?int $ignorarId = null): ?static
    {
        $query = $this->newQuery()
            ->where('empresa_id', $empresaId)
            ->where('codigo', mb_strtoupper(trim($codigo), 'UTF-8'))
            ->whereNull('deletado_em');

        if ($ignorarId !== null && $ignorarId > 0) {
            $query->where('id', '!=', $ignorarId);
        }

        return $query->first();
    }

    public function existeCodigo(string $codigo, int $empresaId, ?int $ignorarId = null): bool
    {
        return $this->buscarPorCodigo($codigo, $empresaId, $ignorarId) !== null;
    }

    public function existeCodigoBarras(string $codigoBarras, int $empresaId, ?int $ignorarId = null): bool
    {
        $codigoBarras = trim($codigoBarras);
        if ($codigoBarras === '') {
            return false;
        }

        $query = $this->newQuery()
            ->where('empresa_id', $empresaId)
            ->where('codigo_barras', $codigoBarras)
            ->whereNull('deletado_em');

        if ($ignorarId !== null && $ignorarId > 0) {
            $query->where('id', '!=', $ignorarId);
        }

        return $query->existe();
    }

    /**
     * @param array<string, mixed> $filtros
     * @return array{dados: array<int, object>, total: int, pagina: int, porPagina: int, totalPaginas: int}
     */
    public function listarFiltrado(int $empresaId, array $filtros = [], int $pagina = 1, int $porPagina = 12): array
    {
        $pagina = max(1, $pagina);
        $porPagina = max(1, min(100, $porPagina));

        [$whereSql, $params] = $this->montarFiltros($empresaId, $filtros);
        $ordenacao = $this->ordenacaoSql((string) ($filtros['ordenar'] ?? 'nome_asc'));

        $db = Conexao::getInstancia();

        $sqlCount = "SELECT COUNT(*)
                     FROM produtos p
                     LEFT JOIN produto_categorias c ON c.id = p.produto_categoria_id AND c.empresa_id = p.empresa_id
                     WHERE {$whereSql}";

        $stmtCount = $db->prepare($sqlCount);
        $stmtCount->execute($params);
        $total = (int) $stmtCount->fetchColumn();

        $totalPaginas = max(1, (int) ceil($total / $porPagina));
        if ($pagina > $totalPaginas) {
            $pagina = $totalPaginas;
        }

        $offset = ($pagina - 1) * $porPagina;

        $sql = "SELECT p.*,
                       c.nome AS categoria_nome,
                       cp.nome AS categoria_pai_nome,
                       m.nome AS marca_nome,
                       u.nome AS unidade_nome,
                       u.sigla AS unidade_sigla,
                       img.arquivo AS imagem_principal,
                       img.miniatura AS imagem_miniatura,
                       (SELECT COUNT(*) FROM produto_imagens pi WHERE pi.produto_id = p.id AND pi.empresa_id = p.empresa_id) AS total_imagens
                FROM produtos p
                LEFT JOIN produto_categorias c ON c.id = p.produto_categoria_id AND c.empresa_id = p.empresa_id
                LEFT JOIN produto_categorias cp ON cp.id = c.parent_id AND cp.empresa_id = c.empresa_id
                LEFT JOIN produto_marcas m ON m.id = p.produto_marca_id AND m.empresa_id = p.empresa_id
                LEFT JOIN unidades u ON u.id = p.unidade_id
                LEFT JOIN produto_imagens img ON img.produto_id = p.id AND img.empresa_id = p.empresa_id AND img.principal = 1
                WHERE {$whereSql}
                ORDER BY {$ordenacao}
                LIMIT {$porPagina} OFFSET {$offset}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $dados = array_map(fn(object $linha) => $this->enriquecerLinha($linha), $stmt->fetchAll(PDO::FETCH_OBJ) ?: []);

        return [
            'dados'        => $dados,
            'total'        => $total,
            'pagina'       => $pagina,
            'porPagina'    => $porPagina,
            'totalPaginas' => $totalPaginas,
        ];
    }

    /**
     * @param array<string, mixed> $filtros
     * @return array<int, object>
     */
    public function listarParaExportacao(int $empresaId, array $filtros = []): array
    {
        [$whereSql, $params] = $this->montarFiltros($empresaId, $filtros);

        $sql = "SELECT p.*,
                       c.nome AS categoria_nome,
                       cp.nome AS categoria_pai_nome,
                       m.nome AS marca_nome,
                       u.sigla AS unidade_sigla,
                       u.nome AS unidade_nome
                FROM produtos p
                LEFT JOIN produto_categorias c ON c.id = p.produto_categoria_id AND c.empresa_id = p.empresa_id
                LEFT JOIN produto_categorias cp ON cp.id = c.parent_id AND cp.empresa_id = c.empresa_id
                LEFT JOIN produto_marcas m ON m.id = p.produto_marca_id AND m.empresa_id = p.empresa_id
                LEFT JOIN unidades u ON u.id = p.unidade_id
                WHERE {$whereSql}
                ORDER BY p.nome ASC, p.id ASC";

        $stmt = Conexao::getInstancia()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_OBJ) ?: [];
    }

    /**
     * @return array<int, object>
     */
    public function listarDeletados(int $empresaId): array
    {
        $sql = "SELECT p.*,
                       c.nome AS categoria_nome,
                       m.nome AS marca_nome,
                       u.sigla AS unidade_sigla
                FROM produtos p
                LEFT JOIN produto_categorias c ON c.id = p.produto_categoria_id AND c.empresa_id = p.empresa_id
                LEFT JOIN produto_marcas m ON m.id = p.produto_marca_id AND m.empresa_id = p.empresa_id
                LEFT JOIN unidades u ON u.id = p.unidade_id
                WHERE p.empresa_id = :empresa_id
                  AND p.deletado_em IS NOT NULL
                ORDER BY p.deletado_em DESC, p.id DESC";

        $stmt = Conexao::getInstancia()->prepare($sql);
        $stmt->execute(['empresa_id' => $empresaId]);

        return $stmt->fetchAll(PDO::FETCH_OBJ) ?: [];
    }

    public function moverParaLixeira(int $id, int $empresaId): bool
    {
        $produto = $this->buscarPorId($id, $empresaId);
        if (!$produto) {
            return false;
        }

        $produto->deletado_em = date('Y-m-d H:i:s');

        return $produto->salvar();
    }

    public function restaurar(int $id, int $empresaId): bool
    {
        $produto = $this->buscarComDeletados($id, $empresaId);
        if (!$produto) {
            return false;
        }

        $produto->deletado_em = null;

        return $produto->salvar();
    }

    public function excluirPermanente(int $id, int $empresaId): bool
    {
        $produto = $this->buscarComDeletados($id, $empresaId);
        if (!$produto) {
            return false;
        }

        return (bool) $produto->deletar();
    }

    public function alternarStatus(int $id, int $empresaId): ?string
    {
        $produto = $this->buscarPorId($id, $empresaId);
        if (!$produto) {
            return null;
        }

        $novo = $produto->status === 'ativa' ? 'inativa' : 'ativa';
        $produto->status = $novo;

        return $produto->salvar() ? $novo : null;
    }

    /**
     * @param array<string, mixed> $filtros
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function montarFiltros(int $empresaId, array $filtros): array
    {
        $condicoes = ['p.empresa_id = :empresa_id', 'p.deletado_em IS NULL'];
        $params = ['empresa_id' => $empresaId];

        $busca = trim((string) ($filtros['q'] ?? ''));
        if ($busca !== '') {
            $condicoes[] = '(p.nome LIKE :q_nome OR p.codigo LIKE :q_codigo OR p.codigo_barras LIKE :q_barras)';
            $termo = '%' . $busca . '%';
            $params['q_nome'] = $termo;
            $params['q_codigo'] = $termo;
            $params['q_barras'] = $termo;
        }

        $categoriaId = (int) ($filtros['categoria_id'] ?? 0);
        if ($categoriaId > 0) {
            $condicoes[] = '(p.produto_categoria_id = :categoria_id OR c.parent_id = :categoria_parent_id)';
            $params['categoria_id'] = $categoriaId;
            $params['categoria_parent_id'] = $categoriaId;
        }

        $marcaId = (int) ($filtros['marca_id'] ?? 0);
        if ($marcaId > 0) {
            $condicoes[] = 'p.produto_marca_id = :marca_id';
            $params['marca_id'] = $marcaId;
        }

        $unidadeId = (int) ($filtros['unidade_id'] ?? 0);
        if ($unidadeId > 0) {
            $condicoes[] = 'p.unidade_id = :unidade_id';
            $params['unidade_id'] = $unidadeId;
        }

        $tipo = (string) ($filtros['tipo'] ?? '');
        if (in_array($tipo, ['produto', 'servico'], true)) {
            $condicoes[] = 'p.tipo = :tipo';
            $params['tipo'] = $tipo;
        }

        $status = (string) ($filtros['status'] ?? '');
        if (in_array($status, ['ativa', 'inativa'], true)) {
            $condicoes[] = 'p.status = :status';
            $params['status'] = $status;
        }

        if (!empty($filtros['promocao'])) {
            $condicoes[] = 'p.preco_promocional IS NOT NULL AND p.preco_promocional > 0'
                . ' AND (p.promocao_inicio IS NULL OR p.promocao_inicio <= NOW())'
                . ' AND (p.promocao_fim IS NULL OR p.promocao_fim >= NOW())';
        }

        return [implode(' AND ', $condicoes), $params];
    }

    private function ordenacaoSql(string $ordenar): string
    {
        return match ($ordenar) {
            'nome_desc'  => 'p.nome DESC, p.id DESC',
            'codigo_asc' => 'p.codigo ASC, p.id ASC',
            'preco_asc'  => 'p.preco_venda ASC, p.nome ASC',
            'preco_desc' => 'p.preco_venda DESC, p.nome ASC',
            'recentes'   => 'p.cadastrado_em DESC, p.id DESC',
            default      => 'p.nome ASC, p.id ASC',
        };
    }

    private function enriquecerLinha(object $linha): object
    {
        $agora = date('Y-m-d H:i:s');
        $promo = $linha->preco_promocional !== null ? (float) $linha->preco_promocional : null;
        $inicioOk = empty($linha->promocao_inicio) || (string) $linha->promocao_inicio <= $agora;
        $fimOk = empty($linha->promocao_fim) || (string) $linha->promocao_fim >= $agora;

        $linha->promocao_ativa = ($promo !== null && $promo > 0 && $inicioOk && $fimOk);
        $linha->preco_efetivo = $linha->promocao_ativa ? $promo : (float) $linha->preco_venda;
        $linha->categoria_completa = $linha->categoria_pai_nome
            ? $linha->categoria_pai_nome . ' > ' . $linha->categoria_nome
            : ($linha->categoria_nome ?? null);

        return $linha;
    }
}
