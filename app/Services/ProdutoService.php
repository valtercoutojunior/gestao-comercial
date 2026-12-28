<?php

namespace App\Services;

use App\Core\Auditoria;
use App\Database\Conexao;
use App\Models\ProdutoCategoriaModel;
use App\Models\ProdutoImagemModel;
use App\Models\ProdutoMarcaModel;
use App\Models\ProdutoModel;
use App\Models\ProdutoPrecoHistoricoModel;
use App\Models\UnidadeModel;
use App\Requests\ProdutoRequest;
use PDO;

class ProdutoService
{
    private ProdutoModel $produtos;
    private ProdutoPrecoHistoricoModel $historico;

    public function __construct()
    {
        $this->produtos = new ProdutoModel();
        $this->historico = new ProdutoPrecoHistoricoModel();
    }

    public function criar(int $empresaId, array $dados, ?int $usuarioId = null): ?ProdutoModel
    {
        $motivo = trim((string) ($dados['motivo_preco'] ?? 'Cadastro inicial'));
        unset($dados['motivo_preco']);

        $dados['empresa_id'] = $empresaId;

        $db = Conexao::getInstancia();
        $db->beginTransaction();

        try {
            $produto = (new ProdutoModel())->fill($dados);
            if (!$produto->salvar()) {
                $db->rollBack();
                return null;
            }

            ProdutoPrecoHistoricoModel::registrarAlteracao(
                $empresaId,
                (int) $produto->id,
                $usuarioId,
                null,
                (float) $produto->preco_custo,
                null,
                (float) $produto->preco_venda,
                null,
                $produto->preco_promocional !== null ? (float) $produto->preco_promocional : null,
                $motivo !== '' ? $motivo : 'Cadastro inicial'
            );

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return null;
        }

        Auditoria::criar('produtos', (int) $produto->id, $this->snapshot($produto));

        return $produto;
    }

    public function atualizar(int $id, int $empresaId, array $dados, ?int $usuarioId = null): ?ProdutoModel
    {
        $produto = $this->produtos->buscarPorId($id, $empresaId);
        if (!$produto) {
            return null;
        }

        $motivo = trim((string) ($dados['motivo_preco'] ?? ''));
        unset($dados['motivo_preco'], $dados['empresa_id']);

        $antes = $this->snapshot($produto);
        $custoAnt = (float) $produto->preco_custo;
        $vendaAnt = (float) $produto->preco_venda;
        $promoAnt = $produto->preco_promocional !== null ? (float) $produto->preco_promocional : null;

        $db = Conexao::getInstancia();
        $db->beginTransaction();

        try {
            $produto->fill($dados);
            if (!$produto->salvar()) {
                $db->rollBack();
                return null;
            }

            $custoNovo = (float) $produto->preco_custo;
            $vendaNovo = (float) $produto->preco_venda;
            $promoNovo = $produto->preco_promocional !== null ? (float) $produto->preco_promocional : null;

            $mudouPreco = abs($custoAnt - $custoNovo) > 0.00001
                || abs($vendaAnt - $vendaNovo) > 0.001
                || ($promoAnt === null) !== ($promoNovo === null)
                || ($promoAnt !== null && $promoNovo !== null && abs($promoAnt - $promoNovo) > 0.001);

            if ($mudouPreco) {
                ProdutoPrecoHistoricoModel::registrarAlteracao(
                    $empresaId,
                    $id,
                    $usuarioId,
                    $custoAnt,
                    $custoNovo,
                    $vendaAnt,
                    $vendaNovo,
                    $promoAnt,
                    $promoNovo,
                    $motivo !== '' ? $motivo : 'Alteração manual de preço'
                );
            }

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return null;
        }

        Auditoria::atualizar('produtos', $id, $antes, $this->snapshot($produto));

        return $produto;
    }

    public function moverParaLixeira(int $id, int $empresaId): bool
    {
        $produto = $this->produtos->buscarPorId($id, $empresaId);
        if (!$produto) {
            return false;
        }

        $antes = $this->snapshot($produto);

        if (!$this->produtos->moverParaLixeira($id, $empresaId)) {
            return false;
        }

        Auditoria::excluir('produtos', $id, $antes);

        return true;
    }

    public function restaurar(int $id, int $empresaId): bool
    {
        if (!$this->produtos->restaurar($id, $empresaId)) {
            return false;
        }

        Auditoria::registrar('restore', 'produtos', $id);

        return true;
    }

    public function excluirPermanente(int $id, int $empresaId, ?ProdutoImagemService $imagemService = null): bool
    {
        $produto = $this->produtos->buscarComDeletados($id, $empresaId);
        if (!$produto) {
            return false;
        }

        $antes = $this->snapshot($produto);
        $imagemService ??= new ProdutoImagemService();

        $imagens = (new ProdutoImagemModel())->listarPorProduto($id, $empresaId);
        foreach ($imagens as $img) {
            $imagemService->removerArquivosFisicos($img);
        }

        $db = Conexao::getInstancia();
        $db->beginTransaction();

        try {
            $db->prepare('DELETE FROM produto_imagens WHERE empresa_id = :empresa_id AND produto_id = :produto_id')
                ->execute(['empresa_id' => $empresaId, 'produto_id' => $id]);

            if (!$this->produtos->excluirPermanente($id, $empresaId)) {
                $db->rollBack();
                return false;
            }

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return false;
        }

        $imagemService->limparDiretorioProduto($empresaId, $id);
        Auditoria::excluir('produtos', $id, array_merge($antes, ['permanente' => true]));

        return true;
    }

    public function alternarStatus(int $id, int $empresaId): ?string
    {
        $produto = $this->produtos->buscarPorId($id, $empresaId);
        if (!$produto) {
            return null;
        }

        $antes = $produto->status;
        $novo = $this->produtos->alternarStatus($id, $empresaId);

        if ($novo !== null) {
            Auditoria::atualizar('produtos', $id, ['status' => $antes], ['status' => $novo]);
        }

        return $novo;
    }

    public function historicoPrecos(int $produtoId, int $empresaId): array
    {
        return $this->historico->listarPorProduto($produtoId, $empresaId);
    }

    /**
     * @return array<int, string>
     */
    public function cabecalhosCsv(): array
    {
        return [
            'codigo',
            'codigo_barras',
            'nome',
            'categoria',
            'subcategoria',
            'marca',
            'unidade_sigla',
            'tipo',
            'controla_estoque',
            'preco_custo',
            'preco_venda',
            'preco_promocional',
            'estoque_minimo',
            'estoque_maximo',
            'localizacao',
            'descricao',
            'status',
        ];
    }

    /**
     * @param array<string, mixed> $filtros
     */
    public function gerarCsv(int $empresaId, array $filtros = []): string
    {
        $linhas = $this->produtos->listarParaExportacao($empresaId, $filtros);
        $handle = fopen('php://temp', 'r+');

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $this->cabecalhosCsv(), ';', '"', '');

        foreach ($linhas as $p) {
            $categoria = $p->categoria_pai_nome ?: ($p->categoria_nome ?? '');
            $subcategoria = $p->categoria_pai_nome ? ($p->categoria_nome ?? '') : '';

            fputcsv($handle, [
                $p->codigo,
                $p->codigo_barras ?? '',
                $p->nome,
                $categoria,
                $subcategoria,
                $p->marca_nome ?? '',
                $p->unidade_sigla ?? '',
                $p->tipo,
                $p->controla_estoque ? '1' : '0',
                number_format((float) $p->preco_custo, 4, ',', ''),
                number_format((float) $p->preco_venda, 2, ',', ''),
                $p->preco_promocional !== null ? number_format((float) $p->preco_promocional, 2, ',', '') : '',
                number_format((float) $p->estoque_minimo, 4, ',', ''),
                $p->estoque_maximo !== null ? number_format((float) $p->estoque_maximo, 4, ',', '') : '',
                $p->localizacao ?? '',
                $p->descricao ?? '',
                $p->status,
            ], ';', '"', '');
        }

        rewind($handle);
        $conteudo = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $conteudo;
    }

    /**
     * Importa produtos a partir de um arquivo CSV.
     *
     * @return array{criados: int, atualizados: int, erros: array<int, string>}
     */
    public function importarCsv(int $empresaId, string $caminhoArquivo, ?int $usuarioId = null): array
    {
        $resultado = [
            'criados'     => 0,
            'atualizados' => 0,
            'erros'       => [],
        ];

        if (!is_file($caminhoArquivo)) {
            $resultado['erros'][] = 'Arquivo CSV não encontrado.';
            return $resultado;
        }

        $conteudo = file_get_contents($caminhoArquivo);
        if ($conteudo === false || trim($conteudo) === '') {
            $resultado['erros'][] = 'Arquivo CSV vazio.';
            return $resultado;
        }

        // Remove BOM UTF-8 se presente
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo) ?? $conteudo;

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $conteudo);
        rewind($handle);

        $primeiraLinha = fgets($handle);
        if ($primeiraLinha === false) {
            fclose($handle);
            $resultado['erros'][] = 'Arquivo CSV sem cabeçalho.';
            return $resultado;
        }

        $delimitador = substr_count($primeiraLinha, ';') >= substr_count($primeiraLinha, ',') ? ';' : ',';
        rewind($handle);

        $cabecalhoRaw = fgetcsv($handle, 0, $delimitador, '"', '');
        if (!is_array($cabecalhoRaw) || $cabecalhoRaw === []) {
            fclose($handle);
            $resultado['erros'][] = 'Cabeçalho CSV inválido.';
            return $resultado;
        }

        $cabecalho = array_map(
            static fn($c) => mb_strtolower(trim((string) $c), 'UTF-8'),
            $cabecalhoRaw
        );

        foreach (['codigo', 'nome', 'unidade_sigla', 'preco_venda'] as $obrigatoria) {
            if (!in_array($obrigatoria, $cabecalho, true)) {
                fclose($handle);
                $resultado['erros'][] = "Coluna obrigatória ausente no CSV: {$obrigatoria}.";
                return $resultado;
            }
        }

        $unidadesPorSigla = $this->mapaUnidadesPorSigla();
        $numeroLinha = 1;

        while (($linha = fgetcsv($handle, 0, $delimitador, '"', '')) !== false) {
            $numeroLinha++;

            if ($linha === [null] || count(array_filter($linha, fn($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $item = [];
            foreach ($cabecalho as $idx => $coluna) {
                $item[$coluna] = isset($linha[$idx]) ? trim((string) $linha[$idx]) : '';
            }

            $codigo = mb_strtoupper($item['codigo'] ?? '', 'UTF-8');
            $nome = $item['nome'] ?? '';
            $sigla = mb_strtoupper($item['unidade_sigla'] ?? '', 'UTF-8');

            if ($codigo === '' || $nome === '' || $sigla === '') {
                $resultado['erros'][] = "Linha {$numeroLinha}: código, nome e unidade_sigla são obrigatórios.";
                continue;
            }

            if (!isset($unidadesPorSigla[$sigla])) {
                $resultado['erros'][] = "Linha {$numeroLinha}: unidade '{$sigla}' não encontrada.";
                continue;
            }

            $existente = $this->produtos->buscarPorCodigo($codigo, $empresaId);

            $barras = $item['codigo_barras'] ?? '';
            if ($barras !== '' && $this->produtos->existeCodigoBarras($barras, $empresaId, $existente?->id)) {
                $resultado['erros'][] = "Linha {$numeroLinha}: código de barras '{$barras}' já está em uso.";
                continue;
            }

            $categoriaId = $this->resolverCategoria(
                $empresaId,
                $item['categoria'] ?? '',
                $item['subcategoria'] ?? ''
            );
            $marcaId = $this->resolverMarca($empresaId, $item['marca'] ?? '');

            $precoCusto = (float) ProdutoRequest::normalizarDecimal($item['preco_custo'] ?? '0');
            $precoVenda = (float) ProdutoRequest::normalizarDecimal($item['preco_venda'] ?? '0');
            $promoStr = $item['preco_promocional'] ?? '';
            $precoPromo = $promoStr !== '' ? (float) ProdutoRequest::normalizarDecimal($promoStr) : null;

            if ($precoCusto < 0 || $precoVenda < 0 || ($precoPromo !== null && $precoPromo < 0)) {
                $resultado['erros'][] = "Linha {$numeroLinha}: valores de preço não podem ser negativos.";
                continue;
            }

            if ($precoPromo !== null && $precoPromo > 0 && $precoVenda > 0 && $precoPromo >= $precoVenda) {
                $resultado['erros'][] = "Linha {$numeroLinha}: preço promocional deve ser menor que o preço de venda.";
                continue;
            }

            $tipo = in_array($item['tipo'] ?? '', ['produto', 'servico'], true) ? $item['tipo'] : 'produto';
            $status = in_array($item['status'] ?? '', ['ativa', 'inativa'], true) ? $item['status'] : 'ativa';
            $controlaRaw = mb_strtolower($item['controla_estoque'] ?? '1', 'UTF-8');
            $controla = in_array($controlaRaw, ['0', 'nao', 'não', 'false', 'n'], true) ? 0 : 1;

            $dados = [
                'codigo'               => $codigo,
                'codigo_barras'        => $barras !== '' ? $barras : null,
                'nome'                 => $nome,
                'produto_categoria_id' => $categoriaId,
                'produto_marca_id'     => $marcaId,
                'unidade_id'           => $unidadesPorSigla[$sigla],
                'tipo'                 => $tipo,
                'controla_estoque'     => $controla,
                'preco_custo'          => $precoCusto,
                'preco_venda'          => $precoVenda,
                'preco_promocional'    => $precoPromo,
                'estoque_minimo'       => (float) ProdutoRequest::normalizarDecimal($item['estoque_minimo'] ?? '0'),
                'estoque_maximo'       => ($item['estoque_maximo'] ?? '') !== ''
                    ? (float) ProdutoRequest::normalizarDecimal($item['estoque_maximo'])
                    : null,
                'localizacao'          => ($item['localizacao'] ?? '') !== '' ? $item['localizacao'] : null,
                'descricao'            => ($item['descricao'] ?? '') !== '' ? $item['descricao'] : null,
                'status'               => $status,
                'motivo_preco'         => 'Importação CSV',
            ];

            if ($existente) {
                if ($this->atualizar((int) $existente->id, $empresaId, $dados, $usuarioId)) {
                    $resultado['atualizados']++;
                } else {
                    $resultado['erros'][] = "Linha {$numeroLinha}: falha ao atualizar produto '{$codigo}'.";
                }
            } else {
                if ($this->criar($empresaId, $dados, $usuarioId)) {
                    $resultado['criados']++;
                } else {
                    $resultado['erros'][] = "Linha {$numeroLinha}: falha ao cadastrar produto '{$codigo}'.";
                }
            }
        }

        fclose($handle);

        Auditoria::registrar('action', 'produtos', 0, null, [
            'acao'        => 'importacao_csv',
            'criados'     => $resultado['criados'],
            'atualizados' => $resultado['atualizados'],
            'erros'       => count($resultado['erros']),
        ]);

        return $resultado;
    }

    /**
     * @return array<string, int>
     */
    private function mapaUnidadesPorSigla(): array
    {
        $mapa = [];
        foreach ((new UnidadeModel())->buscarOrdenados() as $unidade) {
            if (!empty($unidade->sigla)) {
                $mapa[mb_strtoupper((string) $unidade->sigla, 'UTF-8')] = (int) $unidade->id;
            }
        }

        return $mapa;
    }

    private function resolverCategoria(int $empresaId, string $nomePai, string $nomeSub): ?int
    {
        $nomePai = trim($nomePai);
        $nomeSub = trim($nomeSub);

        if ($nomePai === '' && $nomeSub === '') {
            return null;
        }

        $db = Conexao::getInstancia();

        $buscarOuCriar = static function (string $nome, ?int $parentId) use ($db, $empresaId): ?int {
            $sql = $parentId === null
                ? "SELECT id FROM produto_categorias WHERE empresa_id = :empresa_id AND parent_id IS NULL AND nome = :nome AND deletado_em IS NULL LIMIT 1"
                : "SELECT id FROM produto_categorias WHERE empresa_id = :empresa_id AND parent_id = :parent_id AND nome = :nome AND deletado_em IS NULL LIMIT 1";
            $params = ['empresa_id' => $empresaId, 'nome' => $nome];
            if ($parentId !== null) {
                $params['parent_id'] = $parentId;
            }

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $id = $stmt->fetchColumn();
            if ($id) {
                return (int) $id;
            }

            $cat = (new ProdutoCategoriaModel())->fill([
                'empresa_id' => $empresaId,
                'parent_id'  => $parentId,
                'nome'       => $nome,
                'status'     => 'ativa',
            ]);

            return $cat->salvar() ? (int) $cat->id : null;
        };

        if ($nomePai === '') {
            return $buscarOuCriar($nomeSub, null);
        }

        $paiId = $buscarOuCriar($nomePai, null);
        if (!$paiId || $nomeSub === '') {
            return $paiId;
        }

        return $buscarOuCriar($nomeSub, $paiId);
    }

    private function resolverMarca(int $empresaId, string $nome): ?int
    {
        $nome = trim($nome);
        if ($nome === '') {
            return null;
        }

        $stmt = Conexao::getInstancia()->prepare(
            'SELECT id FROM produto_marcas WHERE empresa_id = :empresa_id AND nome = :nome AND deletado_em IS NULL LIMIT 1'
        );
        $stmt->execute(['empresa_id' => $empresaId, 'nome' => $nome]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int) $id;
        }

        $marca = (new ProdutoMarcaModel())->fill([
            'empresa_id' => $empresaId,
            'nome'       => $nome,
            'status'     => 'ativa',
        ]);

        return $marca->salvar() ? (int) $marca->id : null;
    }

    private function snapshot(ProdutoModel $produto): array
    {
        return [
            'codigo'               => $produto->codigo,
            'codigo_barras'        => $produto->codigo_barras,
            'nome'                 => $produto->nome,
            'produto_categoria_id' => $produto->produto_categoria_id,
            'produto_marca_id'     => $produto->produto_marca_id,
            'unidade_id'           => $produto->unidade_id,
            'tipo'                 => $produto->tipo,
            'preco_custo'          => $produto->preco_custo,
            'preco_venda'          => $produto->preco_venda,
            'preco_promocional'    => $produto->preco_promocional,
            'estoque_minimo'       => $produto->estoque_minimo,
            'status'               => $produto->status,
        ];
    }
}
