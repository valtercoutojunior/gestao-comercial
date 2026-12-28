<?php

namespace App\Models;

class FormaPagamentoModel extends CadastroBasicoModel
{
    protected string $tabela = 'formas_pagamento';

    protected bool $porEmpresa = true;

    protected ?array $fillable = [
        'empresa_id',
        'nome',
        'descricao',
        'tipo',
        'status',
    ];
}
