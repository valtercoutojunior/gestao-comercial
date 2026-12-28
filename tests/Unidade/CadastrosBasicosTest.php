<?php

namespace Tests\Unidade;

use App\Core\Request;
use App\Models\BancoModel;
use App\Models\CondicaoPagamentoModel;
use App\Models\FormaPagamentoModel;
use App\Models\ProdutoCategoriaModel;
use App\Models\UnidadeModel;
use App\Requests\BancoRequest;
use App\Requests\ProdutoCategoriaRequest;
use App\Requests\UnidadeRequest;
use App\Services\CadastroBasicoService;
use Tests\TestCase;

final class CadastrosBasicosTest extends TestCase
{
    /** @var array<string, array<int, int>> */
    private array $idsPorTabela = [];

    protected function tearDown(): void
    {
        foreach ($this->idsPorTabela as $tabela => $ids) {
            $ids = array_values(array_unique(array_map('intval', $ids)));

            if ($ids === []) {
                continue;
            }

            $marcadores = implode(',', array_fill(0, count($ids), '?'));

            $this->db()
                ->prepare("DELETE FROM auditoria WHERE tabela = ? AND registro_id IN ({$marcadores})")
                ->execute(array_merge([$tabela], $ids));

            $this->db()
                ->prepare("DELETE FROM {$tabela} WHERE id IN ({$marcadores})")
                ->execute($ids);
        }

        $this->idsPorTabela = [];

        parent::tearDown();
    }

    private function registrarId(string $tabela, int $id): int
    {
        $this->idsPorTabela[$tabela][] = $id;

        return $id;
    }

    public function testModelsApontamParaAsTabelasCorretas(): void
    {
        $this->assertSame('produto_categorias', (new ProdutoCategoriaModel())->getTable());
        $this->assertSame('unidades', (new UnidadeModel())->getTable());
        $this->assertSame('formas_pagamento', (new FormaPagamentoModel())->getTable());
        $this->assertSame('condicoes_pagamento', (new CondicaoPagamentoModel())->getTable());
        $this->assertSame('bancos', (new BancoModel())->getTable());
    }

    public function testCadastroNormalizaTextosSiglaEDescricaoVazia(): void
    {
        $servico = new CadastroBasicoService(UnidadeModel::class);

        $registro = $servico->criar([
            'nome'      => '  ' . self::MARCA . ' unidade  ',
            'sigla'     => ' kg ',
            'descricao' => '   ',
            'status'    => 'status-invalido',
        ]);

        $this->assertNotNull($registro);
        $id = $this->registrarId('unidades', (int) $registro->id);

        $salvo = $servico->buscar($id);

        $this->assertNotNull($salvo);
        $this->assertSame(self::MARCA . ' unidade', $salvo->nome);
        $this->assertSame('KG', $salvo->sigla);
        $this->assertNull($salvo->descricao);
        $this->assertSame('ativa', $salvo->status);
    }

    public function testCicloDeVidaComLixeiraRestauracaoExclusaoPermanenteEAuditoria(): void
    {
        $servico = new CadastroBasicoService(FormaPagamentoModel::class);
        $nome = self::MARCA . ' forma ' . uniqid('', false);

        $criado = $servico->criar([
            'nome'      => $nome,
            'descricao' => 'Descrição inicial',
            'status'    => 'ativa',
        ]);

        $this->assertNotNull($criado);
        $id = $this->registrarId('formas_pagamento', (int) $criado->id);

        $this->assertSame(1, (int) $this->valor(
            'SELECT COUNT(*) FROM auditoria WHERE tabela = ? AND registro_id = ? AND evento = ?',
            ['formas_pagamento', $id, 'create']
        ));

        $atualizado = $servico->atualizar($id, [
            'nome'      => $nome . ' atualizada',
            'descricao' => 'Descrição atualizada',
            'status'    => 'inativa',
        ]);

        $this->assertNotNull($atualizado);
        $this->assertSame('inativa', $atualizado->status);
        $this->assertSame(1, (int) $this->valor(
            'SELECT COUNT(*) FROM auditoria WHERE tabela = ? AND registro_id = ? AND evento = ?',
            ['formas_pagamento', $id, 'update']
        ));

        $this->assertTrue($servico->moverParaLixeira($id));
        $this->assertNull($servico->buscar($id));

        $idsNaLixeira = array_map(static fn(object $registro): int => (int) $registro->id, $servico->listarLixeira());
        $this->assertContains($id, $idsNaLixeira);

        $this->assertTrue($servico->restaurar($id));
        $this->assertNotNull($servico->buscar($id));
        $this->assertSame(1, (int) $this->valor(
            'SELECT COUNT(*) FROM auditoria WHERE tabela = ? AND registro_id = ? AND evento = ?',
            ['formas_pagamento', $id, 'restore']
        ));

        $this->assertTrue($servico->excluirPermanente($id));
        $this->assertNull((new FormaPagamentoModel())->buscarComDeletados($id));
        $this->assertSame(2, (int) $this->valor(
            'SELECT COUNT(*) FROM auditoria WHERE tabela = ? AND registro_id = ? AND evento = ?',
            ['formas_pagamento', $id, 'delete']
        ));
    }

    public function testUnicidadeIgnoraRegistrosNaLixeiraEExcluiOProprioId(): void
    {
        $nome = self::MARCA . ' categoria ' . uniqid('', false);

        $request = new ProdutoCategoriaRequest(new Request([], [
            'nome'   => $nome,
            'status' => 'ativa',
        ], [], []));

        $this->assertTrue($request->validar(), implode(' ', $request->erros()));

        $servico = new CadastroBasicoService(ProdutoCategoriaModel::class);
        $criado = $servico->criar($request->validados());

        $this->assertNotNull($criado);
        $id = $this->registrarId('produto_categorias', (int) $criado->id);

        $duplicado = new ProdutoCategoriaRequest(new Request([], [
            'nome'   => $nome,
            'status' => 'ativa',
        ], [], []));

        $this->assertFalse($duplicado->validar());
        $this->assertArrayHasKey('nome', $duplicado->erros());

        $mesmoRegistro = new ProdutoCategoriaRequest(new Request([], [
            'nome'   => $nome,
            'status' => 'ativa',
        ], [], []));
        $mesmoRegistro->setRouteParams(['id' => $id]);

        $this->assertTrue($mesmoRegistro->validar(), implode(' ', $mesmoRegistro->erros()));

        $model = new ProdutoCategoriaModel();
        $this->assertTrue($model->existeValorAtivo('nome', $nome));
        $this->assertTrue($model->moverParaLixeira($id));
        $this->assertFalse($model->existeValorAtivo('nome', $nome));

        $aposLixeira = new ProdutoCategoriaRequest(new Request([], [
            'nome'   => $nome,
            'status' => 'ativa',
        ], [], []));

        $this->assertTrue($aposLixeira->validar(), implode(' ', $aposLixeira->erros()));

        $segundo = $servico->criar($aposLixeira->validados());
        $this->assertNotNull($segundo);
        $segundoId = $this->registrarId('produto_categorias', (int) $segundo->id);

        $this->assertNotSame($id, $segundoId);
    }

    public function testValidacaoDeUnidadeNormalizaSiglaEDetectaCamposObrigatorios(): void
    {
        $request = new UnidadeRequest(new Request([], [
            'nome'      => self::MARCA . ' unidade req',
            'sigla'     => ' kg ',
            'descricao' => '',
            'status'    => 'ativa',
        ], [], []));

        $this->assertTrue($request->validar(), implode(' ', $request->erros()));

        $dados = $request->validados();
        $this->assertSame('KG', $dados['sigla']);

        $invalido = new UnidadeRequest(new Request([], [
            'nome'   => self::MARCA . ' unidade invalida',
            'sigla'  => '',
            'status' => 'qualquer',
        ], [], []));

        $this->assertFalse($invalido->validar());
        $this->assertArrayHasKey('sigla', $invalido->erros());
        $this->assertArrayHasKey('status', $invalido->erros());
    }

    public function testCodigoOpcionalDoBancoEArmazenaComoNulo(): void
    {
        $request = new BancoRequest(new Request([], [
            'codigo' => '',
            'nome'   => self::MARCA . ' banco ' . uniqid('', false),
            'status' => 'ativa',
        ], [], []));

        $this->assertTrue($request->validar(), implode(' ', $request->erros()));

        $servico = new CadastroBasicoService(BancoModel::class);
        $criado = $servico->criar($request->validados());

        $this->assertNotNull($criado);
        $id = $this->registrarId('bancos', (int) $criado->id);

        $this->assertNull($servico->buscar($id)->codigo);
    }
}
