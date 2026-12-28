<?php

namespace App\Requests;

abstract class CadastroBasicoRequest extends BaseRequest
{
    protected string $rotaBase = '';

    /** @var class-string<\App\Models\CadastroBasicoModel> */
    protected string $modelo = '';

    /** @var array<string, string> */
    protected array $camposUnicos = [];

    /** @var array<int, string> */
    protected array $camposMaiusculos = [];

    public function autorizar(): bool
    {
        return true;
    }

    public function prepararParaValidacao(): void
    {
        foreach ($this->camposMaiusculos as $campo) {
            $valor = $this->request->input($campo);

            if (is_string($valor)) {
                $this->request->replace($campo, mb_strtoupper(trim($valor), 'UTF-8'));
            }
        }
    }

    protected function redirecionarPara(): ?string
    {
        return $this->route('id') !== null
            ? $this->rotaBase . '/editar/' . $this->route('id')
            : $this->rotaBase . '/cadastrar';
    }

    public function validar(): bool
    {
        if (!parent::validar()) {
            return false;
        }

        $id = $this->route('id');
        $ignorarId = is_numeric($id) && (int) $id > 0 ? (int) $id : null;
        $classe = $this->modelo;
        $modelo = new $classe();

        foreach ($this->camposUnicos as $campo => $mensagem) {
            $valor = $this->request->input($campo);

            if ($valor === null || $valor === '') {
                continue;
            }

            if (is_string($valor)) {
                $valor = trim($valor);
            }

            if ($modelo->existeValorAtivo($campo, $valor, $ignorarId)) {
                $this->errors[$campo] = $mensagem;
                $this->validated = [];

                return false;
            }
        }

        return true;
    }
}
