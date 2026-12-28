<?php

namespace App\Controllers\Admin;

use App\Core\Helpers;
use App\Models\ProdutoCategoriaModel;
use App\Requests\ProdutoCategoriaRequest;
use App\Services\CadastroBasicoService;

class ProdutoCategoriaController extends CadastroBasicoController
{
    protected string $titulo = 'Categorias de Produtos';
    protected string $tituloSingular = 'Categoria de Produto';
    protected string $descricao = 'Gerencie as categorias e subcategorias do catálogo de produtos';
    protected string $icone = 'bi-tags';
    protected string $rotaBase = '/admin/produto-categorias';
    protected string $slugModulo = 'produto_categorias';

    protected function servico(): CadastroBasicoService
    {
        return new CadastroBasicoService(ProdutoCategoriaModel::class);
    }

    public function index(): void
    {
        $this->exigirPermissao($this->slugModulo . '_index', '/admin/dashboard');

        echo $this->template->renderizar('cadastros/index.html', [
            'titulo'    => $this->titulo,
            'subtitulo' => $this->descricao,
            'cadastro'  => $this->configuracao(),
            'registros' => (new ProdutoCategoriaModel())->buscarArvore(),
        ]);
    }

    protected function camposExtras(?int $ignorarId = null): array
    {
        $opcoes = ['' => 'Categoria principal (raiz)'];
        foreach ((new ProdutoCategoriaModel())->buscarPrincipais(null, $ignorarId) as $cat) {
            $opcoes[(string) $cat->id] = $cat->nome;
        }

        return [
            [
                'nome'        => 'parent_id',
                'label'       => 'Categoria pai (opcional)',
                'tipo'        => 'select',
                'opcoes'      => $opcoes,
                'placeholder' => '',
                'maxlength'   => 20,
                'obrigatorio' => false,
                'maiusculo'   => false,
                'ajuda'       => 'Deixe em branco para criar uma categoria principal, ou escolha uma para criar subcategoria.',
            ],
        ];
    }

    public function cadastrar(): void
    {
        $this->exigirPermissao($this->slugModulo . '_cadastrar', $this->rotaBase);

        echo $this->template->renderizar('cadastros/formulario.html', [
            'titulo'     => 'Cadastrar ' . $this->tituloSingular,
            'subtitulo'  => $this->descricao,
            'cadastro'   => $this->configuracao(),
            'registro'   => null,
            'edicao'     => false,
            'acao'       => $this->rotaBase . '/armazenar',
            'rotaVoltar' => $this->rotaBase,
        ]);
    }

    public function editar(int $id): void
    {
        $this->exigirPermissao($this->slugModulo . '_editar', $this->rotaBase);

        $registro = $this->servico()->buscar($id);

        if (!$registro) {
            $this->mensagem->erro("Registro de {$this->tituloSingular} não encontrado.")->mensagemJS('top center')->flash();
            Helpers::redirecionar($this->rotaBase);
            return;
        }

        $config = $this->configuracao();
        $config['campos_extras'] = $this->camposExtras($id);

        echo $this->template->renderizar('cadastros/formulario.html', [
            'titulo'     => 'Editar ' . $this->tituloSingular,
            'subtitulo'  => $this->descricao,
            'cadastro'   => $config,
            'registro'   => $registro,
            'edicao'     => true,
            'acao'       => $this->rotaBase . '/atualizar/' . $registro->id,
            'rotaVoltar' => $this->rotaBase,
        ]);
    }

    public function armazenar(ProdutoCategoriaRequest $request): void
    {
        $this->processarCadastro($request->validados());
    }

    public function atualizar(int $id, ProdutoCategoriaRequest $request): void
    {
        $this->processarAtualizacao($id, $request->validados());
    }
}
