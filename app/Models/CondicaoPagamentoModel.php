<?php

namespace App\Models;

class CondicaoPagamentoModel extends CadastroBasicoModel
{
    protected string $tabela = 'condicoes_pagamento';

    protected bool $porEmpresa = true;

    protected ?array $fillable = [
        'empresa_id',
        'nome',
        'descricao',
        'quantidade_parcelas',
        'dias_primeira_parcela',
        'intervalo_dias',
        'status',
    ];
}
