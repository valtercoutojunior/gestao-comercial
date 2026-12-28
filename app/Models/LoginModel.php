<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Helpers;
use App\Core\Mensagem;
use App\Core\Sessao;
use App\Core\Throttle;

class LoginModel
{
    private Mensagem $mensagem;

    public function __construct()
    {
        $this->mensagem = new Mensagem();
    }

    /**
     * Autentica o usuário no sistema com e-mail e senha, e cria a sessão
     * caso as credenciais sejam válidas.
     *
     * @param array $dados
     * @return bool
     */
    public function autenticar(array $dados): bool
    {
        //Busca os dados do usuario informado pelo e-mail
        $usuario = (new UsuarioModel())->buscarPorEmail($dados['email']);

        if (!$usuario) {
            Auditoria::registrar('auth_error', 'usuarios', 0, null, ['email' => $dados['email']]);
            $this->mensagem->aviso('Dados incorretos')->flash();
            return false;
        }

        //Compara a senha digitada no login com a senha do banco de dados
        if (!Helpers::verificarSenha($dados['senha'], $usuario->senha)) {
            Auditoria::registrar('auth_error', 'usuarios', (int) $usuario->id, null, ['email' => $dados['email']]);
            $this->mensagem->aviso('Dados incorretos')->flash();
            return false;
        }

        //Verifica se o usuario já ativou a sua conta ou está bloqueado
        if ($usuario->status !== 'ativo') {
            Auditoria::registrar('auth_error', 'usuarios', (int) $usuario->id, null, [
                'email'  => $dados['email'],
                'status' => $usuario->status,
                'motivo' => $usuario->status === 'bloqueado' ? 'conta_bloqueada' : 'conta_inativa',
            ]);
            $texto = $usuario->status === 'bloqueado'
                ? 'Sua conta está bloqueada. Entre em contato com o administrador.'
                : 'Sua conta está inativa ou ainda não foi ativada. Verifique seu e-mail ou contate o administrador.';
            $this->mensagem->aviso($texto)->flash();
            return false;
        }

        // Regenera o ID da sessão para evitar fixação/sequestro de sessão
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }

        $usuario->ultimo_login = date('Y-m-d H:i:s');
        $usuario->salvar();

        $sessao = new Sessao();
        $sessao->criar('usuarioId', $usuario->id);

        // Se a conta foi criada com senha padrão (seeder), obriga a trocar a senha
        if (isset($usuario->precisa_trocar_senha) && (int) $usuario->precisa_trocar_senha === 1) {
            $sessao->criar('precisaTrocarSenha', true);
        }

        Throttle::limpar('login');

        Auditoria::login((int) $usuario->id);
        $this->mensagem->sucesso("Olá, {$usuario->nome}, seja bem-vindo ao seu painel de controle")->mensagemJS()->flash();
        
        return true;
    }
}