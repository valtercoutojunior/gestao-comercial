<?php

namespace App\Requests;

use App\Models\CondicaoPagamentoModel;

class CondicaoPagamentoRequest extends CadastroBasicoRequest
{
    protected string $rotaBase = '/admin/condicoes-pagamento';

    protected string $modelo = CondicaoPagamentoModel::class;

    protected array $camposUnicos = [
        'nome' => 'Já existe uma condição de pagamento com este nome.',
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
            'nome.required'      => 'Informe o nome da condição de pagamento',
            'nome.string'        => 'O nome da condição de pagamento deve ser um texto',
            'nome.max'           => 'O nome da condição de pagamento deve ter no máximo 150 caracteres',
            'descricao.string'   => 'A descrição deve ser um texto válido',
            'descricao.max'      => 'A descrição deve ter no máximo 2000 caracteres',
            'status.required'    => 'Selecione o status da condição de pagamento',
            'status.in'          => 'O status deve ser ativa ou inativa',
        ];
    }
}
