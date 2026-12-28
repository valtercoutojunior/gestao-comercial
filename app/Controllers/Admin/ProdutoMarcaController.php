<?php

namespace App\Controllers\Admin;

use App\Models\ProdutoMarcaModel;
use App\Requests\ProdutoMarcaRequest;
use App\Services\CadastroBasicoService;

class ProdutoMarcaController extends CadastroBasicoController
{
    protected string $titulo = 'Marcas de Produtos';
    protected string $tituloSingular = 'Marca';
    protected string $descricao = 'Gerencie as marcas utilizadas no catálogo de produtos';
    protected string $icone = 'bi-award';
    protected string $rotaBase = '/admin/produto-marcas';
    protected string $slugModulo = 'produto_marcas';

    protected function servico(): CadastroBasicoService
    {
        return new CadastroBasicoService(ProdutoMarcaModel::class);
    }

    public function armazenar(ProdutoMarcaRequest $request): void
    {
        $this->processarCadastro($request->validados());
    }

    public function atualizar(int $id, ProdutoMarcaRequest $request): void
    {
        $this->processarAtualizacao($id, $request->validados());
    }
}
