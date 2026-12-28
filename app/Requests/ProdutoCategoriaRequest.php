<?php

namespace App\Requests;

use App\Models\ProdutoCategoriaModel;

class ProdutoCategoriaRequest extends CadastroBasicoRequest
{
    protected string $rotaBase = '/admin/produto-categorias';

    protected string $modelo = ProdutoCategoriaModel::class;

    protected array $camposUnicos = [
        'nome' => 'Já existe uma categoria de produto com este nome.',
    ];

    public function prepararParaValidacao(): void
    {
        parent::prepararParaValidacao();

        $parent = $this->request->input('parent_id');
        if ($parent === '' || $parent === '0' || $parent === 0) {
            $this->request->replace('parent_id', null);
        }
    }

    public function regras(): array
    {
        return [
            'parent_id' => 'nullable|integer',
            'nome'      => 'required|string|max:150',
            'descricao' => 'nullable|string|max:2000',
            'status'    => 'required|in:ativa,inativa',
        ];
    }

    public function mensagens(): array
    {
        return [
            'parent_id.integer'  => 'Categoria principal inválida',
            'nome.required'      => 'Informe o nome da categoria de produto',
            'nome.string'        => 'O nome da categoria de produto deve ser um texto',
            'nome.max'           => 'O nome da categoria de produto deve ter no máximo 150 caracteres',
            'descricao.string'   => 'A descrição deve ser um texto válido',
            'descricao.max'      => 'A descrição deve ter no máximo 2000 caracteres',
            'status.required'    => 'Selecione o status da categoria de produto',
            'status.in'          => 'O status deve ser ativa ou inativa',
        ];
    }

    public function validar(): bool
    {
        if (!parent::validar()) {
            return false;
        }

        $parentId = $this->validated['parent_id'] ?? null;
        if ($parentId === null || $parentId === '') {
            return true;
        }

        $parentId = (int) $parentId;
        $idAtual = is_numeric($this->route('id')) ? (int) $this->route('id') : 0;

        if ($idAtual > 0 && $parentId === $idAtual) {
            $this->errors['parent_id'] = 'Uma categoria não pode ser subcategoria de si mesma.';
            $this->validated = [];
            return false;
        }

        $modelo = new ProdutoCategoriaModel();
        $pai = $modelo->buscarPorId($parentId);

        if (!$pai || $pai->parent_id !== null) {
            $this->errors['parent_id'] = 'Selecione uma categoria principal válida da empresa atual.';
            $this->validated = [];
            return false;
        }

        if ($idAtual > 0 && $modelo->temSubcategorias($idAtual)) {
            $this->errors['parent_id'] = 'Categorias que já possuem subcategorias não podem virar subcategoria.';
            $this->validated = [];
            return false;
        }

        return true;
    }
}
