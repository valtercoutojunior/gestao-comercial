<?php

namespace App\Controllers\Admin;

use App\Core\Helpers;
use App\Core\Request;
use App\Models\ProdutoCategoriaModel;
use App\Models\ProdutoImagemModel;
use App\Models\ProdutoMarcaModel;
use App\Models\ProdutoModel;
use App\Models\UnidadeModel;
use App\Requests\ProdutoRequest;
use App\Services\EmpresaContextoService;
use App\Services\ProdutoImagemService;
use App\Services\ProdutoService;

class ProdutoController extends AdminController
{
    private function empresaId(): int
    {
        $empresaId = (new EmpresaContextoService())->empresaAtual();

        if ($empresaId !== null && $empresaId > 0) {
            return $empresaId;
        }

        $this->mensagem->erro('Selecione uma empresa ativa para acessar o catálogo de produtos.')->flash();
        Helpers::redirecionar('/admin/dashboard');
        exit;
    }

    private function servico(): ProdutoService
    {
        return new ProdutoService();
    }

    private function imagemService(): ProdutoImagemService
    {
        return new ProdutoImagemService();
    }

    private function filtros(Request $request): array
    {
        return [
            'q'            => trim((string) $request->input('q', '')),
            'categoria_id' => (int) $request->input('categoria_id', 0),
            'marca_id'     => (int) $request->input('marca_id', 0),
            'unidade_id'   => (int) $request->input('unidade_id', 0),
            'tipo'         => trim((string) $request->input('tipo', '')),
            'status'       => trim((string) $request->input('status', '')),
            'promocao'     => $request->input('promocao') ? 1 : 0,
            'ordenar'      => trim((string) $request->input('ordenar', 'nome_asc')),
        ];
    }

    private function dadosApoio(int $empresaId): array
    {
        return [
            'categorias' => (new ProdutoCategoriaModel())->buscarArvore($empresaId),
            'marcas'     => (new ProdutoMarcaModel())->buscarOrdenados($empresaId),
            'unidades'   => (new UnidadeModel())->buscarOrdenados(),
            'placeholder'=> ProdutoImagemService::PLACEHOLDER,
        ];
    }

    public function index(Request $request): void
    {
        $this->exigirPermissao('produtos_index', '/admin/dashboard');

        $empresaId = $this->empresaId();
        $filtros = $this->filtros($request);
        $pagina = max(1, (int) $request->input('pagina', 1));

        $resultado = (new ProdutoModel())->listarFiltrado($empresaId, $filtros, $pagina, 12);

        $queryParams = array_filter($filtros, static fn($v) => $v !== '' && $v !== 0 && $v !== 'nome_asc');
        $queryString = http_build_query($queryParams);

        echo $this->template->renderizar('produtos/index.html', array_merge([
            'titulo'       => 'Produtos',
            'subtitulo'    => 'Gerencie o catálogo, preços e imagens da empresa ativa',
            'produtos'     => $resultado['dados'],
            'total'        => $resultado['total'],
            'pagina'       => $resultado['pagina'],
            'porPagina'    => $resultado['porPagina'],
            'totalPaginas' => $resultado['totalPaginas'],
            'filtros'      => $filtros,
            'queryString'  => $queryString,
        ], $this->dadosApoio($empresaId)));
    }

    public function cadastrar(): void
    {
        $this->exigirPermissao('produtos_cadastrar', '/admin/produtos');

        $empresaId = $this->empresaId();

        echo $this->template->renderizar('produtos/formulario.html', array_merge([
            'titulo'     => 'Novo Produto',
            'subtitulo'  => 'Cadastre um novo produto ou serviço no catálogo',
            'produto'    => null,
            'imagens'    => [],
            'edicao'     => false,
            'acao'       => '/admin/produtos/armazenar',
            'rotaVoltar' => '/admin/produtos',
        ], $this->dadosApoio($empresaId)));
    }

    public function armazenar(ProdutoRequest $request): void
    {
        $this->exigirPermissao('produtos_cadastrar', '/admin/produtos');

        $empresaId = $this->empresaId();
        $produto = $this->servico()->criar($empresaId, $request->validados(), (int) $this->usuario->id);

        if (!$produto) {
            $this->mensagem->erro('Não foi possível cadastrar o produto.')->mensagemJS('top center')->flash();
            Helpers::redirecionar('/admin/produtos/cadastrar');
            return;
        }

        $arquivos = ProdutoImagemService::normalizarArquivosMultiplos($_FILES['imagens'] ?? null);
        if ($arquivos !== []) {
            $upload = $this->imagemService()->enviarMultiplas($empresaId, (int) $produto->id, $arquivos);
            if ($upload['erros'] !== []) {
                $this->mensagem->aviso('Produto cadastrado, mas algumas imagens falharam: ' . implode(' | ', $upload['erros']))->flash();
                Helpers::redirecionar('/admin/produtos/editar/' . $produto->id);
                return;
            }
        }

        $this->mensagem->sucesso('Produto cadastrado com sucesso.')->mensagemJS('top center')->flash();
        Helpers::redirecionar('/admin/produtos/detalhes/' . $produto->id);
    }

    public function editar(int $id): void
    {
        $this->exigirPermissao('produtos_editar', '/admin/produtos');

        $empresaId = $this->empresaId();
        $produto = (new ProdutoModel())->buscarPorId($id, $empresaId);

        if (!$produto) {
            $this->mensagem->erro('Produto não encontrado.')->mensagemJS('top center')->flash();
            Helpers::redirecionar('/admin/produtos');
            return;
        }

        echo $this->template->renderizar('produtos/formulario.html', array_merge([
            'titulo'     => 'Editar Produto',
            'subtitulo'  => $produto->codigo . ' — ' . $produto->nome,
            'produto'    => $produto,
            'imagens'    => (new ProdutoImagemModel())->listarPorProduto($id, $empresaId),
            'edicao'     => true,
            'acao'       => '/admin/produtos/atualizar/' . $produto->id,
            'rotaVoltar' => '/admin/produtos',
        ], $this->dadosApoio($empresaId)));
    }

    public function atualizar(int $id, ProdutoRequest $request): void
    {
        $this->exigirPermissao('produtos_editar', '/admin/produtos');

        $empresaId = $this->empresaId();
        $produto = $this->servico()->atualizar($id, $empresaId, $request->validados(), (int) $this->usuario->id);

        if (!$produto) {
            $this->mensagem->erro('Produto não encontrado ou erro ao atualizar.')->mensagemJS('top center')->flash();
            Helpers::redirecionar('/admin/produtos');
            return;
        }

        $arquivos = ProdutoImagemService::normalizarArquivosMultiplos($_FILES['imagens'] ?? null);
        if ($arquivos !== []) {
            $upload = $this->imagemService()->enviarMultiplas($empresaId, $id, $arquivos);
            if ($upload['erros'] !== []) {
                $this->mensagem->aviso('Produto atualizado, mas algumas imagens falharam: ' . implode(' | ', $upload['erros']))->flash();
                Helpers::redirecionar('/admin/produtos/editar/' . $id);
                return;
            }
        }

        $this->mensagem->sucesso('Produto atualizado com sucesso.')->mensagemJS('top center')->flash();
        Helpers::redirecionar('/admin/produtos/detalhes/' . $id);
    }

    public function detalhes(int $id): void
    {
        $this->exigirPermissao('produtos_detalhes', '/admin/produtos');

        $empresaId = $this->empresaId();
        $produto = (new ProdutoModel())->buscarDetalhado($id, $empresaId);

        if (!$produto) {
            $this->mensagem->erro('Produto não encontrado.')->mensagemJS('top center')->flash();
            Helpers::redirecionar('/admin/produtos');
            return;
        }

        $margem = null;
        if ((float) $produto->preco_custo > 0 && (float) $produto->preco_efetivo > 0) {
            $margem = (((float) $produto->preco_efetivo - (float) $produto->preco_custo) / (float) $produto->preco_custo) * 100;
        }

        echo $this->template->renderizar('produtos/detalhes.html', [
            'titulo'          => $produto->nome,
            'subtitulo'       => 'Código ' . $produto->codigo,
            'produto'         => $produto,
            'margem'          => $margem,
            'imagens'         => (new ProdutoImagemModel())->listarPorProduto($id, $empresaId),
            'historicoPrecos' => $this->servico()->historicoPrecos($id, $empresaId),
            'placeholder'     => ProdutoImagemService::PLACEHOLDER,
        ]);
    }

    public function alternarStatus(int $id): void
    {
        $this->exigirPermissao('produtos_editar', '/admin/produtos');

        $empresaId = $this->empresaId();
        $novo = $this->servico()->alternarStatus($id, $empresaId);

        if ($novo !== null) {
            $this->mensagem->sucesso('Status do produto alterado para ' . $novo . '.')->flash();
        } else {
            $this->mensagem->erro('Produto não encontrado.')->flash();
        }

        Helpers::redirecionar('/admin/produtos');
    }

    public function deletar(int $id): void
    {
        $this->exigirPermissao('produtos_deletar', '/admin/produtos');

        $empresaId = $this->empresaId();
        if ($this->servico()->moverParaLixeira($id, $empresaId)) {
            $this->mensagem->sucesso('Produto movido para a lixeira.')->flash();
        } else {
            $this->mensagem->erro('Não foi possível excluir o produto.')->flash();
        }

        Helpers::redirecionar('/admin/produtos');
    }

    public function lixeira(): void
    {
        $this->exigirPermissao('produtos_deletar', '/admin/produtos');

        $empresaId = $this->empresaId();

        echo $this->template->renderizar('produtos/lixeira.html', [
            'titulo'    => 'Lixeira de Produtos',
            'subtitulo' => 'Produtos excluídos — restaure ou remova definitivamente',
            'produtos'  => (new ProdutoModel())->listarDeletados($empresaId),
        ]);
    }

    public function restaurar(int $id): void
    {
        $this->exigirPermissao('produtos_deletar', '/admin/produtos');

        if ($this->servico()->restaurar($id, $this->empresaId())) {
            $this->mensagem->sucesso('Produto restaurado com sucesso.')->flash();
        } else {
            $this->mensagem->erro('Não foi possível restaurar o produto.')->flash();
        }

        Helpers::redirecionar('/admin/produtos/lixeira');
    }

    public function excluirPermanente(int $id): void
    {
        $this->exigirPermissao('produtos_deletar', '/admin/produtos');

        if ($this->servico()->excluirPermanente($id, $this->empresaId(), $this->imagemService())) {
            $this->mensagem->sucesso('Produto e suas imagens foram excluídos permanentemente.')->flash();
        } else {
            $this->mensagem->erro('Não foi possível excluir o produto permanentemente.')->flash();
        }

        Helpers::redirecionar('/admin/produtos/lixeira');
    }

    public function uploadImagens(int $id, Request $request): void
    {
        $this->exigirPermissao('produtos_editar', '/admin/produtos');

        $empresaId = $this->empresaId();
        if (!(new ProdutoModel())->buscarPorId($id, $empresaId)) {
            $this->mensagem->erro('Produto não encontrado.')->flash();
            Helpers::redirecionar('/admin/produtos');
            return;
        }

        $arquivos = ProdutoImagemService::normalizarArquivosMultiplos($_FILES['imagens'] ?? null);
        if ($arquivos === []) {
            $this->mensagem->aviso('Selecione ao menos uma imagem JPG, PNG ou WebP.')->flash();
            Helpers::redirecionar('/admin/produtos/detalhes/' . $id);
            return;
        }

        $textoAlt = trim((string) $request->input('texto_alternativo', ''));
        $res = $this->imagemService()->enviarMultiplas($empresaId, $id, $arquivos, $textoAlt !== '' ? $textoAlt : null);

        if ($res['enviadas'] > 0 && $res['erros'] === []) {
            $this->mensagem->sucesso($res['enviadas'] . ' imagem(ns) enviada(s) com sucesso.')->flash();
        } elseif ($res['enviadas'] > 0) {
            $this->mensagem->aviso($res['enviadas'] . ' imagem(ns) enviada(s); falhas: ' . implode(' | ', $res['erros']))->flash();
        } else {
            $this->mensagem->erro('Nenhuma imagem pôde ser enviada: ' . implode(' | ', $res['erros']))->flash();
        }

        Helpers::redirecionar('/admin/produtos/detalhes/' . $id);
    }

    public function definirImagemPrincipal(int $id, int $imagemId): void
    {
        $this->exigirPermissao('produtos_editar', '/admin/produtos');

        $empresaId = $this->empresaId();
        if ($this->imagemService()->definirPrincipal($imagemId, $id, $empresaId)) {
            $this->mensagem->sucesso('Imagem principal atualizada.')->flash();
        } else {
            $this->mensagem->erro('Não foi possível definir a imagem principal.')->flash();
        }

        Helpers::redirecionar('/admin/produtos/detalhes/' . $id);
    }

    public function removerImagem(int $id, int $imagemId): void
    {
        $this->exigirPermissao('produtos_editar', '/admin/produtos');

        $empresaId = $this->empresaId();
        if ($this->imagemService()->remover($imagemId, $id, $empresaId)) {
            $this->mensagem->sucesso('Imagem removida com sucesso.')->flash();
        } else {
            $this->mensagem->erro('Não foi possível remover a imagem.')->flash();
        }

        Helpers::redirecionar('/admin/produtos/detalhes/' . $id);
    }

    public function exportarCsv(Request $request): void
    {
        $this->exigirPermissao('produtos_exportar', '/admin/produtos');

        $csv = $this->servico()->gerarCsv($this->empresaId(), $this->filtros($request));

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="produtos-' . date('Y-m-d-His') . '.csv"');
        header('Pragma: no-cache');

        echo $csv;
        exit;
    }

    public function modeloCsv(): void
    {
        $this->exigirPermissao('produtos_importar', '/admin/produtos');

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $this->servico()->cabecalhosCsv(), ';', '"', '');
        fputcsv($handle, [
            'PROD-001',
            '7891234567890',
            'Produto Exemplo',
            'Categoria Exemplo',
            'Subcategoria Exemplo',
            'Marca Exemplo',
            'UN',
            'produto',
            '1',
            '10,0000',
            '25,00',
            '19,90',
            '5,0000',
            '100,0000',
            'Corredor A',
            'Descrição opcional do produto',
            'ativa',
        ], ';', '"', '');
        rewind($handle);
        $conteudo = stream_get_contents($handle) ?: '';
        fclose($handle);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="modelo-produtos.csv"');
        header('Pragma: no-cache');

        echo $conteudo;
        exit;
    }

    public function importarCsvForm(): void
    {
        $this->exigirPermissao('produtos_importar', '/admin/produtos');

        echo $this->template->renderizar('produtos/importar.html', [
            'titulo'     => 'Importar Produtos (CSV)',
            'subtitulo'  => 'Envie uma planilha CSV para cadastrar ou atualizar produtos em lote',
            'cabecalhos' => $this->servico()->cabecalhosCsv(),
            'resultado'  => null,
        ]);
    }

    public function importarCsv(): void
    {
        $this->exigirPermissao('produtos_importar', '/admin/produtos');

        $arquivo = $_FILES['arquivo_csv'] ?? null;
        if (empty($arquivo) || (int) ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->mensagem->erro('Selecione um arquivo CSV válido.')->flash();
            Helpers::redirecionar('/admin/produtos/importar');
            return;
        }

        $extensao = strtolower(pathinfo((string) ($arquivo['name'] ?? ''), PATHINFO_EXTENSION));
        if ($extensao !== 'csv') {
            $this->mensagem->erro('Envie apenas arquivos com extensão .csv.')->flash();
            Helpers::redirecionar('/admin/produtos/importar');
            return;
        }

        if ((int) ($arquivo['size'] ?? 0) > 5 * 1024 * 1024) {
            $this->mensagem->erro('O arquivo CSV excede o limite de 5 MB.')->flash();
            Helpers::redirecionar('/admin/produtos/importar');
            return;
        }

        $resultado = $this->servico()->importarCsv(
            $this->empresaId(),
            (string) $arquivo['tmp_name'],
            (int) $this->usuario->id
        );

        echo $this->template->renderizar('produtos/importar.html', [
            'titulo'     => 'Importar Produtos (CSV)',
            'subtitulo'  => 'Resultado da importação em lote',
            'cabecalhos' => $this->servico()->cabecalhosCsv(),
            'resultado'  => $resultado,
        ]);
    }
}
