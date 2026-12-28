<?php

namespace App\Models;

use App\Core\Helpers;
use App\Database\Conexao;
use App\Database\Model;
use App\Database\Relacao;
use App\Database\Traits\NormalizaTexto;

/**
 * Model da tabela de usuarios.
 *
 * Padrão Laravel: relações retornam Relacao, buscas são scopes,
 * normalização no saving(), cache por instância (não estático).
 */
class UsuarioModel extends Model
{
    use NormalizaTexto;

    protected string $tabela = 'usuarios';
    protected string $chavePrimaria = 'id';

    protected ?array $fillable = [
        'nome',
        'email',
        'telefone',
        'cpf',
        'celular',
        'biografia',
        'cep',
        'endereco',
        'numero',
        'bairro',
        'cidade',
        'uf',
        'complemento',
        'observacao',
        'senha',
        'data_nascimento',
        'genero',
        'status',
        'avatar',
        'token_validacao',
        'email_verificado_em',
        'precisa_trocar_senha',
        'token_recuperacao',
        'token_recuperacao_expira_em',
        'ultimo_login',
        'deletado_em',
    ];

    /** @var array<int, NivelAcessoModel>|null */
    private ?array $niveisMemoizados = null;

    /** @var array<string, object>|null */
    private ?array $permissoesMemoizadas = null;

    /** @var array<int, object>|null */
    private ?array $permissoesIndividuaisMemoizadas = null;

    public function casts(): array
    {
        return [
            'id'                          => 'int',
            'data_nascimento'             => 'date',
            'email_verificado_em'         => 'datetime',
            'precisa_trocar_senha'        => 'bool',
            'token_recuperacao_expira_em' => 'datetime',
            'ultimo_login'                => 'datetime',
            'cadastrado_em'               => 'datetime',
            'atualizado_em'               => 'datetime',
            'deletado_em'                 => 'datetime',
        ];
    }

    /* =====================================================================
     |  RELAÇÕES  [padrão Laravel: retornam Relacao]
     | ================================================================== */

    public function niveis(): Relacao
    {
        return $this->belongsToMany(
            NivelAcessoModel::class,
            'usuario_niveis',
            'usuario_id',
            'nivel_id'
        );
    }

    public function posts(): Relacao
    {
        return $this->hasMany(PostModel::class, 'usuario_id');
    }

    /* =====================================================================
     |  CICLO DE VIDA
     | ================================================================== */

    protected function saving(): void
    {
        $this->trimTexto('nome', 'email', 'telefone', 'cpf', 'celular', 'cep', 'uf');
        $this->vazioVirouNull('telefone', 'cpf', 'celular', 'biografia', 'complemento', 'observacao');

        if (!empty($this->email)) {
            $this->email = mb_strtolower((string) $this->email);
        }
    }

    /* =====================================================================
     |  SCOPES
     | ================================================================== */

    public function scopeAtivos($query)
    {
        return $query->whereNull('deletado_em');
    }

    public function scopeDeletados($query)
    {
        return $query->whereNotNull('deletado_em');
    }

    public function scopePorEmail($query, string $email)
    {
        return $query->where('email', $email);
    }

    public function scopeOrdenados($query)
    {
        return $query->orderBy('nome', 'ASC');
    }

    public function scopeBusca($query, string $termo)
    {
        $termo = '%' . $termo . '%';

        return $query->whereRaw('(nome LIKE ? OR email LIKE ?)', [$termo, $termo]);
    }

    /* =====================================================================
     |  BUSCAS (substituindo as versões antigas por scopes)
     | ================================================================== */

    public static function buscarPorEmail(string $email): ?self
    {
        return static::porEmail($email)->ativos()->first();
    }

    public function buscarPorTokenValidacao(string $token): ?self
    {
        return $this->newQuery()
            ->where('token_validacao', $token)
            ->ativos()
            ->first();
    }

    public function checarEmailExiste(string $email, ?int $excludeId = null): bool
    {
        $query = $this->newQuery()->where('email', $email)->whereNull('deletado_em');

        if (!is_null($excludeId)) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->existe();
    }

    public function checarCpfExiste(string $cpf, ?int $excludeId = null): bool
    {
        $query = $this->newQuery()->where('cpf', $cpf)->whereNull('deletado_em');

        if (!is_null($excludeId)) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->existe();
    }

    public function buscarParaDatatable(
        string $busca,
        string $colunaOrdenar,
        string $direcao,
        int $inicio,
        int $limite,
        ?int $empresaId = null
    ): array {
        $colunasPermitidas = ['nome', 'email', 'status', 'ultimo_login'];

        if (!in_array($colunaOrdenar, $colunasPermitidas, true)) {
            $colunaOrdenar = 'nome';
        }

        $direcao = strtoupper($direcao) === 'DESC' ? 'DESC' : 'ASC';

        $aplicarFiltroEmpresa = static function ($query) use ($empresaId) {
            if ($empresaId !== null && $empresaId > 0) {
                $query->whereRaw(
                    "EXISTS (SELECT 1 FROM usuario_empresas ue WHERE ue.usuario_id = usuarios.id AND ue.empresa_id = :filtro_empresa_id AND ue.status = 'ativo')",
                    ['filtro_empresa_id' => $empresaId]
                );
            }

            return $query;
        };

        $total = $aplicarFiltroEmpresa(static::ativos())->count();

        $base = $aplicarFiltroEmpresa(static::ativos());

        if ($busca !== '') {
            $termo = '%' . $busca . '%';
            $base->whereRaw(
                '(nome LIKE :busca_nome OR email LIKE :busca_email)',
                ['busca_nome' => $termo, 'busca_email' => $termo]
            );
        }

        $filtrados = (clone $base)->count();

        $dados = $base
            ->orderBy($colunaOrdenar, $direcao)
            ->limit($limite)
            ->offset($inicio)
            ->get();

        return [
            'total'     => $total,
            'filtrados' => $filtrados,
            'dados'     => $dados,
        ];
    }

    /**
     * Usuários ativos, do nome para o Z. Usado para popular filtros.
     *
     * @return array<int, UsuarioModel>
     */
    public function buscarAtivos(?int $empresaId = null): array
    {
        $query = $this->newQuery()
            ->where('status', 'ativo')
            ->whereNull('deletado_em');

        if ($empresaId !== null && $empresaId > 0) {
            $query->whereRaw(
                "EXISTS (SELECT 1 FROM usuario_empresas ue WHERE ue.usuario_id = usuarios.id AND ue.empresa_id = :filtro_empresa_id AND ue.status = 'ativo')",
                ['filtro_empresa_id' => $empresaId]
            );
        }

        return $query
            ->orderBy('nome', 'ASC')
            ->get();
    }

    /**
     * Verifica se o usuário possui vínculo ativo com a empresa informada.
     */
    public function pertenceAEmpresa(int $empresaId): bool
    {
        if ($empresaId <= 0) {
            return false;
        }

        $stmt = Conexao::getInstancia()->prepare(
            "SELECT 1 FROM usuario_empresas
             WHERE usuario_id = :usuario_id
               AND empresa_id = :empresa_id
               AND status = 'ativo'"
        );
        $stmt->execute([
            'usuario_id' => (int) $this->id,
            'empresa_id' => $empresaId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Retorna os usuários que estão na lixeira (soft-deletados),
     * do mais recente para o mais antigo.
     *
     * @return array<int, UsuarioModel>
     */
    public function buscarDeletados(): array
    {
        return $this->newQuery()
            ->whereNotNull('deletado_em')
            ->orderBy('deletado_em', 'DESC')
            ->get();
    }

    /* =====================================================================
     |  NÍVEIS E PERMISSÕES (memoização por instância)
     | ================================================================== */

    /**
     * Níveis do usuário (com memoização por instância — não estática).
     *
     * @return array<int, NivelAcessoModel>
     */
    public function niveisCarregados(): array
    {
        if (is_null($this->niveisMemoizados)) {
            $this->niveisMemoizados = $this->niveis()->all();
        }

        return $this->niveisMemoizados;
    }

    public function temNivel(int|string $slugOuId): bool
    {
        foreach ($this->niveisCarregados() as $nivel) {
            if (is_int($slugOuId) && (int) $nivel->id === $slugOuId) {
                return true;
            }

            if (is_string($slugOuId)) {
                if (($nivel->slug ?? null) === $slugOuId) {
                    return true;
                }

                if (($nivel->nome ?? null) === $slugOuId) {
                    return true;
                }
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        foreach ($this->niveisCarregados() as $nivel) {
            if (($nivel->slug ?? null) === 'super_administrador') {
                return true;
            }

            if (mb_strtolower((string) ($nivel->nome ?? '')) === 'super_administrador') {
                return true;
            }
        }

        return false;
    }

    /**
     * Permissões agregadas do usuário (via níveis), sem SQL cru.
     *
     * @return array<string, PermissaoModel|object>
     */
    public function permissoesAgregadas(): array
    {
        if (!is_null($this->permissoesMemoizadas)) {
            return $this->permissoesMemoizadas;
        }

        $permissoes = [];

        foreach ($this->niveisCarregados() as $nivel) {
            foreach ($nivel->permissoes()->all() as $permissao) {
                $permissoes[(string) $permissao->slug] = $permissao;
            }
        }

        foreach ($this->permissoesIndividuais() as $individual) {
            $slug = (string) ($individual->slug ?? '');

            if ($slug === '') {
                continue;
            }

            if (($individual->tipo ?? '') === 'negar') {
                unset($permissoes[$slug]);
                continue;
            }

            $permissoes[$slug] = $individual;
        }

        return $this->permissoesMemoizadas = $permissoes;
    }

    public function temPermissao(string $permissaoSlug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return isset($this->permissoesAgregadas()[$permissaoSlug]);
    }

    /**
     * @return int[]
     */
    public function niveisIds(): array
    {
        return array_map(fn($n) => (int) $n->id, $this->niveisCarregados());
    }

    /**
     * Sincroniza os níveis do usuário com os IDs fornecidos.
     * Remove níveis não incluídos e adiciona novos.
     *
     * @param int[] $nivelIds
     * @return bool
     */
    public function sincronizarNiveis(array $nivelIds): bool
    {
        $nivelIds = array_values(array_unique(array_filter(
            array_map('intval', $nivelIds),
            fn($id) => $id > 0
        )));

        $resultado = $this->niveis()->sincronizar($nivelIds);

        if ($resultado) {
            $this->niveisMemoizados   = null;
            $this->permissoesMemoizadas = null;
        }

        return $resultado;
    }

    /**
     * Permissões individuais do usuário (concedidas ou negadas).
     *
     * @return array<int, object>
     */
    public function permissoesIndividuais(): array
    {
        if (!is_null($this->permissoesIndividuaisMemoizadas)) {
            return $this->permissoesIndividuaisMemoizadas;
        }

        $sql = "SELECT p.id, p.nome, p.slug, p.modulo, p.descricao, up.tipo
                FROM usuario_permissoes up
                INNER JOIN permissoes p ON p.id = up.permissao_id
                WHERE up.usuario_id = :usuario_id
                ORDER BY p.modulo ASC, p.nome ASC";

        $stmt = Conexao::getInstancia()->prepare($sql);
        $stmt->execute(['usuario_id' => (int) $this->id]);

        return $this->permissoesIndividuaisMemoizadas = $stmt->fetchAll(\PDO::FETCH_OBJ) ?: [];
    }

    /**
     * @return array<int, string>
     */
    public function permissoesIndividuaisMap(): array
    {
        $mapa = [];

        foreach ($this->permissoesIndividuais() as $permissao) {
            $mapa[(int) $permissao->id] = (string) $permissao->tipo;
        }

        return $mapa;
    }

    /**
     * Sincroniza as permissões individuais do usuário.
     *
     * @param array<int|string, string> $mapa [permissao_id => conceder|negar]
     */
    public function sincronizarPermissoesIndividuais(array $mapa): bool
    {
        $db = Conexao::getInstancia();
        $ids = array_values(array_unique(array_filter(
            array_map('intval', array_keys($mapa)),
            fn($id) => $id > 0
        )));

        if ($ids !== []) {
            $marcadores = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $db->prepare("SELECT COUNT(*) FROM permissoes WHERE id IN ({$marcadores})");
            $stmt->execute($ids);

            if ((int) $stmt->fetchColumn() !== count($ids)) {
                return false;
            }
        }

        $db->beginTransaction();

        try {
            $db->prepare('DELETE FROM usuario_permissoes WHERE usuario_id = ?')
                ->execute([(int) $this->id]);

            $inserir = $db->prepare(
                'INSERT INTO usuario_permissoes (usuario_id, permissao_id, tipo) VALUES (?, ?, ?)'
            );

            foreach ($mapa as $permissaoId => $tipo) {
                $permissaoId = (int) $permissaoId;

                if ($permissaoId <= 0 || !in_array($tipo, ['conceder', 'negar'], true)) {
                    continue;
                }

                $inserir->execute([(int) $this->id, $permissaoId, $tipo]);
            }

            $db->commit();
            $this->permissoesIndividuaisMemoizadas = null;
            $this->permissoesMemoizadas = null;

            return true;
        } catch (\Throwable $e) {
            $db->rollBack();

            return false;
        }
    }

    /**
     * Empresas vinculadas ao usuário.
     *
     * @return array<int, object>
     */
    public function empresasVinculadas(): array
    {
        $sql = "SELECT ue.id AS vinculo_id, ue.empresa_id, ue.acesso_todas_filiais, ue.status,
                       e.razao_social, e.nome_fantasia
                FROM usuario_empresas ue
                INNER JOIN empresas e ON e.id = ue.empresa_id
                WHERE ue.usuario_id = :usuario_id
                  AND e.deletado_em IS NULL
                ORDER BY e.razao_social ASC";

        $stmt = Conexao::getInstancia()->prepare($sql);
        $stmt->execute(['usuario_id' => (int) $this->id]);

        return $stmt->fetchAll(\PDO::FETCH_OBJ) ?: [];
    }

    /**
     * IDs das filiais vinculadas ao usuário em uma empresa.
     *
     * @return int[]
     */
    public function filiaisVinculadas(int $empresaId): array
    {
        $sql = "SELECT uf.filial_id
                FROM usuario_filiais uf
                INNER JOIN usuario_empresas ue ON ue.id = uf.usuario_empresa_id
                WHERE ue.usuario_id = :usuario_id
                  AND ue.empresa_id = :empresa_id
                  AND ue.status = 'ativo'
                  AND uf.status = 'ativo'";

        $stmt = Conexao::getInstancia()->prepare($sql);
        $stmt->execute([
            'usuario_id' => (int) $this->id,
            'empresa_id' => $empresaId,
        ]);

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: []);
    }

    /**
     * Sincroniza empresas e filiais do usuário.
     *
     * @param array<int|string, array{acessar?: mixed, todas_filiais?: mixed, filiais?: array<int, mixed>}> $empresas
     */
    public function sincronizarEmpresas(array $empresas): bool
    {
        $db = Conexao::getInstancia();
        $selecionadas = [];

        foreach ($empresas as $empresaId => $config) {
            $empresaId = (int) $empresaId;

            if ($empresaId > 0 && is_array($config) && !empty($config['acessar'])) {
                $selecionadas[] = $empresaId;
            }
        }

        $selecionadas = array_values(array_unique($selecionadas));

        if ($selecionadas !== []) {
            $marcadores = implode(',', array_fill(0, count($selecionadas), '?'));
            $stmt = $db->prepare(
                "SELECT COUNT(*) FROM empresas
                 WHERE id IN ({$marcadores}) AND deletado_em IS NULL AND status = 'ativa'"
            );
            $stmt->execute($selecionadas);

            if ((int) $stmt->fetchColumn() !== count($selecionadas)) {
                return false;
            }
        }

        $db->beginTransaction();

        try {
            if ($selecionadas === []) {
                $db->prepare('DELETE FROM usuario_empresas WHERE usuario_id = ?')
                    ->execute([(int) $this->id]);
            } else {
                $marcadores = implode(',', array_fill(0, count($selecionadas), '?'));
                $stmt = $db->prepare(
                    "DELETE FROM usuario_empresas
                     WHERE usuario_id = ? AND empresa_id NOT IN ({$marcadores})"
                );
                $stmt->execute(array_merge([(int) $this->id], $selecionadas));
            }

            $upsert = $db->prepare(
                "INSERT INTO usuario_empresas (usuario_id, empresa_id, acesso_todas_filiais, status)
                 VALUES (?, ?, ?, 'ativo')
                 ON DUPLICATE KEY UPDATE
                    acesso_todas_filiais = VALUES(acesso_todas_filiais),
                    status = 'ativo'"
            );
            $buscarVinculo = $db->prepare(
                'SELECT id FROM usuario_empresas WHERE usuario_id = ? AND empresa_id = ?'
            );
            $limparFiliais = $db->prepare('DELETE FROM usuario_filiais WHERE usuario_empresa_id = ?');
            $inserirFilial = $db->prepare(
                "INSERT IGNORE INTO usuario_filiais (usuario_empresa_id, empresa_id, filial_id, status)
                 VALUES (?, ?, ?, 'ativo')"
            );
            $validarFilial = $db->prepare(
                "SELECT 1 FROM filiais
                 WHERE id = ? AND empresa_id = ? AND deletado_em IS NULL AND status = 'ativa'"
            );

            foreach ($empresas as $empresaId => $config) {
                $empresaId = (int) $empresaId;

                if ($empresaId <= 0 || !is_array($config) || empty($config['acessar'])) {
                    continue;
                }

                $todasFiliais = !empty($config['todas_filiais']) ? 1 : 0;
                $upsert->execute([(int) $this->id, $empresaId, $todasFiliais]);

                $buscarVinculo->execute([(int) $this->id, $empresaId]);
                $vinculoId = (int) $buscarVinculo->fetchColumn();

                if ($vinculoId <= 0) {
                    continue;
                }

                $limparFiliais->execute([$vinculoId]);

                if ($todasFiliais === 1) {
                    continue;
                }

                $filiais = array_values(array_unique(array_filter(
                    array_map('intval', (array) ($config['filiais'] ?? [])),
                    fn($id) => $id > 0
                )));

                foreach ($filiais as $filialId) {
                    $validarFilial->execute([$filialId, $empresaId]);

                    if ($validarFilial->fetchColumn()) {
                        $inserirFilial->execute([$vinculoId, $empresaId, $filialId]);
                    }
                }
            }

            $db->commit();

            return true;
        } catch (\Throwable $e) {
            $db->rollBack();

            return false;
        }
    }

    public function estaAtivo(): bool
    {
        return ($this->status ?? null) === 'ativo' && empty($this->deletado_em);
    }

    public function alternarStatus(int $id): ?string
    {
        $usuario = static::find($id);

        if (!$usuario) {
            return null;
        }

        $novoStatus = ($usuario->status ?? '') === 'ativo' ? 'inativo' : 'ativo';
        $usuario->status = $novoStatus;

        return $usuario->salvar() ? $novoStatus : null;
    }

    /* =====================================================================
     |  AÇÕES
     | ================================================================== */

    public function moverParaLixeira(int $id): bool
    {
        $usuario = static::find($id);

        if (!$usuario) {
            return false;
        }

        $usuario->deletado_em = date('Y-m-d H:i:s');

        return $usuario->salvar();
    }

    public function restaurar(int $id): bool
    {
        $usuario = $this->newQuery()->find($id);

        if (!$usuario) {
            return false;
        }

        $usuario->deletado_em = null;

        return $usuario->salvar();
    }

    public function excluirPermanente(int $id): bool
    {
        $usuario = $this->newQuery()->find($id);

        if (!$usuario) {
            return false;
        }

        return (bool) $usuario->deletar();
    }

    /**
     * Atualiza o caminho do avatar do usuário.
     *
     * @param int $id
     * @param string|null $caminhoAvatar
     * @return bool
     */
    public function atualizarAvatar(int $id, ?string $caminhoAvatar): bool
    {
        $usuario = static::find($id);

        if (!$usuario) {
            return false;
        }

        $usuario->avatar = $caminhoAvatar;

        return $usuario->salvar();
    }


    /**
     * Atualiza a senha do usuário e marca que não precisa mais trocar.
     *
     * @param int $id
     * @param string $senhaPlana
     * @return bool
     */
    public function atualizarSenha(int $id, string $senhaPlana): bool
    {
        $usuario = static::find($id);

        if (!$usuario) {
            return false;
        }

        $usuario->senha                = Helpers::gerarSenha($senhaPlana);
        $usuario->precisa_trocar_senha = 0;

        return $usuario->salvar();
    }


    /**
     * Marca que o usuário precisa trocar a senha no próximo login.
     *
     * @param int $id
     * @return bool
     */
    public function marcarPrecisaTrocarSenha(int $id): bool
    {
        $usuario = static::find($id);

        if (!$usuario) {
            return false;
        }

        $usuario->precisa_trocar_senha = 1;

        return $usuario->salvar();
    }

    /**
     * Registra um novo usuário com status inativo e token de validação.
     * Retorna o próprio objeto (não sobrescreve $this).
     */
    public static function registrarValidacao(array $dados, string $token): ?self
    {
        $usuario = new self();

        $usuario->fill([
            'nome'            => $dados['nome'],
            'email'           => $dados['email'],
            'senha'           => Helpers::gerarSenha($dados['senha']),
            'status'          => 'inativo',
            'token_validacao' => $token,
        ]);

        return $usuario->salvar() ? $usuario : null;
    }

    /**
     * Confirma o e-mail do usuário com base no token de validação.
     * Retorna true se a confirmação foi bem-sucedida, false caso contrário.
     */
    public function confirmarEmail(string $token): bool
    {
        $usuario = $this->buscarPorTokenValidacao($token);

        if (!$usuario) {
            return false;
        }

        $usuario->email_verificado_em = date('Y-m-d H:i:s');
        $usuario->status              = 'ativo';
        $usuario->token_validacao     = null;

        return $usuario->salvar();
    }
}
