<?php

namespace Tests\Unidade;

use App\Core\Permissoes;
use PHPUnit\Framework\TestCase;

final class AcessoAdminTest extends TestCase
{
    public function testVisitanteNaoAcessaOPainel(): void
    {
        $this->assertFalse(Permissoes::podeAcessarAdmin(null));
    }

    public function testUsuarioSemPermissoesNaoAcessaOPainel(): void
    {
        $this->assertFalse(Permissoes::podeAcessarAdmin($this->usuario()));
    }

    public function testPermissoesApenasEditoriaisNaoLiberamOPainel(): void
    {
        $usuario = $this->usuario([], [
            ['slug' => 'posts_index', 'modulo' => 'posts'],
            ['slug' => 'categorias_index', 'modulo' => 'categorias'],
        ]);

        $this->assertFalse(Permissoes::podeAcessarAdmin($usuario));
    }

    public function testPermissaoDeModuloComercialLiberaOPainel(): void
    {
        $usuario = $this->usuario([], [
            ['slug' => 'clientes_index', 'modulo' => 'clientes'],
        ]);

        $this->assertTrue(Permissoes::podeAcessarAdmin($usuario));
    }

    public function testNiveisAdministrativoEEditorialContinuamLiberandoOPainel(): void
    {
        $this->assertTrue(Permissoes::podeAcessarAdmin($this->usuario(['administrador'])));
        $this->assertTrue(Permissoes::podeAcessarAdmin($this->usuario(['editor'])));
    }

    public function testSuperAdministradorTemAcessoIrrestrito(): void
    {
        $this->assertTrue(Permissoes::podeAcessarAdmin($this->usuario([], [], true)));
    }

    public function testFallbackPorSlugQuandoModuloNaoEstaDisponivel(): void
    {
        $editorial = $this->usuario([], [
            ['slug' => 'posts_index', 'modulo' => ''],
        ]);
        $comercial = $this->usuario([], [
            ['slug' => 'produtos_index', 'modulo' => ''],
        ]);

        $this->assertFalse(Permissoes::podeAcessarAdmin($editorial));
        $this->assertTrue(Permissoes::podeAcessarAdmin($comercial));
    }

    /**
     * @param array<int, string> $niveis
     * @param array<int, array<string, string>> $permissoes
     */
    private function usuario(array $niveis = [], array $permissoes = [], bool $superAdmin = false): object
    {
        return new class ($niveis, $permissoes, $superAdmin) {
            /**
             * @param array<int, string> $niveis
             * @param array<int, array<string, string>> $permissoes
             */
            public function __construct(
                private array $niveis,
                private array $permissoes,
                private bool $superAdmin
            ) {
            }

            public function isSuperAdmin(): bool
            {
                return $this->superAdmin;
            }

            public function temNivel(string $slug): bool
            {
                return in_array($slug, $this->niveis, true);
            }

            /**
             * @return array<int, object>
             */
            public function permissoesAgregadas(): array
            {
                return array_map(static fn(array $permissao): object => (object) $permissao, $this->permissoes);
            }
        };
    }
}
