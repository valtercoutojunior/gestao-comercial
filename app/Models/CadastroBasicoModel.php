<?php

namespace App\Models;

use App\Database\Conexao;
use App\Database\Model;
use App\Services\EmpresaContextoService;

abstract class CadastroBasicoModel extends Model
{
    protected string $chavePrimaria = 'id';

    protected bool $porEmpresa = false;

    protected ?array $fillable = [
        'nome',
        'descricao',
        'status',
    ];

    protected array $camposMaiusculos = [];

    public function casts(): array
    {
        return [
            'id'            => 'int',
            'empresa_id'    => 'int',
            'cadastrado_em' => 'datetime',
            'atualizado_em' => 'datetime',
            'deletado_em'   => 'datetime',
        ];
    }

    public function escopoPorEmpresa(): bool
    {
        return $this->porEmpresa;
    }

    public function resolverEmpresaId(?int $empresaId = null): int
    {
        if ($empresaId !== null && $empresaId > 0) {
            return $empresaId;
        }

        if ($this->porEmpresa && isset($this->empresa_id) && (int) $this->empresa_id > 0) {
            return (int) $this->empresa_id;
        }

        $sessaoEmpresa = (new EmpresaContextoService())->empresaAtual();
        if ($sessaoEmpresa !== null && $sessaoEmpresa > 0) {
            return $sessaoEmpresa;
        }

        $stmt = Conexao::getInstancia()->query(
            "SELECT id FROM empresas WHERE deletado_em IS NULL AND status = 'ativa' ORDER BY id ASC LIMIT 1"
        );

        return (int) ($stmt->fetchColumn() ?: 0);
    }

    protected function saving(): void
    {
        if ($this->porEmpresa && (int) ($this->getAttribute('empresa_id') ?? 0) <= 0) {
            $empresaId = $this->resolverEmpresaId();
            if ($empresaId > 0) {
                $this->setAttribute('empresa_id', $empresaId);
            }
        }

        foreach ($this->getFillable() as $campo) {
            if (in_array($campo, ['status', 'empresa_id', 'parent_id'], true)) {
                continue;
            }

            $valor = $this->getAttribute($campo);

            if (!is_string($valor)) {
                continue;
            }

            $valor = trim($valor);
            $valor = $valor === '' ? null : $valor;

            if ($valor !== null && in_array($campo, $this->camposMaiusculos, true)) {
                $valor = mb_strtoupper($valor, 'UTF-8');
            }

            $this->setAttribute($campo, $valor);
        }

        $status = (string) ($this->status ?? 'ativa');
        $this->status = in_array($status, ['ativa', 'inativa'], true) ? $status : 'ativa';
    }

    protected function aplicarEscopoEmpresa($query, ?int $empresaId = null)
    {
        if ($this->porEmpresa) {
            $alvo = $this->resolverEmpresaId($empresaId);
            if ($alvo > 0) {
                $query->where('empresa_id', $alvo);
            }
        }

        return $query;
    }

    public function buscarPorId(int $id, ?int $empresaId = null): ?static
    {
        return $this->aplicarEscopoEmpresa(
            $this->newQuery()->where('id', $id)->whereNull('deletado_em'),
            $empresaId
        )->first();
    }

    public function buscarComDeletados(int $id, ?int $empresaId = null): ?static
    {
        return $this->aplicarEscopoEmpresa(
            $this->newQuery()->where('id', $id),
            $empresaId
        )->first();
    }

    public function buscarOrdenados(?int $empresaId = null): array
    {
        return $this->aplicarEscopoEmpresa(
            $this->newQuery()->whereNull('deletado_em'),
            $empresaId
        )
            ->orderBy('nome', 'ASC')
            ->orderBy('id', 'ASC')
            ->get();
    }

    public function buscarDeletados(?int $empresaId = null): array
    {
        return $this->aplicarEscopoEmpresa(
            $this->newQuery()->whereNotNull('deletado_em'),
            $empresaId
        )
            ->orderBy('deletado_em', 'DESC')
            ->orderBy('id', 'DESC')
            ->get();
    }

    public function existeValorAtivo(string $campo, mixed $valor, ?int $ignorarId = null, ?int $empresaId = null): bool
    {
        $query = $this->aplicarEscopoEmpresa(
            $this->newQuery()->where($campo, $valor)->whereNull('deletado_em'),
            $empresaId
        );

        if ($ignorarId !== null) {
            $query->where('id', '!=', $ignorarId);
        }

        return $query->existe();
    }

    public function moverParaLixeira(int $id, ?int $empresaId = null): bool
    {
        $registro = $this->buscarPorId($id, $empresaId);

        if (!$registro) {
            return false;
        }

        $registro->deletado_em = date('Y-m-d H:i:s');

        return $registro->salvar();
    }

    public function restaurar(int $id, ?int $empresaId = null): bool
    {
        $registro = $this->buscarComDeletados($id, $empresaId);

        if (!$registro) {
            return false;
        }

        $registro->deletado_em = null;

        return $registro->salvar();
    }

    public function excluirPermanente(int $id, ?int $empresaId = null): bool
    {
        $registro = $this->buscarComDeletados($id, $empresaId);

        if (!$registro) {
            return false;
        }

        return (bool) $registro->deletar();
    }
}
