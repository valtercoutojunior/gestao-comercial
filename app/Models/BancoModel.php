<?php

namespace App\Models;

class BancoModel extends CadastroBasicoModel
{
    protected string $tabela = 'bancos';

    protected ?array $fillable = [
        'codigo',
        'nome',
        'descricao',
        'status',
    ];

    protected array $camposMaiusculos = ['codigo'];
}
