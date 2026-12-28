<?php

namespace App\Services;

use App\Core\Auditoria;
use App\Models\CadastroBasicoModel;

class CadastroBasicoService
{
    private string $tabela;

    /**
     * @param class-string<CadastroBasicoModel> $modelClass
     */
    public function __construct(private string $modelClass)
    {
        $this->tabela = $this->modelo()->getTable();
    }

    private function modelo(): CadastroBasicoModel
    {
        $classe = $this->modelClass;

        return new $classe();
    }

    public function listar(): array
    {
        return $this->modelo()->buscarOrdenados();
    }

    public function listarLixeira(): array
    {
        return $this->modelo()->buscarDeletados();
    }

    public function buscar(int $id): ?CadastroBasicoModel
    {
        return $this->modelo()->buscarPorId($id);
    }

    public function criar(array $dados): ?CadastroBasicoModel
    {
        $registro = $this->modelo()->fill($dados);

        if (!$registro->salvar()) {
            return null;
        }

        Auditoria::criar($this->tabela, (int) $registro->id, $this->snapshot($registro));

        return $registro;
    }

    public function atualizar(int $id, array $dados): ?CadastroBasicoModel
    {
        $registro = $this->buscar($id);

        if (!$registro) {
            return null;
        }

        $antes = $this->snapshot($registro);
        $registro->fill($dados);

        if (!$registro->salvar()) {
            return null;
        }

        Auditoria::atualizar($this->tabela, $id, $antes, $this->snapshot($registro));

        return $registro;
    }

    public function moverParaLixeira(int $id): bool
    {
        $registro = $this->buscar($id);

        if (!$registro) {
            return false;
        }

        $antes = $this->snapshot($registro);

        if (!$this->modelo()->moverParaLixeira($id)) {
            return false;
        }

        Auditoria::excluir($this->tabela, $id, $antes);

        return true;
    }

    public function restaurar(int $id): bool
    {
        if (!$this->modelo()->restaurar($id)) {
            return false;
        }

        Auditoria::registrar('restore', $this->tabela, $id);

        return true;
    }

    public function excluirPermanente(int $id): bool
    {
        $registro = $this->modelo()->buscarComDeletados($id);

        if (!$registro) {
            return false;
        }

        $antes = $this->snapshot($registro);

        if (!$this->modelo()->excluirPermanente($id)) {
            return false;
        }

        Auditoria::excluir($this->tabela, $id, array_merge($antes, ['permanente' => true]));

        return true;
    }

    private function snapshot(CadastroBasicoModel $registro): array
    {
        $dados = [];

        foreach ($registro->getFillable() as $campo) {
            $dados[$campo] = $registro->getAttribute($campo);
        }

        return $dados;
    }
}
