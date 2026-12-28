<?php

namespace App\Requests;

use App\Models\ProdutoMarcaModel;

class ProdutoMarcaRequest extends CadastroBasicoRequest
{
    protected string $rotaBase = '/admin/produto-marcas';

    protected string $modelo = ProdutoMarcaModel::class;

    protected array $camposUnicos = [
        'nome' => 'Já existe uma marca com este nome.',
    ];

    public function regras(): array
    {
        return [
            'nome'      => 'required|string|max:150',
            'descricao' => 'nullable|string|max:2000',
            'status'    => 'required|in:ativa,inativa',
        ];
    }

    public function mensagens(): array
    {
        return [
            'nome.required'   => 'Informe o nome da marca',
            'nome.string'     => 'O nome da marca deve ser um texto',
            'nome.max'        => 'O nome da marca deve ter no máximo 150 caracteres',
            'descricao.string'=> 'A descrição deve ser um texto válido',
            'descricao.max'   => 'A descrição deve ter no máximo 2000 caracteres',
            'status.required' => 'Selecione o status da marca',
            'status.in'       => 'O status deve ser ativa ou inativa',
        ];
    }
}
