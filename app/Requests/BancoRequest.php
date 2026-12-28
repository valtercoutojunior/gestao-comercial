<?php

namespace App\Requests;

use App\Models\BancoModel;

class BancoRequest extends CadastroBasicoRequest
{
    protected string $rotaBase = '/admin/bancos';

    protected string $modelo = BancoModel::class;

    protected array $camposUnicos = [
        'nome'   => 'Já existe um banco com este nome.',
        'codigo' => 'Já existe um banco com este código.',
    ];

    protected array $camposMaiusculos = ['codigo'];

    public function regras(): array
    {
        return [
            'codigo'    => 'nullable|string|max:20',
            'nome'      => 'required|string|max:150',
            'descricao' => 'nullable|string|max:2000',
            'status'    => 'required|in:ativa,inativa',
        ];
    }

    public function mensagens(): array
    {
        return [
            'codigo.string'      => 'O código do banco deve ser um texto',
            'codigo.max'         => 'O código do banco deve ter no máximo 20 caracteres',
            'nome.required'      => 'Informe o nome do banco',
            'nome.string'        => 'O nome do banco deve ser um texto',
            'nome.max'           => 'O nome do banco deve ter no máximo 150 caracteres',
            'descricao.string'   => 'A descrição deve ser um texto válido',
            'descricao.max'      => 'A descrição deve ter no máximo 2000 caracteres',
            'status.required'    => 'Selecione o status do banco',
            'status.in'          => 'O status deve ser ativo ou inativo',
        ];
    }
}
