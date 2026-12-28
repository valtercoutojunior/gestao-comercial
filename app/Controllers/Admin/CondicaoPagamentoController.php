<?php

namespace App\Controllers\Admin;

use App\Models\CondicaoPagamentoModel;
use App\Requests\CondicaoPagamentoRequest;
use App\Services\CadastroBasicoService;

class CondicaoPagamentoController extends CadastroBasicoController
{
    protected string $titulo = 'Condições de Pagamento';
    protected string $tituloSingular = 'Condição de Pagamento';
    protected string $descricao = 'Gerencie as condições de pagamento oferecidas aos clientes';
    protected string $icone = 'bi-calendar-check';
    protected string $rotaBase = '/admin/condicoes-pagamento';
    protected string $slugModulo = 'condicoes_pagamento';

    protected function servico(): CadastroBasicoService
    {
        return new CadastroBasicoService(CondicaoPagamentoModel::class);
    }

    public function armazenar(CondicaoPagamentoRequest $request): void
    {
        $this->processarCadastro($request->validados());
    }

    public function atualizar(int $id, CondicaoPagamentoRequest $request): void
    {
        $this->processarAtualizacao($id, $request->validados());
    }
}
