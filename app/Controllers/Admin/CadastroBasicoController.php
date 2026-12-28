<?php

namespace App\Controllers\Admin;

use App\Core\Helpers;
use App\Models\CadastroBasicoModel;
use App\Services\CadastroBasicoService;

abstract class CadastroBasicoController extends AdminController
{
    protected string $titulo = '';
    protected string $tituloSingular = '';
    protected string $descricao = '';
    protected string $icone = 'bi-box';
    protected string $rotaBase = '';
    protected string $slugModulo = '';

    abstract protected function servico(): CadastroBasicoService;

    protected function camposExtras(): array
    {
        return [];
    }

    protected function configuracao(): array
    {
        return [
            'titulo'          => $this->titulo,
            'titulo_singular' => $this->tituloSingular,
            'descricao'       => $this->descricao,
            'icone'           => $this->icone,
            'rota_base'       => $this->rotaBase,
            'slug_modulo'     => $this->slugModulo,
            'campos_extras'   => $this->camposExtras(),
        ];
    }

    public function index(): void
    {
        $this->exigirPermissao($this->slugModulo . '_index', '/admin/dashboard');

        echo $this->template->renderizar('cadastros/index.html', [
            'titulo'    => $this->titulo,
            'subtitulo' => $this->descricao,
            'cadastro'  => $this->configuracao(),
            'registros' => $this->servico()->listar(),
        ]);
    }

    public function cadastrar(): void
    {
        $this->exigirPermissao($this->slugModulo . '_cadastrar', $this->rotaBase);

        $this->exibirFormulario(null, false);
    }

    protected function processarCadastro(array $dados): void
    {
        $this->exigirPermissao($this->slugModulo . '_cadastrar', $this->rotaBase);

        if ($this->servico()->criar($dados)) {
            $this->mensagem->sucesso("Cadastro de {$this->tituloSingular} realizado com sucesso.")->mensagemJS('top center')->flash();
            Helpers::redirecionar($this->rotaBase);
            return;
        }

        $this->mensagem->erro("Não foi possível salvar o cadastro de {$this->tituloSingular}.")->mensagemJS('top center')->flash();
        Helpers::redirecionar($this->rotaBase . '/cadastrar');
    }

    public function editar(int $id): void
    {
        $this->exigirPermissao($this->slugModulo . '_editar', $this->rotaBase);

        $registro = $this->servico()->buscar($id);

        if (!$registro) {
            $this->mensagem->erro("Registro de {$this->tituloSingular} não encontrado.")->mensagemJS('top center')->flash();
            Helpers::redirecionar($this->rotaBase);
            return;
        }

        $this->exibirFormulario($registro, true);
    }

    protected function processarAtualizacao(int $id, array $dados): void
    {
        $this->exigirPermissao($this->slugModulo . '_editar', $this->rotaBase);

        $servico = $this->servico();

        if (!$servico->buscar($id)) {
            $this->mensagem->erro("Registro de {$this->tituloSingular} não encontrado.")->mensagemJS('top center')->flash();
            Helpers::redirecionar($this->rotaBase);
            return;
        }

        if ($servico->atualizar($id, $dados)) {
            $this->mensagem->sucesso("Cadastro de {$this->tituloSingular} atualizado com sucesso.")->mensagemJS('top center')->flash();
            Helpers::redirecionar($this->rotaBase);
            return;
        }

        $this->mensagem->erro("Não foi possível atualizar o cadastro de {$this->tituloSingular}.")->mensagemJS('top center')->flash();
        Helpers::redirecionar($this->rotaBase . '/editar/' . $id);
    }

    public function detalhes(int $id): void
    {
        $this->exigirPermissao($this->slugModulo . '_detalhes', $this->rotaBase);

        $registro = $this->servico()->buscar($id);

        if (!$registro) {
            $this->mensagem->erro("Registro de {$this->tituloSingular} não encontrado.")->mensagemJS('top center')->flash();
            Helpers::redirecionar($this->rotaBase);
            return;
        }

        echo $this->template->renderizar('cadastros/detalhes.html', [
            'titulo'    => 'Detalhes de ' . $this->tituloSingular,
            'subtitulo' => $this->descricao,
            'cadastro'  => $this->configuracao(),
            'registro'  => $registro,
        ]);
    }

    public function deletar(int $id): void
    {
        $this->exigirPermissao($this->slugModulo . '_deletar', $this->rotaBase);

        if ($this->servico()->moverParaLixeira($id)) {
            $this->mensagem->sucesso('Registro movido para a lixeira com sucesso.')->mensagemJS('top center')->flash();
        } else {
            $this->mensagem->erro("Não foi possível mover o registro de {$this->tituloSingular} para a lixeira.")->mensagemJS('top center')->flash();
        }

        Helpers::redirecionar($this->rotaBase);
    }

    public function lixeira(): void
    {
        $this->exigirPermissao($this->slugModulo . '_deletar', $this->rotaBase);

        echo $this->template->renderizar('cadastros/lixeira.html', [
            'titulo'    => 'Lixeira de ' . $this->titulo,
            'subtitulo' => 'Registros excluídos — restaure ou remova definitivamente',
            'cadastro'  => $this->configuracao(),
            'registros' => $this->servico()->listarLixeira(),
        ]);
    }

    public function restaurar(int $id): void
    {
        $this->exigirPermissao($this->slugModulo . '_deletar', $this->rotaBase);

        if ($this->servico()->restaurar($id)) {
            $this->mensagem->sucesso('Registro restaurado com sucesso.')->mensagemJS('top center')->flash();
        } else {
            $this->mensagem->erro('Não foi possível restaurar o registro.')->mensagemJS('top center')->flash();
        }

        Helpers::redirecionar($this->rotaBase . '/lixeira');
    }

    public function excluirPermanente(int $id): void
    {
        $this->exigirPermissao($this->slugModulo . '_deletar', $this->rotaBase);

        if ($this->servico()->excluirPermanente($id)) {
            $this->mensagem->sucesso('Registro excluído permanentemente com sucesso.')->mensagemJS('top center')->flash();
        } else {
            $this->mensagem->erro('Não foi possível excluir o registro permanentemente.')->mensagemJS('top center')->flash();
        }

        Helpers::redirecionar($this->rotaBase . '/lixeira');
    }

    private function exibirFormulario(?CadastroBasicoModel $registro, bool $edicao): void
    {
        echo $this->template->renderizar('cadastros/formulario.html', [
            'titulo'     => ($edicao ? 'Editar ' : 'Cadastrar ') . $this->tituloSingular,
            'subtitulo'  => $this->descricao,
            'cadastro'   => $this->configuracao(),
            'registro'   => $registro,
            'edicao'     => $edicao,
            'acao'       => $edicao
                ? $this->rotaBase . '/atualizar/' . $registro->id
                : $this->rotaBase . '/armazenar',
            'rotaVoltar' => $this->rotaBase,
        ]);
    }
}
