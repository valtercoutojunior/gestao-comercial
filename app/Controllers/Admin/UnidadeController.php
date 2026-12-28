<?php

namespace App\Controllers\Admin;

use App\Models\UnidadeModel;
use App\Requests\UnidadeRequest;
use App\Services\CadastroBasicoService;

class UnidadeController extends CadastroBasicoController
{
    protected string $titulo = 'Unidades';
    protected string $tituloSingular = 'Unidade';
    protected string $descricao = 'Gerencie as unidades de medida usadas nos produtos';
    protected string $icone = 'bi-rulers';
    protected string $rotaBase = '/admin/unidades';
    protected string $slugModulo = 'unidades';

    protected function servico(): CadastroBasicoService
    {
        return new CadastroBasicoService(UnidadeModel::class);
    }

    protected function camposExtras(): array
    {
        return [
            [
                'nome'        => 'sigla',
                'label'       => 'Sigla',
                'placeholder' => 'Ex.: UN',
                'maxlength'   => 10,
                'maiusculo'   => true,
                'obrigatorio' => true,
                'ajuda'       => 'Abreviação da unidade (ex.: UN, KG, CX).',
            ],
        ];
    }

    public function armazenar(UnidadeRequest $request): void
    {
        $this->processarCadastro($request->validados());
    }

    public function atualizar(int $id, UnidadeRequest $request): void
    {
        $this->processarAtualizacao($id, $request->validados());
    }
}
