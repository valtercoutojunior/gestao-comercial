<?php

namespace App\Models;

use App\Database\Model;
use App\Database\Conexao;
use DateTimeInterface;
use PDO;

/**
 * Model da tabela de auditoria.
 *
 * Padrão Laravel: relações, casts, scopes e métodos utilitários.
 */
class AuditoriaModel extends Model
{
    protected string $tabela = 'auditoria';
    protected string $chavePrimaria = 'id';

    protected ?array $fillable = [
        'usuario_id',
        'empresa_id',
        'filial_id',
        'ip',
        'evento',
        'tabela',
        'registro_id',
        'antes',
        'depois',
    ];

    public function casts(): array
    {
        return [
            'id'            => 'int',
            'usuario_id'    => 'int',
            'empresa_id'    => 'int',
            'filial_id'     => 'int',
            'registro_id'   => 'int',
            'antes'         => 'array',
            'depois'        => 'array',
            'cadastrado_em' => 'datetime',
        ];
    }

    /* =====================================================================
     |  SCOPES
     | ================================================================== */

    public function scopeDoUsuario($query, int $usuarioId)
    {
        return $query->where('usuario_id', $usuarioId);
    }

    public function scopeRecentes($query)
    {
        return $query->orderBy('cadastrado_em', 'DESC');
    }

    public function scopeDoEvento($query, string $evento)
    {
        return $query->where('evento', $evento);
    }

    public function scopeDaTabela($query, string $tabela)
    {
        return $query->where('tabela', $tabela);
    }

    /* =====================================================================
     |  ESCRITA
     | ================================================================== */

    /**
     * Registra um evento de auditoria (chamável como estático).
     */
    public static function registrar(
        ?int $usuarioId,
        string $evento,
        string $tabela,
        int $registroId,
        ?string $ip = null,
        ?array $antes = null,
        ?array $depois = null,
        ?int $empresaId = null,
        ?int $filialId = null
    ): bool {
        $auditoria = new static();

        $auditoria->fill([
            'usuario_id'  => $usuarioId,
            'empresa_id'  => $empresaId,
            'filial_id'   => $filialId,
            'ip'          => $ip,
            'evento'      => $evento,
            'tabela'      => $tabela,
            'registro_id' => $registroId,
            'antes'       => $antes,
            'depois'      => $depois,
        ]);

        return $auditoria->salvar();
    }

    /* =====================================================================
     |  CONSULTAS
     | ================================================================== */

    /**
     * Lista todos os usuários com estatísticas de auditoria.
     *
     * Consulta agregada — mantida em SQL cru encapsulado por ser um
     * relatório que foge do escopo do Query Builder.
     */
    public function buscarUsuariosComAuditoria(?int $empresaId = null): array
    {
        $sql = "
            SELECT
                u.id,
                u.nome,
                u.email,
                u.avatar,
                u.status,
                COUNT(a.id)              AS total_acoes,
                MAX(a.cadastrado_em)     AS ultima_acao
            FROM usuarios u
            LEFT JOIN auditoria a ON a.usuario_id = u.id
        ";

        $params = [];

        if ($empresaId !== null && $empresaId > 0) {
            $sql .= " INNER JOIN usuario_empresas ue ON ue.usuario_id = u.id AND ue.empresa_id = :empresa_id AND ue.status = 'ativo' ";
            $params['empresa_id'] = $empresaId;
        }

        $sql .= "
            GROUP BY u.id, u.nome, u.email, u.avatar, u.status
            ORDER BY ultima_acao DESC, u.nome ASC
        ";

        $stmt = Conexao::getInstancia()->prepare($sql);
        $stmt->execute($params);
        $dados = $stmt->fetchAll(PDO::FETCH_OBJ) ?: [];

        foreach ($dados as $usuario) {
            $usuario->total_acoes = (int) $usuario->total_acoes;
        }

        return $dados;
    }

    /**
     * Todas as ações de auditoria de um usuário (mais recentes primeiro).
     *
     * @return array<int, self>
     */
    public function buscarAcoesPorUsuario(int $usuarioId): array
    {
        return self::doUsuario($usuarioId)->recentes()->get();
    }

    /**
     * Agrupa as ações de um usuário por dia (timeline).
     *
     * @return array<string, array<int, self>>
     */
    public function timelinePorUsuario(int $usuarioId): array
    {
        $acoes  = $this->buscarAcoesPorUsuario($usuarioId);
        $linhas = [];

        foreach ($acoes as $acao) {
            $dia = $this->formatarDia($acao);

            $linhas[$dia][] = $acao;
        }

        return $linhas;
    }

    /**
     * Formata o dia de uma ação, aceitando tanto cast (DateTimeImmutable)
     * quanto valor cru (string).
     */
    private function formatarDia(self $acao): string
    {
        $cadastradoEm = $acao->cadastrado_em;

        if ($cadastradoEm instanceof DateTimeInterface) {
            return $cadastradoEm->format('Y-m-d');
        }

        // Fallback: valor cru do banco
        $bruto = $acao->getRawOriginal('cadastrado_em');

        return $bruto !== null
            ? date('Y-m-d', strtotime((string) $bruto))
            : date('Y-m-d');
    }

    /**
     * Registros de auditoria para exportação.
     *
     * @param array<int, int>|null $usuarioIds
     *
     * @return array<int, object>
     */
    public function buscarTodasParaExportar(?array $usuarioIds = null, ?int $empresaId = null): array
    {
        $sql = "
            SELECT a.id, u.nome AS usuario_nome, a.empresa_id, a.filial_id, a.ip, a.evento, a.tabela,
                   a.registro_id, a.antes, a.depois, a.cadastrado_em
            FROM auditoria a
            LEFT JOIN usuarios u ON u.id = a.usuario_id
        ";

        $condicoes = [];
        $params = [];

        if ($empresaId !== null && $empresaId > 0) {
            $condicoes[] = 'a.empresa_id = ?';
            $params[] = $empresaId;
        }

        if (!empty($usuarioIds)) {
            $usuarioIds = array_values(array_unique(array_map('intval', $usuarioIds)));
            $marcadores = implode(',', array_fill(0, count($usuarioIds), '?'));

            $condicoes[] = "a.usuario_id IN ({$marcadores})";
            $params = array_merge($params, $usuarioIds);
        }

        if ($condicoes !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $condicoes);
        }

        $sql .= " ORDER BY a.cadastrado_em DESC";

        $stmt = Conexao::getInstancia()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_OBJ) ?: [];
    }

    /* =====================================================================
     |  DESCRIÇÃO (apresentação)
     | ================================================================== */

    /**
     * Gera descrição legível para uma ação de auditoria.
     */
    public function descrever(object $acao): string
    {
        $tabelas = [
            'usuarios'                 => 'usuário',
            'usuario_permissoes'       => 'permissões individuais',
            'usuario_empresas'         => 'empresas e filiais do usuário',
            'empresas'                 => 'empresa',
            'filiais'                  => 'filial',
            'depositos'                => 'depósito',
            'produto_categorias'       => 'categoria de produto',
            'produto_marcas'           => 'marca de produto',
            'produtos'                 => 'produto',
            'produto_imagens'          => 'imagem de produto',
            'posts'                    => 'post',
            'categorias'               => 'categoria',
            'tags'                     => 'tag',
            'carousels'                => 'carousel',
            'niveis_acesso'            => 'nível de acesso',
            'permissoes'               => 'permissão',
            'niveis_acesso_permissoes' => 'permissões de nível',
        ];

        $tabela = $tabelas[$acao->tabela] ?? $acao->tabela;
        $rotulo = $this->extrairRotulo($acao);
        $sufixo = $this->sufixoDeRota($acao);

        return match ($acao->evento) {
            'create'        => "Criou {$tabela}" . ($rotulo ? " {$rotulo}" : ''),
            'update'        => "Atualizou {$tabela}" . ($rotulo ? " {$rotulo}" : ''),
            'delete'        => "Excluiu {$tabela}" . ($rotulo ? " {$rotulo}" : ''),
            'restore'       => "Restaurou {$tabela}" . ($rotulo ? " {$rotulo}" : ''),
            'login'         => 'Fez login no sistema',
            'logout'        => 'Saiu do sistema',
            'auth_error'    => 'Tentativa de login falhou',
            'access_denied' => "Acesso negado em {$tabela}" . $sufixo,
            'view'          => "Visualizou {$tabela}" . ($rotulo ? " {$rotulo}" : '') . $sufixo,
            'action'        => "Executou ação em {$tabela}" . ($rotulo ? " {$rotulo}" : '') . $sufixo,
            default         => ucfirst($acao->evento) . " em {$tabela}",
        };
    }

    private function sufixoDeRota(object $acao): string
    {
        if (empty($acao->depois)) {
            return '';
        }

        $dados = is_array($acao->depois)
            ? $acao->depois
            : json_decode((string) $acao->depois, true);

        if (!is_array($dados) || empty($dados['rota'])) {
            return '';
        }

        return ' (' . $dados['rota'] . ')';
    }

    private function extrairRotulo(object $acao): string
    {
        foreach (['depois', 'antes'] as $campo) {
            if (empty($acao->$campo)) {
                continue;
            }

            $dados = is_array($acao->$campo)
                ? $acao->$campo
                : json_decode((string) $acao->$campo, true);

            if (!is_array($dados)) {
                continue;
            }

            foreach (['nome', 'titulo', 'email'] as $chave) {
                if (!empty($dados[$chave])) {
                    return "«{$dados[$chave]}»";
                }
            }
        }

        return '';
    }
}
