<?php

namespace App\Services;

use App\Bibliotecas\Upload;
use App\Core\Auditoria;
use App\Models\ProdutoImagemModel;

class ProdutoImagemService
{
    public const PLACEHOLDER = '/templates/assets/img/produto-sem-imagem.svg';
    public const TAMANHO_MAX_MB = 5;

    /** @var string[] */
    public const EXTENSOES_PERMITIDAS = ['jpg', 'jpeg', 'png', 'webp'];

    /** @var string[] */
    public const MIMES_PERMITIDOS = ['image/jpeg', 'image/png', 'image/webp'];

    private string $diretorioBase;
    private ProdutoImagemModel $model;

    public function __construct(?string $diretorioBase = null)
    {
        $this->diretorioBase = $diretorioBase
            ? rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $diretorioBase), DIRECTORY_SEPARATOR)
            : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads';
        $this->model = new ProdutoImagemModel();
    }

    public function subDiretorio(int $empresaId, int $produtoId): string
    {
        return 'produtos/empresa_' . max(1, $empresaId) . '/produto_' . max(1, $produtoId);
    }

    /**
     * Valida extensão, MIME real e tamanho antes de delegar ao Upload.
     *
     * @param array<string, mixed> $arquivo
     */
    public function validarArquivoImagem(array $arquivo): ?string
    {
        $erro = (int) ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($erro !== UPLOAD_ERR_OK) {
            return 'Falha no envio da imagem (código ' . $erro . ').';
        }

        $nome = (string) ($arquivo['name'] ?? '');
        $extensao = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        if (!in_array($extensao, self::EXTENSOES_PERMITIDAS, true)) {
            return 'Formato não permitido. Envie apenas imagens JPG, PNG ou WebP.';
        }

        $tamanho = (int) ($arquivo['size'] ?? 0);
        if ($tamanho <= 0) {
            return 'A imagem enviada está vazia.';
        }
        if ($tamanho > self::TAMANHO_MAX_MB * 1024 * 1024) {
            return 'A imagem excede o limite máximo de ' . self::TAMANHO_MAX_MB . ' MB.';
        }

        $tmp = (string) ($arquivo['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            return 'Arquivo temporário da imagem indisponível.';
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        if (!is_string($mime) || !in_array($mime, self::MIMES_PERMITIDOS, true)) {
            return 'O conteúdo do arquivo não corresponde a uma imagem JPG, PNG ou WebP válida.';
        }

        return null;
    }

    /**
     * Normaliza o array $_FILES de um input múltiplo (`imagens[]`).
     *
     * @param array<string, mixed>|null $files
     * @return array<int, array<string, mixed>>
     */
    public static function normalizarArquivosMultiplos(?array $files): array
    {
        if (empty($files) || !isset($files['name'])) {
            return [];
        }

        if (!is_array($files['name'])) {
            return ((int) ($files['error'] ?? UPLOAD_ERR_NO_FILE)) === UPLOAD_ERR_NO_FILE ? [] : [$files];
        }

        $normalizados = [];
        $total = count($files['name']);

        for ($i = 0; $i < $total; $i++) {
            $erro = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($erro === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $normalizados[] = [
                'name'     => $files['name'][$i] ?? '',
                'type'     => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error'    => $erro,
                'size'     => $files['size'][$i] ?? 0,
            ];
        }

        return $normalizados;
    }

    /**
     * Processa o upload de uma única imagem usando App\Bibliotecas\Upload.
     *
     * @param array<string, mixed> $arquivo
     * @return array{ok: bool, imagem?: ProdutoImagemModel, erro?: string}
     */
    public function enviar(int $empresaId, int $produtoId, array $arquivo, bool $principal = false, ?string $textoAlt = null): array
    {
        $erroValidacao = $this->validarArquivoImagem($arquivo);
        if ($erroValidacao !== null) {
            return ['ok' => false, 'erro' => $erroValidacao];
        }

        $subDir = $this->subDiretorio($empresaId, $produtoId);
        $upload = new Upload($this->diretorioBase);
        $upload
            ->arquivo($arquivo)
            ->subDiretorio($subDir)
            ->tamanhoMaximo(self::TAMANHO_MAX_MB)
            ->permitirExtensao('jpg', ['image/jpeg'])
            ->permitirExtensao('jpeg', ['image/jpeg'])
            ->permitirExtensao('png', ['image/png'])
            ->permitirExtensao('webp', ['image/webp'])
            ->qualidade(85);

        if (extension_loaded('gd')) {
            $upload->redimensionar(1600, 1600);
            $upload->thumbnail('thumb', 400, 400, true);

            if (function_exists('imagewebp')) {
                $upload->formato('webp');
            }
        }

        if (!$upload->enviar()) {
            return ['ok' => false, 'erro' => $upload->erro() ?? 'Erro ao processar a imagem.'];
        }

        $thumbs = $upload->thumbnailsGerados();
        $miniatura = isset($thumbs['thumb']['caminho_relativo'])
            ? '/uploads/' . ltrim($thumbs['thumb']['caminho_relativo'], '/')
            : null;

        $caminhoRelativo = '/uploads/' . ltrim((string) $upload->caminhoRelativo(), '/');

        $imagem = $this->registrarImagem(
            $empresaId,
            $produtoId,
            $caminhoRelativo,
            $miniatura,
            $upload->nomeOriginal(),
            $upload->mime(),
            $upload->tamanho(),
            $principal,
            $textoAlt
        );

        if (!$imagem) {
            $this->removerCaminho($caminhoRelativo);
            $this->removerCaminho($miniatura);
            return ['ok' => false, 'erro' => 'Erro ao registrar a imagem no banco de dados.'];
        }

        return ['ok' => true, 'imagem' => $imagem];
    }

    /**
     * @param array<int, array<string, mixed>> $arquivos
     * @return array{enviadas: int, erros: array<int, string>}
     */
    public function enviarMultiplas(int $empresaId, int $produtoId, array $arquivos, ?string $textoAlt = null): array
    {
        $enviadas = 0;
        $erros = [];
        $jaTemPrincipal = $this->model->buscarPrincipal($produtoId, $empresaId) !== null;

        foreach ($arquivos as $arquivo) {
            $marcarPrincipal = !$jaTemPrincipal && $enviadas === 0;
            $res = $this->enviar($empresaId, $produtoId, $arquivo, $marcarPrincipal, $textoAlt);

            if ($res['ok']) {
                $enviadas++;
                $jaTemPrincipal = true;
            } else {
                $nome = (string) ($arquivo['name'] ?? 'imagem');
                $erros[] = "{$nome}: {$res['erro']}";
            }
        }

        return ['enviadas' => $enviadas, 'erros' => $erros];
    }

    /**
     * Registra uma imagem já armazenada no disco (usado pelo upload e por testes).
     */
    public function registrarImagem(
        int $empresaId,
        int $produtoId,
        string $arquivoRelativo,
        ?string $miniaturaRelativa,
        ?string $nomeOriginal,
        ?string $mime,
        ?int $tamanho,
        bool $principal = false,
        ?string $textoAlt = null
    ): ?ProdutoImagemModel {
        $temPrincipal = $this->model->buscarPrincipal($produtoId, $empresaId) !== null;
        $seraPrincipal = $principal || !$temPrincipal;

        $registro = (new ProdutoImagemModel())->fill([
            'empresa_id'        => $empresaId,
            'produto_id'        => $produtoId,
            'arquivo'           => $arquivoRelativo,
            'miniatura'         => $miniaturaRelativa,
            'nome_original'     => $nomeOriginal ? mb_substr($nomeOriginal, 0, 255) : null,
            'mime'              => $mime,
            'tamanho'           => $tamanho,
            'ordem'             => $this->model->proximaOrdem($produtoId, $empresaId),
            'principal'         => $seraPrincipal ? 1 : 0,
            'texto_alternativo' => $textoAlt ? mb_substr(trim($textoAlt), 0, 200) : null,
        ]);

        if (!$registro->salvar()) {
            return null;
        }

        if ($principal && $temPrincipal) {
            $this->model->definirPrincipal((int) $registro->id, $produtoId, $empresaId);
            $registro->principal = true;
        }

        Auditoria::criar('produto_imagens', (int) $registro->id, [
            'produto_id' => $produtoId,
            'arquivo'    => $arquivoRelativo,
            'principal'  => $seraPrincipal,
        ]);

        return $registro;
    }

    public function definirPrincipal(int $imagemId, int $produtoId, int $empresaId): bool
    {
        if (!$this->model->definirPrincipal($imagemId, $produtoId, $empresaId)) {
            return false;
        }

        Auditoria::atualizar('produto_imagens', $imagemId, null, [
            'produto_id' => $produtoId,
            'principal'  => true,
        ]);

        return true;
    }

    public function remover(int $imagemId, int $produtoId, int $empresaId): bool
    {
        $imagem = $this->model->buscarPorId($imagemId, $empresaId);
        if (!$imagem || (int) $imagem->produto_id !== $produtoId) {
            return false;
        }

        $eraPrincipal = (bool) $imagem->principal;
        $antes = [
            'produto_id' => $produtoId,
            'arquivo'    => $imagem->arquivo,
            'miniatura'  => $imagem->miniatura,
        ];

        if (!$imagem->deletar()) {
            return false;
        }

        $this->removerArquivosFisicos($imagem);

        if ($eraPrincipal) {
            $restantes = $this->model->listarPorProduto($produtoId, $empresaId);
            if ($restantes !== []) {
                $this->model->definirPrincipal((int) $restantes[0]->id, $produtoId, $empresaId);
            }
        }

        Auditoria::excluir('produto_imagens', $imagemId, $antes);

        return true;
    }

    public function removerArquivosFisicos(ProdutoImagemModel $imagem): void
    {
        $this->removerCaminho($imagem->arquivo);
        $this->removerCaminho($imagem->miniatura);
    }

    public function limparDiretorioProduto(int $empresaId, int $produtoId): void
    {
        $dir = $this->diretorioBase . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $this->subDiretorio($empresaId, $produtoId));
        if (!is_dir($dir)) {
            return;
        }

        $arquivos = glob($dir . DIRECTORY_SEPARATOR . '*');
        if (is_array($arquivos) && $arquivos === []) {
            @rmdir($dir);
        }
    }

    private function removerCaminho(?string $caminhoRelativo): void
    {
        if (empty($caminhoRelativo)) {
            return;
        }

        $relativo = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $caminhoRelativo), DIRECTORY_SEPARATOR);
        if (str_starts_with($relativo, 'uploads' . DIRECTORY_SEPARATOR)) {
            $relativo = substr($relativo, strlen('uploads' . DIRECTORY_SEPARATOR));
        }

        $fisico = $this->diretorioBase . DIRECTORY_SEPARATOR . $relativo;
        $realBase = realpath($this->diretorioBase);
        $realAlvo = realpath($fisico);

        if ($realBase === false || $realAlvo === false || !is_file($realAlvo)) {
            return;
        }

        if (str_starts_with($realAlvo, $realBase . DIRECTORY_SEPARATOR)) {
            @unlink($realAlvo);
        }
    }
}
