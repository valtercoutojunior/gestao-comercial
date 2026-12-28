<?php

namespace App\Models;

use App\Database\Conexao;
use App\Database\Model;
use PDO;

class ProdutoPrecoHistoricoModel extends Model
{
    protected string $tabela = 'produto_preco_historico';
    protected string $chavePrimaria = 'id';
    public string $colunaAtualizadoEm = '';

    protected ?array $fillable = [
        'empresa_id',
        'produto_id',
        'usuario_id',
        'preco_custo_anterior',
        'preco_custo_novo',
        'preco_venda_anterior',
        'preco_venda_novo',
        'preco_promocional_anterior',
        'preco_promocional_novo',
        'motivo',
    ];

    public function casts(): array
    {
        return [
            'id'                         => 'int',
            'empresa_id'                 => 'int',
            'produto_id'                 => 'int',
            'usuario_id'                 => 'int',
            'preco_custo_anterior'       => 'float',
            'preco_custo_novo'           => 'float',
            'preco_venda_anterior'       => 'float',
            'preco_venda_novo'           => 'float',
            'preco_promocional_anterior' => 'float',
            'preco_promocional_novo'     => 'float',
            'cadastrado_em'              => 'datetime',
        ];
    }

    public static function registrarAlteracao(
        int $empresaId,
        int $produtoId,
        ?int $usuarioId,
        ?float $custoAnterior,
        float $custoNovo,
        ?float $vendaAnterior,
        float $vendaNovo,
        ?float $promoAnterior,
        ?float $promoNovo,
        ?string $motivo = null
    ): bool {
        $registro = new self();
        $registro->fill([
            'empresa_id'                 => $empresaId,
            'produto_id'                 => $produtoId,
            'usuario_id'                 => $usuarioId,
            'preco_custo_anterior'       => $custoAnterior !== null ? number_format($custoAnterior, 4, '.', '') : null,
            'preco_custo_novo'           => number_format($custoNovo, 4, '.', ''),
            'preco_venda_anterior'       => $vendaAnterior !== null ? number_format($vendaAnterior, 2, '.', '') : null,
            'preco_venda_novo'           => number_format($vendaNovo, 2, '.', ''),
            'preco_promocional_anterior' => $promoAnterior !== null ? number_format($promoAnterior, 2, '.', '') : null,
            'preco_promocional_novo'     => $promoNovo !== null ? number_format($promoNovo, 2, '.', '') : null,
            'motivo'                     => $motivo ? mb_substr(trim($motivo), 0, 255) : null,
        ]);

        return $registro->salvar();
    }

    /**
     * @return array<int, object>
     */
    public function listarPorProduto(int $produtoId, int $empresaId): array
    {
        $sql = "SELECT h.*, u.nome AS usuario_nome
                FROM produto_preco_historico h
                LEFT JOIN usuarios u ON u.id = h.usuario_id
                WHERE h.empresa_id = :empresa_id
                  AND h.produto_id = :produto_id
                ORDER BY h.cadastrado_em DESC, h.id DESC";

        $stmt = Conexao::getInstancia()->prepare($sql);
        $stmt->execute([
            'empresa_id' => $empresaId,
            'produto_id' => $produtoId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_OBJ) ?: [];
    }
}
