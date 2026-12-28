<?php

namespace App\Requests;

use App\Models\UnidadeModel;

class UnidadeRequest extends CadastroBasicoRequest
{
    protected string $rotaBase = '/admin/unidades';

    protected string $modelo = UnidadeModel::class;

    protected array $camposUnicos = [
        'nome'  => 'Já existe uma unidade com este nome.',
        'sigla' => 'Já existe uma unidade com esta sigla.',
    ];

    protected array $camposMaiusculos = ['sigla'];

    public function regras(): array
    {
        return [
            'nome'      => 'required|string|max:150',
            'sigla'     => 'required|string|max:10',
            'descricao' => 'nullable|string|max:2000',
            'status'    => 'required|in:ativa,inativa',
        ];
    }

    public function mensagens(): array
    {
        return [
            'nome.required'      => 'Informe o nome da unidade',
            'nome.string'        => 'O nome da unidade deve ser um texto',
            'nome.max'           => 'O nome da unidade deve ter no máximo 150 caracteres',
            'sigla.required'     => 'Informe a sigla da unidade',
            'sigla.string'       => 'A sigla deve ser um texto',
            'sigla.max'          => 'A sigla deve ter no máximo 10 caracteres',
            'descricao.string'   => 'A descrição deve ser um texto válido',
            'descricao.max'      => 'A descrição deve ter no máximo 2000 caracteres',
            'status.required'    => 'Selecione o status da unidade',
            'status.in'          => 'O status deve ser ativa ou inativa',
        ];
    }
}
