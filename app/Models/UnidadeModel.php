<?php

namespace App\Models;

class UnidadeModel extends CadastroBasicoModel
{
    protected string $tabela = 'unidades';

    protected ?array $fillable = [
        'nome',
        'sigla',
        'descricao',
        'status',
    ];

    protected array $camposMaiusculos = ['sigla'];
}
