<?php

namespace App\Controllers\Admin;

use App\Controllers\UsuarioController;
use App\Core\Auditoria;
use App\Core\Controller;
use App\Core\Helpers;
use App\Core\Mensagem;
use App\Core\Permissoes;
use App\Core\Sessao;
use App\Services\AuditoriaService;
use App\Services\EmpresaContextoService;

class AdminController extends Controller
{

    //Propriedade para armazenar o usuario logado
    protected ?object $usuario = null;
    // Níveis permitidos para acessar as rotas herdadas deste controller.
    // Deixe vazio para apenas checar se está logado.
    protected array $niveisRequeridos = [];
    // Permissões (slugs) requeridas para acessar as rotas deste controller.
    // Ex: ['posts.index', 'posts.edit']
    protected array $permissoesRequeridas = [];


    /**
     * Construtor da classe
     */
    public function __construct()
    {
        //Define o caminho das views
        parent::__construct('templates/admin/views');

        //Verifica se o usuário esta logado
        $this->usuario = UsuarioController::usuario();

        // Se usuário não estiver logado, ou não possuir níveis/permissões necessárias, redireciona
        if (!$this->usuario || !$this->autorizado()) {
            // Logado, porém sem nível de administrador → área pública do usuário
            if ($this->usuario) {
                $this->registrarAcessoNegado('painel_admin', ['motivo' => 'sem_permissao_admin']);
                $this->mensagem->aviso('Esta área é restrita a usuários autorizados. Você foi direcionado para o seu painel.')->flash();
                Helpers::redirecionar('/painel');
            }

            $this->mensagem->erro('Ops!!! Para acessar essa página você precisa estar logado e ter permissão.')->flash();
            (new Sessao())->limpar('usuarioId');
            Helpers::redirecionar('/admin/login');
        }

        (new EmpresaContextoService())->garantirContexto($this->usuario);
    }


    /**
     * Verifica se o usuário logado tem autorização para acessar as rotas
     * deste controller, com base nos níveis e permissões requeridos.
     *
     * @return bool
     */
    private function autorizado(): bool
    {
        // O painel aceita a equipe editorial e papéis comerciais com
        // permissões administrativas; cada módulo continua exigindo a sua
        // permissão específica.
        if (!Permissoes::podeAcessarAdmin()) {
            return false;
        }

        if (Permissoes::ehSuperAdmin()) {
            return true;
        }

        // Sem restrições declaradas = qualquer administrador logado pode acessar
        if (empty($this->niveisRequeridos) && empty($this->permissoesRequeridas)) {
            return true;
        }

        return $this->checarNiveis() || $this->checarPermissoes();
    }


    protected function exigirPermissao(string $slug, string $redirecionarPara = '/admin/dashboard'): void
    {
        if (!Permissoes::temPermissao($slug)) {
            $this->registrarAcessoNegado($slug, ['tipo' => 'permissao', 'exigida' => $slug]);
            (new \App\Core\Mensagem())->erro('Acesso negado.')->flash();
            Helpers::redirecionar($redirecionarPara);
            exit;
        }
    }

    /**
     * Bloqueia o acesso caso o usuário logado não possua o nível informado.
     *
     * @param int|string $nivel
     * @return void
     */
    protected function exigirNivel($nivel): void
    {
        if (!Permissoes::temNivel($nivel)) {
            $this->registrarAcessoNegado((string) $nivel, ['tipo' => 'nivel', 'exigido' => (string) $nivel]);
            (new Mensagem())->erro('Acesso negado.')->flash();
            Helpers::redirecionar('/admin/dashboard');
            exit;
        }
    }

    /**
     * Registra tentativa de acesso negado na auditoria e no log de atividade.
     *
     * @param array<string, mixed> $detalhes
     */
    protected function registrarAcessoNegado(string $alvo, array $detalhes = []): void
    {
        $rota = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $detalhes['rota'] = $rota;
        $detalhes['alvo'] = $alvo;

        Auditoria::registrar('access_denied', 'permissoes', 0, null, $detalhes);
        (new AuditoriaService())->registrarNegado(
            AuditoriaService::MODULO_AUDITORIA,
            'acesso_negado',
            'rota',
            null,
            $detalhes,
            isset($this->usuario->id) ? (int) $this->usuario->id : null
        );
    }

    /**
     * Retorna os níveis de acesso do usuário logado.
     * Útil para montar dashboards e menus condicionais.
     *
     * @return array
     */
    protected function niveisAcesso(): array
    {
        return Permissoes::niveisAcesso();
    }



    /**
     * Checa se o usuário possui algum dos níveis requeridos pelo controller.
     *
     * @return bool
     */
    private function checarNiveis(): bool
    {
        if (empty($this->niveisRequeridos)) {
            return false;
        }

        foreach ($this->niveisRequeridos as $nivel) {
            if (Permissoes::temNivel($nivel)) {
                return true;
            }
        }

        return false;
    }


    /**
     * Checa se o usuário possui alguma das permissões requeridas pelo controller.
     *
     * @return bool
     */
    private function checarPermissoes(): bool
    {
        if (empty($this->permissoesRequeridas)) {
            return false;
        }

        foreach ($this->permissoesRequeridas as $permissao) {
            if (Permissoes::temPermissao($permissao)) {
                return true;
            }
        }

        return false;
    }
}
