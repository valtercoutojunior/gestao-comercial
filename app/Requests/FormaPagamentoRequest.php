<?php

namespace App\Requests;

use App\Models\FormaPagamentoModel;

class FormaPagamentoRequest extends CadastroBasicoRequest
{
    protected string $rotaBase = '/admin/formas-pagamento';

    protected string $modelo = FormaPagamentoModel::class;

    protected array $camposUnicos = [
        'nome' => 'Já existe uma forma de pagamento com este nome.',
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
            'nome.required'      => 'Informe o nome da forma de pagamento',
            'nome.string'        => 'O nome da forma de pagamento deve ser um texto',
            'nome.max'           => 'O nome da forma de pagamento deve ter no máximo 150 caracteres',
            'descricao.string'   => 'A descrição deve ser um texto válido',
            'descricao.max'      => 'A descrição deve ter no máximo 2000 caracteres',
            'status.required'    => 'Selecione o status da forma de pagamento',
            'status.in'          => 'O status deve ser ativa ou inativa',
        ];
    }
}
