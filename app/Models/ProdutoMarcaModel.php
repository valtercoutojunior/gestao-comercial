<?php

namespace App\Models;

class ProdutoMarcaModel extends CadastroBasicoModel
{
    protected string $tabela = 'produto_marcas';

    protected bool $porEmpresa = true;

    protected ?array $fillable = [
        'empresa_id',
        'nome',
        'descricao',
        'status',
    ];
}
