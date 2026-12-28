<?php

namespace App\Controllers\Admin;

use App\Models\BancoModel;
use App\Requests\BancoRequest;
use App\Services\CadastroBasicoService;

class BancoController extends CadastroBasicoController
{
    protected string $titulo = 'Bancos';
    protected string $tituloSingular = 'Banco';
    protected string $descricao = 'Gerencie os bancos utilizados nas operações financeiras';
    protected string $icone = 'bi-bank';
    protected string $rotaBase = '/admin/bancos';
    protected string $slugModulo = 'bancos';

    protected function servico(): CadastroBasicoService
    {
        return new CadastroBasicoService(BancoModel::class);
    }

    protected function camposExtras(): array
    {
        return [
            [
                'nome'        => 'codigo',
                'label'       => 'Código',
                'placeholder' => 'Ex.: 001',
                'maxlength'   => 20,
                'maiusculo'   => true,
                'obrigatorio' => false,
                'ajuda'       => 'Código do banco (BACEN/ISPB), opcional.',
            ],
        ];
    }

    public function armazenar(BancoRequest $request): void
    {
        $this->processarCadastro($request->validados());
    }

    public function atualizar(int $id, BancoRequest $request): void
    {
        $this->processarAtualizacao($id, $request->validados());
    }
}
