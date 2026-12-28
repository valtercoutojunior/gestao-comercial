<?php

namespace App\Core;

use App\Controllers\UsuarioController;

class Permissoes
{
    /**
     * Módulos editoriais mantidos isolados até a limpeza autorizada do blog.
     *
     * @var string[]
     */
    private const MODULOS_EDITORIAIS = [
        'posts',
        'categorias',
        'tags',
        'post_tags',
        'carousels',
        'paginas',
        'redes_sociais',
        'menus',
        'comentarios',
        'midias',
        'seo',
        'newsletter',
    ];

    /**
     * Retorna o usuário logado (ou null).
     *
     * @return mixed|null
     */
    public static function usuario()
    {
        return UsuarioController::usuario();
    }

    /**
     * Verifica se o usuário logado possui a permissão informada (por slug).
     *
     * @param string $slug
     * @return bool
     */
    public static function temPermissao(string $slug): bool
    {
        $usuario = self::usuario();
        if (!$usuario) {
            return false;
        }

        if (method_exists($usuario, 'isSuperAdmin') && $usuario->isSuperAdmin()) {
            return true;
        }

        return method_exists($usuario, 'temPermissao') ? $usuario->temPermissao($slug) : false;
    }

    /**
     * Verifica se o usuário possui determinado nível (id, slug ou nome).
     *
     * @param int|string $nivel
     * @return bool
     */
    public static function temNivel($nivel): bool
    {
        $usuario = self::usuario();

        if (!$usuario) {
            return false;
        }

        if (method_exists($usuario, 'isSuperAdmin') && $usuario->isSuperAdmin()) {
            return true;
        }
        return method_exists($usuario, 'temNivel') ? $usuario->temNivel($nivel) : false;
    }


    /**
     * Verifica se o usuário logado tem o nivel de acesso super_admin
     *
     * @return boolean
     */
    public static function ehSuperAdmin(): bool
    {
        $usuario = self::usuario();

        return $usuario !== null && method_exists($usuario, 'isSuperAdmin') && $usuario->isSuperAdmin();
    }

    /**
     * Verifica se o usuário logado tem acesso ao painel administrativo,
     * ou seja, possui os níveis "administrador" ou "super_administrador".
     *
     * @return boolean
     */
    public static function ehAdministrador(): bool
    {
        return self::temNivel('administrador');
    }

    /**
     * Verifica se o usuário logado integra a equipe editorial, ou seja,
     * possui o nível "editor" (ou é administrador/super administrador).
     *
     * A equipe editorial entra no painel administrativo, mas só enxerga e
     * executa o que as suas permissões permitem.
     *
     * @return boolean
     */
    public static function ehEquipeEditorial(): bool
    {
        return self::ehAdministrador() || self::temNivel('editor');
    }

    /**
     * Verifica se o usuário pode acessar o painel administrativo.
     *
     * Mantém o acesso dos níveis administrativo/editorial e libera papéis
     * comerciais que possuam ao menos uma permissão de módulo não editorial.
     * As permissões específicas continuam sendo exigidas por cada controller.
     */
    public static function podeAcessarAdmin(mixed $usuario = null): bool
    {
        $usuario ??= self::usuario();

        if (!$usuario) {
            return false;
        }

        if (method_exists($usuario, 'isSuperAdmin') && $usuario->isSuperAdmin()) {
            return true;
        }

        if (
            method_exists($usuario, 'temNivel')
            && ($usuario->temNivel('administrador') || $usuario->temNivel('editor'))
        ) {
            return true;
        }

        if (!method_exists($usuario, 'permissoesAgregadas')) {
            return false;
        }

        foreach ($usuario->permissoesAgregadas() as $permissao) {
            $modulo = '';
            $slug = '';

            if (is_object($permissao)) {
                $modulo = (string) ($permissao->modulo ?? '');
                $slug = (string) ($permissao->slug ?? '');
            } elseif (is_array($permissao)) {
                $modulo = (string) ($permissao['modulo'] ?? '');
                $slug = (string) ($permissao['slug'] ?? '');
            }

            if ($modulo !== '') {
                if (!in_array($modulo, self::MODULOS_EDITORIAIS, true)) {
                    return true;
                }

                continue;
            }

            if ($slug !== '' && !self::permissaoEditorial($slug)) {
                return true;
            }
        }

        return false;
    }

    private static function permissaoEditorial(string $slug): bool
    {
        foreach (self::MODULOS_EDITORIAIS as $modulo) {
            if ($slug === $modulo || str_starts_with($slug, $modulo . '_')) {
                return true;
            }
        }

        return false;
    }

    //Verifica se o usuário está logado
    public static function logado(): bool
    {
        return self::usuario() !== null;
    }


    /**
     * Retorna os níveis de acesso do usuário logado.
     *
     * @return array
     */
    public static function niveisAcesso(): array
    {
        $usuario = self::usuario();
        if (!$usuario || !method_exists($usuario, 'niveis')) {
            return [];
        }

        return $usuario->niveis();
    }


    /**
     * Retorna os nomes dos níveis de acesso do usuário 
     * logado como uma string separada por vírgulas.
     *
     * @return string
     */    
    public static function niveisAcessoNomes(): string
    {
        $niveis = self::niveisAcesso();
        if (empty($niveis)) {
            return '';
        }

        return implode(', ', array_map(fn($nivel) => $nivel->nome, $niveis));
    }
}
