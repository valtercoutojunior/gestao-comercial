<?php

namespace Tests\Unidade;

use App\Controllers\UsuarioController;
use App\Core\Auditoria;
use App\Core\Permissoes;
use App\Core\Sessao;
use App\Models\AuditoriaModel;
use App\Models\LoginModel;
use App\Models\UsuarioModel;
use App\Services\EmpresaContextoService;
use Tests\TestCase;

final class UsuariosPermissoesTest extends TestCase
{
    /** @var int[] */
    private array $empresasCriadas = [];

    /** @var int[] */
    private array $filiaisCriadas = [];

    /** @var string[] */
    private array $emailsAuditoria = [];

    protected function tearDown(): void
    {
        (new Sessao())
            ->limpar('empresaId')
            ->limpar('filialId')
            ->limpar('usuarioId')
            ->limpar('precisaTrocarSenha')
            ->limpar('flash');

        if ($this->usuariosCriados !== []) {
            $ids = array_map('intval', $this->usuariosCriados);
            $marcadores = implode(',', array_fill(0, count($ids), '?'));
            $this->db()->prepare("DELETE FROM auditoria WHERE usuario_id IN ({$marcadores})")->execute($ids);
            $this->db()->prepare("DELETE FROM auditoria WHERE tabela = 'usuarios' AND registro_id IN ({$marcadores})")->execute($ids);
        }

        if ($this->emailsAuditoria !== []) {
            foreach ($this->emailsAuditoria as $email) {
                $this->db()->prepare("DELETE FROM auditoria WHERE evento = 'auth_error' AND depois LIKE ?")
                    ->execute(['%' . $email . '%']);
            }
        }

        if ($this->empresasCriadas !== []) {
            $ids = array_map('intval', $this->empresasCriadas);
            $marcadores = implode(',', array_fill(0, count($ids), '?'));

            $this->db()->prepare("DELETE FROM auditoria WHERE empresa_id IN ({$marcadores})")->execute($ids);
            $this->db()->prepare("DELETE FROM usuario_empresas WHERE empresa_id IN ({$marcadores})")->execute($ids);
        }

        if ($this->filiaisCriadas !== []) {
            $ids = array_map('intval', $this->filiaisCriadas);
            $marcadores = implode(',', array_fill(0, count($ids), '?'));

            $this->db()->prepare("DELETE FROM filiais WHERE id IN ({$marcadores})")->execute($ids);
        }

        if ($this->empresasCriadas !== []) {
            $ids = array_map('intval', $this->empresasCriadas);
            $marcadores = implode(',', array_fill(0, count($ids), '?'));

            $this->db()->prepare("DELETE FROM empresas WHERE id IN ({$marcadores})")->execute($ids);
        }

        $this->empresasCriadas = [];
        $this->filiaisCriadas = [];
        $this->emailsAuditoria = [];

        parent::tearDown();
    }

    private function permissaoId(string $slug): int
    {
        return (int) $this->valor('SELECT id FROM permissoes WHERE slug = :slug', ['slug' => $slug]);
    }

    private function criarEmpresa(string $nome): int
    {
        $stmt = $this->db()->prepare(
            "INSERT INTO empresas (razao_social, nome_fantasia, status) VALUES (?, ?, 'ativa')"
        );
        $stmt->execute([$nome, $nome]);

        $id = (int) $this->db()->lastInsertId();
        $this->empresasCriadas[] = $id;

        return $id;
    }

    private function criarFilial(int $empresaId, string $nome, bool $matriz = false): int
    {
        $stmt = $this->db()->prepare(
            "INSERT INTO filiais (empresa_id, codigo, nome, matriz, status) VALUES (?, ?, ?, ?, 'ativa')"
        );
        $stmt->execute([$empresaId, strtoupper(self::MARCA . '-' . uniqid()), $nome, $matriz ? 1 : 0]);

        $id = (int) $this->db()->lastInsertId();
        $this->filiaisCriadas[] = $id;

        return $id;
    }

    public function testPapeisComerciaisRecebemPermissoesDaEtapa(): void
    {
        $gerenteId = $this->criarUsuario(self::MARCA . ' gerente', 'gerente');
        $vendedorId = $this->criarUsuario(self::MARCA . ' vendedor', 'vendedor');
        $estoquistaId = $this->criarUsuario(self::MARCA . ' estoquista', 'estoquista');
        $financeiroId = $this->criarUsuario(self::MARCA . ' financeiro', 'financeiro');

        $gerente = (new UsuarioModel())->buscarPorId($gerenteId);
        $vendedor = (new UsuarioModel())->buscarPorId($vendedorId);
        $estoquista = (new UsuarioModel())->buscarPorId($estoquistaId);
        $financeiro = (new UsuarioModel())->buscarPorId($financeiroId);

        $this->assertTrue($gerente->temPermissao('vendas_index'));
        $this->assertTrue($gerente->temPermissao('usuarios_status'));
        $this->assertTrue($vendedor->temPermissao('vendas_index'));
        $this->assertFalse($vendedor->temPermissao('produtos_cadastrar'));
        $this->assertTrue($estoquista->temPermissao('produtos_cadastrar'));
        $this->assertTrue($financeiro->temPermissao('financeiro_baixar'));
    }

    public function testPermissoesIndividuaisSobrescrevemNiveis(): void
    {
        $usuarioId = $this->criarUsuario(self::MARCA . ' vendedor', 'vendedor');
        $usuario = (new UsuarioModel())->buscarPorId($usuarioId);

        $this->assertTrue($usuario->temPermissao('vendas_index'));
        $this->assertFalse($usuario->temPermissao('produtos_cadastrar'));

        $produtoId = $this->permissaoId('produtos_cadastrar');
        $vendaId = $this->permissaoId('vendas_index');

        $this->assertTrue($usuario->sincronizarPermissoesIndividuais([
            $produtoId => 'conceder',
            $vendaId => 'negar',
        ]));

        $recarregado = (new UsuarioModel())->buscarPorId($usuarioId);

        $this->assertTrue($recarregado->temPermissao('produtos_cadastrar'));
        $this->assertFalse($recarregado->temPermissao('vendas_index'));
        $this->assertSame('conceder', $recarregado->permissoesIndividuaisMap()[$produtoId]);
        $this->assertSame('negar', $recarregado->permissoesIndividuaisMap()[$vendaId]);

        $this->assertTrue($recarregado->sincronizarPermissoesIndividuais([]));
        $recarregado = (new UsuarioModel())->buscarPorId($usuarioId);
        $this->assertTrue($recarregado->temPermissao('vendas_index'));
        $this->assertFalse($recarregado->temPermissao('produtos_cadastrar'));
    }

    public function testIsolamentoPorEmpresaEFilial(): void
    {
        $empresaA = $this->criarEmpresa(self::MARCA . ' Empresa A');
        $empresaB = $this->criarEmpresa(self::MARCA . ' Empresa B');
        $filialA1 = $this->criarFilial($empresaA, self::MARCA . ' Filial A1', true);
        $filialA2 = $this->criarFilial($empresaA, self::MARCA . ' Filial A2');
        $filialB1 = $this->criarFilial($empresaB, self::MARCA . ' Filial B1', true);

        $usuarioId = $this->criarUsuario(self::MARCA . ' vendedor', 'vendedor');
        $usuario = (new UsuarioModel())->buscarPorId($usuarioId);
        $servico = new EmpresaContextoService();

        $this->assertTrue($usuario->sincronizarEmpresas([
            $empresaA => [
                'acessar' => '1',
                'todas_filiais' => '0',
                'filiais' => [$filialA1],
            ],
        ]));

        $this->assertTrue($servico->podeAcessarEmpresa($usuario, $empresaA));
        $this->assertFalse($servico->podeAcessarEmpresa($usuario, $empresaB));
        $this->assertTrue($servico->podeAcessarFilial($usuario, $empresaA, $filialA1));
        $this->assertFalse($servico->podeAcessarFilial($usuario, $empresaA, $filialA2));
        $this->assertFalse($servico->podeAcessarFilial($usuario, $empresaB, $filialB1));
        $this->assertCount(1, $servico->filiaisDoUsuario($usuario, $empresaA));

        $this->assertTrue($usuario->sincronizarEmpresas([
            $empresaA => [
                'acessar' => '1',
                'todas_filiais' => '1',
                'filiais' => [],
            ],
        ]));

        $this->assertTrue($servico->podeAcessarFilial($usuario, $empresaA, $filialA2));
        $this->assertFalse($servico->podeAcessarFilial($usuario, $empresaB, $filialB1));
        $this->assertCount(2, $servico->filiaisDoUsuario($usuario, $empresaA));

        $this->assertTrue($usuario->sincronizarEmpresas([]));
        $this->assertFalse($servico->podeAcessarEmpresa($usuario, $empresaA));
    }

    public function testContextoDeSessaoRespeitaEmpresaEFilial(): void
    {
        $empresaA = $this->criarEmpresa(self::MARCA . ' Empresa Contexto A');
        $empresaB = $this->criarEmpresa(self::MARCA . ' Empresa Contexto B');
        $filialA1 = $this->criarFilial($empresaA, self::MARCA . ' Filial Contexto A1', true);
        $filialB1 = $this->criarFilial($empresaB, self::MARCA . ' Filial Contexto B1', true);

        $usuarioId = $this->criarUsuario(self::MARCA . ' vendedor', 'vendedor');
        $usuario = (new UsuarioModel())->buscarPorId($usuarioId);
        $usuario->sincronizarEmpresas([
            $empresaA => ['acessar' => '1', 'todas_filiais' => '1', 'filiais' => []],
        ]);

        $servico = new EmpresaContextoService();

        $this->assertTrue($servico->definirContexto($usuario, $empresaA, $filialA1));
        $this->assertSame($empresaA, $servico->empresaAtual());
        $this->assertSame($filialA1, $servico->filialAtual());
        $this->assertFalse($servico->definirContexto($usuario, $empresaB, $filialB1));

        $servico->limparContexto();
        $this->assertNull($servico->empresaAtual());
        $this->assertNull($servico->filialAtual());
    }

    public function testUsuarioInativoPerdeAcessoNaSessao(): void
    {
        $usuarioId = $this->criarUsuario(self::MARCA . ' inativo', 'vendedor');
        $sessao = new Sessao();
        $sessao
            ->criar('usuarioId', $usuarioId)
            ->criar('empresaId', 999)
            ->criar('filialId', 888)
            ->criar('precisaTrocarSenha', true);

        $this->assertNotNull(UsuarioController::usuario());

        $this->db()->prepare('UPDATE usuarios SET status = ? WHERE id = ?')
            ->execute(['inativo', $usuarioId]);

        $this->assertNull(UsuarioController::usuario());
        $this->assertFalse($sessao->checar('usuarioId'));
        $this->assertFalse($sessao->checar('empresaId'));
        $this->assertFalse($sessao->checar('filialId'));
        $this->assertFalse($sessao->checar('precisaTrocarSenha'));
    }

    public function testSeisPapeisObrigatoriosAcessamPainelAdmin(): void
    {
        $papeis = [
            'super_administrador',
            'administrador',
            'gerente',
            'vendedor',
            'estoquista',
            'financeiro',
        ];

        foreach ($papeis as $slug) {
            $usuarioId = $this->criarUsuario(self::MARCA . ' ' . $slug, $slug);
            $usuario = (new UsuarioModel())->buscarPorId($usuarioId);

            $this->assertNotNull($usuario, "Usuário do papel {$slug} deve existir");
            $this->assertTrue(Permissoes::podeAcessarAdmin($usuario), "Papel {$slug} deve acessar o painel admin");
        }
    }

    public function testSuperAdminMantemAcessoMesmoComNegacaoIndividual(): void
    {
        $superId = $this->criarUsuario(self::MARCA . ' superadmin', 'super_administrador');
        $super = (new UsuarioModel())->buscarPorId($superId);
        $vendasId = $this->permissaoId('vendas_index');

        $this->assertTrue($super->sincronizarPermissoesIndividuais([$vendasId => 'negar']));

        $recarregado = (new UsuarioModel())->buscarPorId($superId);
        $this->assertTrue($recarregado->temPermissao('vendas_index'));
    }

    public function testAutenticacaoEAuditoriaDeAcesso(): void
    {
        $usuarioId = $this->criarUsuario(self::MARCA . ' auth', 'vendedor');
        $usuario = (new UsuarioModel())->buscarPorId($usuarioId);
        $login = new LoginModel();
        $sessao = new Sessao();

        $emailInexistente = strtolower(self::MARCA . '.inexistente.' . uniqid('', false) . '@teste.local');
        $this->emailsAuditoria[] = $emailInexistente;

        $this->assertFalse($login->autenticar(['email' => $emailInexistente, 'senha' => '123456']));
        $this->assertFalse($login->autenticar(['email' => $usuario->email, 'senha' => 'senha_errada']));
        $this->assertFalse($sessao->checar('usuarioId'));

        $this->assertTrue($login->autenticar(['email' => $usuario->email, 'senha' => '123456']));
        $this->assertTrue($sessao->checar('usuarioId'));
        $this->assertSame($usuarioId, (int) $sessao->usuarioId);

        $loginCount = (int) $this->valor(
            "SELECT COUNT(*) FROM auditoria WHERE usuario_id = ? AND evento = 'login'",
            [$usuarioId]
        );
        $this->assertSame(1, $loginCount);

        $erroCount = (int) $this->valor(
            "SELECT COUNT(*) FROM auditoria WHERE registro_id = ? AND evento = 'auth_error'",
            [$usuarioId]
        );
        $this->assertSame(1, $erroCount);

        $this->db()->prepare('UPDATE usuarios SET status = ? WHERE id = ?')->execute(['bloqueado', $usuarioId]);
        $sessao->limpar('usuarioId');
        $this->assertFalse($login->autenticar(['email' => $usuario->email, 'senha' => '123456']));
        $this->assertFalse($sessao->checar('usuarioId'));

        $motivoBloqueado = (string) $this->valor(
            "SELECT depois FROM auditoria WHERE registro_id = ? AND evento = 'auth_error' ORDER BY id DESC LIMIT 1",
            [$usuarioId]
        );
        $this->assertStringContainsString('conta_bloqueada', $motivoBloqueado);
    }

    public function testIsolamentoDeUsuariosEAuditoriaPorEmpresa(): void
    {
        $empresaA = $this->criarEmpresa(self::MARCA . ' Iso A');
        $empresaB = $this->criarEmpresa(self::MARCA . ' Iso B');
        $filialA = $this->criarFilial($empresaA, self::MARCA . ' Filial Iso A', true);
        $filialB = $this->criarFilial($empresaB, self::MARCA . ' Filial Iso B', true);

        $marcaBusca = self::MARCA . 'ISO' . uniqid('', false);
        $userAId = $this->criarUsuario($marcaBusca . ' Alpha', 'vendedor');
        $userBId = $this->criarUsuario($marcaBusca . ' Beta', 'vendedor');

        $userA = (new UsuarioModel())->buscarPorId($userAId);
        $userB = (new UsuarioModel())->buscarPorId($userBId);

        $userA->sincronizarEmpresas([$empresaA => ['acessar' => '1', 'todas_filiais' => '1', 'filiais' => []]]);
        $userB->sincronizarEmpresas([$empresaB => ['acessar' => '1', 'todas_filiais' => '1', 'filiais' => []]]);

        $this->assertTrue($userA->pertenceAEmpresa($empresaA));
        $this->assertFalse($userA->pertenceAEmpresa($empresaB));

        $listaA = $userA->buscarParaDatatable($marcaBusca, 'nome', 'ASC', 0, 20, $empresaA);
        $this->assertSame(1, $listaA['filtrados']);
        $this->assertSame($userAId, (int) $listaA['dados'][0]->id);

        $ativosA = $userA->buscarAtivos($empresaA);
        $idsAtivosA = array_map(fn($u) => (int) $u->id, $ativosA);
        $this->assertContains($userAId, $idsAtivosA);
        $this->assertNotContains($userBId, $idsAtivosA);

        $this->assertTrue(AuditoriaModel::registrar($userAId, 'update', 'usuario_permissoes', $userAId, '127.0.0.1', null, ['ok' => true], $empresaA, $filialA));
        $this->assertTrue(AuditoriaModel::registrar($userBId, 'access_denied', 'permissoes', 0, '127.0.0.1', null, ['rota' => '/admin/usuarios'], $empresaB, $filialB));

        $auditoriaModel = new AuditoriaModel();
        $exportA = $auditoriaModel->buscarTodasParaExportar(null, $empresaA);
        $this->assertCount(1, $exportA);
        $this->assertSame($empresaA, (int) $exportA[0]->empresa_id);
        $this->assertSame($filialA, (int) $exportA[0]->filial_id);

        $usuariosAuditoriaA = array_map(fn($u) => (int) $u->id, $auditoriaModel->buscarUsuariosComAuditoria($empresaA));
        $this->assertContains($userAId, $usuariosAuditoriaA);
        $this->assertNotContains($userBId, $usuariosAuditoriaA);

        $this->assertStringContainsString('permissões individuais', $auditoriaModel->descrever($exportA[0]));

        $exportB = $auditoriaModel->buscarTodasParaExportar(null, $empresaB);
        $this->assertCount(1, $exportB);
        $this->assertStringContainsString('Acesso negado', $auditoriaModel->descrever($exportB[0]));

        $sessao = new Sessao();
        $sessao->criar('usuarioId', $userAId)->criar('empresaId', $empresaA)->criar('filialId', $filialA);
        $this->assertTrue(Auditoria::registrar('update', 'usuario_empresas', $userAId, null, ['teste' => true]));
        $ultimoEmp = (int) $this->valor(
            "SELECT empresa_id FROM auditoria WHERE usuario_id = ? AND tabela = 'usuario_empresas' ORDER BY id DESC LIMIT 1",
            [$userAId]
        );
        $this->assertSame($empresaA, $ultimoEmp);
    }

    public function testEmpresaOuFilialInativaBloqueiaAcesso(): void
    {
        $empresaId = $this->criarEmpresa(self::MARCA . ' Inativa');
        $filialId = $this->criarFilial($empresaId, self::MARCA . ' Filial Inativa', true);

        $usuarioId = $this->criarUsuario(self::MARCA . ' ctx_inativa', 'vendedor');
        $usuario = (new UsuarioModel())->buscarPorId($usuarioId);
        $usuario->sincronizarEmpresas([$empresaId => ['acessar' => '1', 'todas_filiais' => '1', 'filiais' => []]]);

        $servico = new EmpresaContextoService();
        $this->assertTrue($servico->podeAcessarFilial($usuario, $empresaId, $filialId));

        $this->db()->prepare("UPDATE filiais SET status = 'inativa' WHERE id = ?")->execute([$filialId]);
        $this->assertFalse($servico->podeAcessarFilial($usuario, $empresaId, $filialId));

        $this->db()->prepare("UPDATE empresas SET status = 'inativa' WHERE id = ?")->execute([$empresaId]);
        $this->assertFalse($servico->podeAcessarEmpresa($usuario, $empresaId));
    }
}
