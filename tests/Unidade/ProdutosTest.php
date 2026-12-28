<?php

namespace Tests\Unidade;

use App\Core\Request;
use App\Models\ProdutoCategoriaModel;
use App\Models\ProdutoImagemModel;
use App\Models\ProdutoMarcaModel;
use App\Models\ProdutoModel;
use App\Models\UnidadeModel;
use App\Requests\ProdutoCategoriaRequest;
use App\Requests\ProdutoRequest;
use App\Services\CadastroBasicoService;
use App\Services\ProdutoImagemService;
use App\Services\ProdutoService;
use Tests\TestCase;

final class ProdutosTest extends TestCase
{
    /** @var int[] */
    private array $empresasCriadas = [];
    /** @var int[] */
    private array $produtosCriados = [];
    /** @var int[] */
    private array $categoriasCriadas = [];
    /** @var int[] */
    private array $marcasCriadas = [];
    /** @var int[] */
    private array $unidadesCriadas = [];
    /** @var string[] */
    private array $tempArquivos = [];
    /** @var string[] */
    private array $tempDirs = [];

    protected function tearDown(): void
    {
        $db = $this->db();

        if ($this->produtosCriados !== []) {
            $ids = array_map('intval', $this->produtosCriados);
            $marc = implode(',', array_fill(0, count($ids), '?'));
            $db->prepare("DELETE FROM produto_preco_historico WHERE produto_id IN ({$marc})")->execute($ids);
            $db->prepare("DELETE FROM produto_imagens WHERE produto_id IN ({$marc})")->execute($ids);
            $db->prepare("DELETE FROM auditoria WHERE tabela = 'produtos' AND registro_id IN ({$marc})")->execute($ids);
            $db->prepare("DELETE FROM produtos WHERE id IN ({$marc})")->execute($ids);
        }

        if ($this->categoriasCriadas !== []) {
            $ids = array_map('intval', $this->categoriasCriadas);
            $marc = implode(',', array_fill(0, count($ids), '?'));
            $db->prepare("UPDATE produto_categorias SET parent_id = NULL WHERE id IN ({$marc})")->execute($ids);
            $db->prepare("DELETE FROM auditoria WHERE tabela = 'produto_categorias' AND registro_id IN ({$marc})")->execute($ids);
            $db->prepare("DELETE FROM produto_categorias WHERE id IN ({$marc})")->execute($ids);
        }

        if ($this->marcasCriadas !== []) {
            $ids = array_map('intval', $this->marcasCriadas);
            $marc = implode(',', array_fill(0, count($ids), '?'));
            $db->prepare("DELETE FROM auditoria WHERE tabela = 'produto_marcas' AND registro_id IN ({$marc})")->execute($ids);
            $db->prepare("DELETE FROM produto_marcas WHERE id IN ({$marc})")->execute($ids);
        }

        if ($this->empresasCriadas !== []) {
            $ids = array_map('intval', $this->empresasCriadas);
            $marc = implode(',', array_fill(0, count($ids), '?'));
            // Categorias/marcas/produtos criados por importação CSV dentro das empresas de teste
            $db->prepare("DELETE FROM produto_preco_historico WHERE empresa_id IN ({$marc})")->execute($ids);
            $db->prepare("DELETE FROM produto_imagens WHERE empresa_id IN ({$marc})")->execute($ids);
            $db->prepare("DELETE FROM produtos WHERE empresa_id IN ({$marc})")->execute($ids);
            $db->prepare("UPDATE produto_categorias SET parent_id = NULL WHERE empresa_id IN ({$marc})")->execute($ids);
            $db->prepare("DELETE FROM produto_categorias WHERE empresa_id IN ({$marc})")->execute($ids);
            $db->prepare("DELETE FROM produto_marcas WHERE empresa_id IN ({$marc})")->execute($ids);
            $db->prepare("DELETE FROM empresas WHERE id IN ({$marc})")->execute($ids);
        }

        if ($this->unidadesCriadas !== []) {
            $ids = array_map('intval', $this->unidadesCriadas);
            $marc = implode(',', array_fill(0, count($ids), '?'));
            $db->prepare("DELETE FROM unidades WHERE id IN ({$marc})")->execute($ids);
        }

        foreach ($this->tempArquivos as $arq) {
            if (is_file($arq)) {
                @unlink($arq);
            }
        }

        foreach (array_reverse($this->tempDirs) as $dir) {
            if (is_dir($dir)) {
                $itens = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::CHILD_FIRST
                );
                foreach ($itens as $item) {
                    $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
                }
                @rmdir($dir);
            }
        }

        $this->empresasCriadas = [];
        $this->produtosCriados = [];
        $this->categoriasCriadas = [];
        $this->marcasCriadas = [];
        $this->unidadesCriadas = [];
        $this->tempArquivos = [];
        $this->tempDirs = [];

        parent::tearDown();
    }

    private function criarEmpresa(string $sufixo): int
    {
        $nome = self::MARCA . ' Emp ' . $sufixo;
        $stmt = $this->db()->prepare("INSERT INTO empresas (razao_social, nome_fantasia, status) VALUES (?, ?, 'ativa')");
        $stmt->execute([$nome, $nome]);
        $id = (int) $this->db()->lastInsertId();
        $this->empresasCriadas[] = $id;
        return $id;
    }

    private function criarUnidade(string $sigla): int
    {
        $sigla = strtoupper(substr($sigla . uniqid('', false), 0, 10));
        $stmt = $this->db()->prepare("INSERT INTO unidades (nome, sigla, status) VALUES (?, ?, 'ativa')");
        $stmt->execute([self::MARCA . ' Uni ' . $sigla, $sigla]);
        $id = (int) $this->db()->lastInsertId();
        $this->unidadesCriadas[] = $id;
        return $id;
    }

    private function criarUnidadeComSiglaExata(string $sigla): int
    {
        $existente = $this->valor('SELECT id FROM unidades WHERE sigla = ? AND deletado_em IS NULL LIMIT 1', [$sigla]);
        if ($existente) {
            return (int) $existente;
        }
        $stmt = $this->db()->prepare("INSERT INTO unidades (nome, sigla, status) VALUES (?, ?, 'ativa')");
        $stmt->execute([self::MARCA . ' Uni ' . $sigla, $sigla]);
        $id = (int) $this->db()->lastInsertId();
        $this->unidadesCriadas[] = $id;
        return $id;
    }

    private function criarCategoria(int $empresaId, string $nome, ?int $parentId = null): int
    {
        $cat = (new ProdutoCategoriaModel())->fill([
            'empresa_id' => $empresaId,
            'parent_id'  => $parentId,
            'nome'       => $nome,
            'status'     => 'ativa',
        ]);
        $this->assertTrue($cat->salvar());
        $this->categoriasCriadas[] = (int) $cat->id;
        return (int) $cat->id;
    }

    private function criarMarca(int $empresaId, string $nome): int
    {
        $marca = (new ProdutoMarcaModel())->fill([
            'empresa_id' => $empresaId,
            'nome'       => $nome,
            'status'     => 'ativa',
        ]);
        $this->assertTrue($marca->salvar());
        $this->marcasCriadas[] = (int) $marca->id;
        return (int) $marca->id;
    }

    public function testCadastroAlteracaoHistoricoPrecosELixeira(): void
    {
        $empresaId = $this->criarEmpresa('ProdA');
        $unidadeId = $this->criarUnidade('UN');
        $catPaiId = $this->criarCategoria($empresaId, self::MARCA . ' Eletronicos');
        $subCatId = $this->criarCategoria($empresaId, self::MARCA . ' Notebooks', $catPaiId);
        $marcaId = $this->criarMarca($empresaId, self::MARCA . ' MarcaX');
        $usuarioId = $this->criarUsuario(self::MARCA . ' estoquista', 'estoquista');

        $arvore = (new ProdutoCategoriaModel())->buscarArvore($empresaId);
        $this->assertCount(2, $arvore);
        $this->assertStringContainsString('>', $arvore[1]->nome_hierarquico);

        $servico = new ProdutoService();
        $codigo = 'SKU-' . strtoupper(uniqid('', false));

        $req = new ProdutoRequest(new Request([], [
            'codigo'               => strtolower($codigo),
            'codigo_barras'        => '789' . random_int(1000000000, 9999999999),
            'nome'                 => self::MARCA . ' Notebook Pro',
            'produto_categoria_id' => (string) $subCatId,
            'produto_marca_id'     => (string) $marcaId,
            'unidade_id'           => (string) $unidadeId,
            'tipo'                 => 'produto',
            'controla_estoque'     => '1',
            'preco_custo'          => '1.500,2500',
            'preco_venda'          => '2.500,00',
            'preco_promocional'    => '2.200,00',
            'promocao_inicio'      => date('Y-m-d\TH:i', strtotime('-1 hour')),
            'promocao_fim'         => date('Y-m-d\TH:i', strtotime('+2 days')),
            'estoque_minimo'       => '3,5000',
            'estoque_maximo'       => '20,0000',
            'status'               => 'ativa',
        ], [], []));

        $this->assertTrue($req->validar($empresaId), implode(' ', $req->erros()));

        $produto = $servico->criar($empresaId, $req->validados(), $usuarioId);
        $this->assertNotNull($produto);
        $this->produtosCriados[] = (int) $produto->id;

        $this->assertSame(strtoupper($codigo), $produto->codigo);
        $this->assertSame(1500.25, (float) $produto->preco_custo);
        $this->assertSame(2500.0, (float) $produto->preco_venda);
        $this->assertSame(2200.0, (float) $produto->preco_promocional);

        $detalhado = (new ProdutoModel())->buscarDetalhado((int) $produto->id, $empresaId);
        $this->assertTrue($detalhado->promocao_ativa);
        $this->assertSame(2200.0, (float) $detalhado->preco_efetivo);
        $this->assertStringContainsString('Notebooks', (string) $detalhado->categoria_completa);

        // Alteração sem mudar preço não cria linha extra no histórico
        $atualizadoMesmoPreco = $servico->atualizar((int) $produto->id, $empresaId, [
            'nome' => self::MARCA . ' Notebook Pro v2',
        ], $usuarioId);
        $this->assertNotNull($atualizadoMesmoPreco);
        $this->assertCount(1, $servico->historicoPrecos((int) $produto->id, $empresaId));

        // Alteração de preço cria nova entrada no histórico
        $atualizadoPreco = $servico->atualizar((int) $produto->id, $empresaId, [
            'preco_venda'  => 2799.90,
            'motivo_preco' => 'Reajuste tabela',
        ], $usuarioId);
        $this->assertNotNull($atualizadoPreco);

        $historico = $servico->historicoPrecos((int) $produto->id, $empresaId);
        $this->assertCount(2, $historico);
        $this->assertSame('Reajuste tabela', $historico[0]->motivo);
        $this->assertSame(2500.0, (float) $historico[0]->preco_venda_anterior);
        $this->assertSame(2799.9, (float) $historico[0]->preco_venda_novo);

        // Filtro por categoria pai inclui subcategoria
        $filtroPai = (new ProdutoModel())->listarFiltrado($empresaId, ['categoria_id' => $catPaiId, 'promocao' => 1], 1, 10);
        $this->assertSame(1, $filtroPai['total']);

        // Alternar status e lixeira/restauração
        $this->assertSame('inativa', $servico->alternarStatus((int) $produto->id, $empresaId));
        $this->assertTrue($servico->moverParaLixeira((int) $produto->id, $empresaId));
        $this->assertNull((new ProdutoModel())->buscarPorId((int) $produto->id, $empresaId));
        $this->assertTrue($servico->restaurar((int) $produto->id, $empresaId));
        $this->assertNotNull((new ProdutoModel())->buscarPorId((int) $produto->id, $empresaId));

        // Exclusão permanente
        $this->assertTrue($servico->excluirPermanente((int) $produto->id, $empresaId));
        $this->assertNull((new ProdutoModel())->buscarComDeletados((int) $produto->id, $empresaId));
    }

    public function testValidacoesEIsolamentoPorEmpresa(): void
    {
        $empresaA = $this->criarEmpresa('IsoA');
        $empresaB = $this->criarEmpresa('IsoB');
        $unidadeId = $this->criarUnidade('PC');
        $servico = new ProdutoService();

        $prodA = $servico->criar($empresaA, [
            'codigo'           => 'COD-COMUM',
            'codigo_barras'    => '7890001112223',
            'nome'             => self::MARCA . ' Produto A',
            'unidade_id'       => $unidadeId,
            'tipo'             => 'produto',
            'controla_estoque' => 1,
            'preco_custo'      => 10,
            'preco_venda'      => 20,
            'status'           => 'ativa',
        ]);
        $this->produtosCriados[] = (int) $prodA->id;

        // Mesmo código na empresa B é permitido
        $prodB = $servico->criar($empresaB, [
            'codigo'           => 'COD-COMUM',
            'codigo_barras'    => '7890001112223',
            'nome'             => self::MARCA . ' Produto B',
            'unidade_id'       => $unidadeId,
            'tipo'             => 'produto',
            'controla_estoque' => 1,
            'preco_custo'      => 15,
            'preco_venda'      => 30,
            'status'           => 'ativa',
        ]);
        $this->produtosCriados[] = (int) $prodB->id;

        $this->assertNull((new ProdutoModel())->buscarPorId((int) $prodA->id, $empresaB));
        $this->assertCount(1, (new ProdutoModel())->listarFiltrado($empresaA)['dados']);

        // Duplicidade de código e preço promocional >= venda são barrados
        $reqInvalido = new ProdutoRequest(new Request([], [
            'codigo'            => 'COD-COMUM',
            'nome'              => 'Duplicado',
            'unidade_id'        => (string) $unidadeId,
            'tipo'              => 'produto',
            'preco_custo'       => '10',
            'preco_venda'       => '20',
            'preco_promocional' => '25',
            'status'            => 'ativa',
        ], [], []));
        $this->assertFalse($reqInvalido->validar($empresaA));
        $this->assertArrayHasKey('codigo', $reqInvalido->erros());

        $reqPromoInvalida = new ProdutoRequest(new Request([], [
            'codigo'            => 'COD-UNICO-99',
            'nome'              => 'Promo ruim',
            'unidade_id'        => (string) $unidadeId,
            'tipo'              => 'produto',
            'preco_custo'       => '10',
            'preco_venda'       => '20',
            'preco_promocional' => '20',
            'status'            => 'ativa',
        ], [], []));
        $this->assertFalse($reqPromoInvalida->validar($empresaA));
        $this->assertArrayHasKey('preco_promocional', $reqPromoInvalida->erros());
    }

    public function testUploadValidacoesGaleriaPrincipalERemocao(): void
    {
        $empresaId = $this->criarEmpresa('Img');
        $unidadeId = $this->criarUnidade('UN');
        $produto = (new ProdutoService())->criar($empresaId, [
            'codigo'           => 'IMG-' . uniqid('', false),
            'nome'             => self::MARCA . ' Com Fotos',
            'unidade_id'       => $unidadeId,
            'tipo'             => 'produto',
            'controla_estoque' => 1,
            'preco_custo'      => 5,
            'preco_venda'      => 10,
            'status'           => 'ativa',
        ]);
        $this->produtosCriados[] = (int) $produto->id;

        $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'phpunit_prod_uploads_' . uniqid('', false);
        mkdir($tempDir, 0755, true);
        $this->tempDirs[] = $tempDir;

        $imgService = new ProdutoImagemService($tempDir);

        // Placeholder e proteção .htaccess devem existir
        $this->assertFileExists(dirname(__DIR__, 2) . ProdutoImagemService::PLACEHOLDER);
        $this->assertFileExists(dirname(__DIR__, 2) . '/uploads/produtos/.htaccess');

        // Subdiretório organizado por empresa e produto
        $subDir = $imgService->subDiretorio($empresaId, (int) $produto->id);
        $this->assertSame("produtos/empresa_{$empresaId}/produto_{$produto->id}", $subDir);

        // Rejeita PHP, SVG e GIF disfarçado
        $phpFake = $tempDir . DIRECTORY_SEPARATOR . 'shell.php';
        file_put_contents($phpFake, '<?php echo 1;');
        $this->assertNotNull($imgService->validarArquivoImagem([
            'name' => 'shell.php', 'tmp_name' => $phpFake, 'error' => UPLOAD_ERR_OK, 'size' => filesize($phpFake),
        ]));

        $jpgFake = $tempDir . DIRECTORY_SEPARATOR . 'falso.jpg';
        file_put_contents($jpgFake, '<?php echo "evil";');
        $this->assertNotNull($imgService->validarArquivoImagem([
            'name' => 'falso.jpg', 'tmp_name' => $jpgFake, 'error' => UPLOAD_ERR_OK, 'size' => filesize($jpgFake),
        ]));

        // PNG real é aceito na validação
        $pngReal = $tempDir . DIRECTORY_SEPARATOR . 'real.png';
        $im = imagecreatetruecolor(10, 10);
        imagepng($im, $pngReal);
        imagedestroy($im);

        $this->assertNull($imgService->validarArquivoImagem([
            'name' => 'real.png', 'tmp_name' => $pngReal, 'error' => UPLOAD_ERR_OK, 'size' => filesize($pngReal),
        ]));

        // Registra duas imagens no diretório empresa/produto e testa principal + remoção física
        $pastaProd = $tempDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subDir);
        mkdir($pastaProd, 0755, true);
        $arq1 = $pastaProd . DIRECTORY_SEPARATOR . 'foto1.png';
        $thumb1 = $pastaProd . DIRECTORY_SEPARATOR . 'foto1-thumb.png';
        $arq2 = $pastaProd . DIRECTORY_SEPARATOR . 'foto2.png';
        copy($pngReal, $arq1);
        copy($pngReal, $thumb1);
        copy($pngReal, $arq2);

        $rel1 = '/uploads/' . $subDir . '/foto1.png';
        $relThumb1 = '/uploads/' . $subDir . '/foto1-thumb.png';
        $rel2 = '/uploads/' . $subDir . '/foto2.png';

        $img1 = $imgService->registrarImagem($empresaId, (int) $produto->id, $rel1, $relThumb1, 'foto1.png', 'image/png', filesize($arq1), true);
        $img2 = $imgService->registrarImagem($empresaId, (int) $produto->id, $rel2, null, 'foto2.png', 'image/png', filesize($arq2), false);

        $this->assertNotNull($img1);
        $this->assertNotNull($img2);
        $this->assertTrue((bool) $img1->principal);
        $this->assertFalse((bool) $img2->principal);

        // Remover a principal promove a segunda e apaga arquivos físicos
        $this->assertTrue($imgService->remover((int) $img1->id, (int) $produto->id, $empresaId));
        $this->assertFileDoesNotExist($arq1);
        $this->assertFileDoesNotExist($thumb1);

        $principalAtual = (new ProdutoImagemModel())->buscarPrincipal((int) $produto->id, $empresaId);
        $this->assertNotNull($principalAtual);
        $this->assertSame((int) $img2->id, (int) $principalAtual->id);

        // Excluir produto permanentemente remove a imagem restante e o arquivo
        $this->assertTrue((new ProdutoService())->excluirPermanente((int) $produto->id, $empresaId, $imgService));
        $this->assertFileDoesNotExist($arq2);
    }

    public function testExportacaoEImportacaoCsv(): void
    {
        $empresaId = $this->criarEmpresa('Csv');
        $this->criarUnidadeComSiglaExata('UN');
        $servico = new ProdutoService();

        $csvFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'phpunit_prod_' . uniqid('', false) . '.csv';
        $this->tempArquivos[] = $csvFile;

        $linhas = implode("\n", [
            'codigo;codigo_barras;nome;categoria;subcategoria;marca;unidade_sigla;tipo;controla_estoque;preco_custo;preco_venda;preco_promocional;estoque_minimo;estoque_maximo;localizacao;descricao;status',
            'CSV-001;7891112223334;Camiseta Basica;Vestuario;Camisetas;MarcaCSV;UN;produto;1;20,0000;49,90;39,90;5;50;A1;Algodao;ativa',
            'CSV-002;;Servico Instalacao;;;;UN;servico;0;0;100,00;;0;;;Instalacao;ativa',
            'CSV-ERR;;Sem Unidade;;;MarcaCSV;XXYZ;produto;1;5;10;;0;;;;ativa',
        ]);
        file_put_contents($csvFile, $linhas);

        $res = $servico->importarCsv($empresaId, $csvFile);
        $this->assertSame(2, $res['criados']);
        $this->assertSame(0, $res['atualizados']);
        $this->assertCount(1, $res['erros']);

        // Reimportar atualiza CSV-001 com novo preço e grava histórico
        $linhasUpdate = implode("\n", [
            'codigo;nome;unidade_sigla;preco_venda;preco_custo',
            'CSV-001;Camiseta Basica Premium;UN;59,90;22,0000',
        ]);
        file_put_contents($csvFile, $linhasUpdate);
        $res2 = $servico->importarCsv($empresaId, $csvFile);
        $this->assertSame(0, $res2['criados']);
        $this->assertSame(1, $res2['atualizados']);

        $exportado = $servico->gerarCsv($empresaId);
        $this->assertStringContainsString('CSV-001', $exportado);
        $this->assertStringContainsString('Camiseta Basica Premium', $exportado);
        $this->assertStringContainsString('59,90', $exportado);

        $p1 = (new ProdutoModel())->buscarPorCodigo('CSV-001', $empresaId);
        $this->assertNotNull($p1);
        $this->assertCount(2, $servico->historicoPrecos((int) $p1->id, $empresaId));
    }
}
