<?php

namespace App\Controllers\Admin;

use App\Models\FormaPagamentoModel;
use App\Requests\FormaPagamentoRequest;
use App\Services\CadastroBasicoService;

class FormaPagamentoController extends CadastroBasicoController
{
    protected string $titulo = 'Formas de Pagamento';
    protected string $tituloSingular = 'Forma de Pagamento';
    protected string $descricao = 'Gerencie as formas de pagamento aceitas pela empresa';
    protected string $icone = 'bi-credit-card';
    protected string $rotaBase = '/admin/formas-pagamento';
    protected string $slugModulo = 'formas_pagamento';

    protected function servico(): CadastroBasicoService
    {
        return new CadastroBasicoService(FormaPagamentoModel::class);
    }

    public function armazenar(FormaPagamentoRequest $request): void
    {
        $this->processarCadastro($request->validados());
    }

    public function atualizar(int $id, FormaPagamentoRequest $request): void
    {
        $this->processarAtualizacao($id, $request->validados());
    }
}
