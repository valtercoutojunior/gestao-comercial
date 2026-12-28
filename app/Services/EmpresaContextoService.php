<?php

namespace App\Services;

use App\Core\Sessao;
use App\Database\Conexao;
use App\Models\UsuarioModel;
use PDO;

class EmpresaContextoService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Conexao::getInstancia();
    }

    public function listarEmpresasAtivas(): array
    {
        $sql = "SELECT id, razao_social, nome_fantasia, status
                FROM empresas
                WHERE deletado_em IS NULL AND status = 'ativa'
                ORDER BY razao_social ASC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_OBJ) ?: [];
    }

    public function listarFiliaisAtivas(int $empresaId): array
    {
        $sql = "SELECT id, empresa_id, codigo, nome, matriz, status
                FROM filiais
                WHERE empresa_id = :empresa_id
                  AND deletado_em IS NULL
                  AND status = 'ativa'
                ORDER BY matriz DESC, nome ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['empresa_id' => $empresaId]);

        return $stmt->fetchAll(PDO::FETCH_OBJ) ?: [];
    }

    public function empresasDoUsuario(UsuarioModel $usuario): array
    {
        if ($usuario->isSuperAdmin()) {
            return $this->listarEmpresasAtivas();
        }

        $sql = "SELECT e.id, e.razao_social, e.nome_fantasia, e.status,
                       ue.acesso_todas_filiais
                FROM empresas e
                INNER JOIN usuario_empresas ue ON ue.empresa_id = e.id
                WHERE ue.usuario_id = :usuario_id
                  AND ue.status = 'ativo'
                  AND e.deletado_em IS NULL
                  AND e.status = 'ativa'
                ORDER BY e.razao_social ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usuario_id' => (int) $usuario->id]);

        return $stmt->fetchAll(PDO::FETCH_OBJ) ?: [];
    }

    public function filiaisDoUsuario(UsuarioModel $usuario, int $empresaId): array
    {
        if (!$this->podeAcessarEmpresa($usuario, $empresaId)) {
            return [];
        }

        if ($usuario->isSuperAdmin() || $this->acessoTodasFiliais($usuario, $empresaId)) {
            return $this->listarFiliaisAtivas($empresaId);
        }

        $sql = "SELECT f.id, f.empresa_id, f.codigo, f.nome, f.matriz, f.status
                FROM filiais f
                INNER JOIN usuario_filiais uf ON uf.filial_id = f.id AND uf.empresa_id = f.empresa_id
                INNER JOIN usuario_empresas ue ON ue.id = uf.usuario_empresa_id AND ue.empresa_id = f.empresa_id
                WHERE ue.usuario_id = :usuario_id
                  AND ue.empresa_id = :empresa_id
                  AND ue.status = 'ativo'
                  AND uf.status = 'ativo'
                  AND f.deletado_em IS NULL
                  AND f.status = 'ativa'
                ORDER BY f.matriz DESC, f.nome ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usuario_id' => (int) $usuario->id,
            'empresa_id' => $empresaId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_OBJ) ?: [];
    }

    public function podeAcessarEmpresa(UsuarioModel $usuario, int $empresaId): bool
    {
        if ($empresaId <= 0) {
            return false;
        }

        if ($usuario->isSuperAdmin()) {
            $stmt = $this->db->prepare(
                "SELECT 1 FROM empresas WHERE id = :id AND deletado_em IS NULL AND status = 'ativa'"
            );
            $stmt->execute(['id' => $empresaId]);

            return (bool) $stmt->fetchColumn();
        }

        $sql = "SELECT 1
                FROM usuario_empresas ue
                INNER JOIN empresas e ON e.id = ue.empresa_id
                WHERE ue.usuario_id = :usuario_id
                  AND ue.empresa_id = :empresa_id
                  AND ue.status = 'ativo'
                  AND e.deletado_em IS NULL
                  AND e.status = 'ativa'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usuario_id' => (int) $usuario->id,
            'empresa_id' => $empresaId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function acessoTodasFiliais(UsuarioModel $usuario, int $empresaId): bool
    {
        if ($usuario->isSuperAdmin()) {
            return $this->podeAcessarEmpresa($usuario, $empresaId);
        }

        $sql = "SELECT ue.acesso_todas_filiais
                FROM usuario_empresas ue
                WHERE ue.usuario_id = :usuario_id
                  AND ue.empresa_id = :empresa_id
                  AND ue.status = 'ativo'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usuario_id' => (int) $usuario->id,
            'empresa_id' => $empresaId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function podeAcessarFilial(UsuarioModel $usuario, int $empresaId, int $filialId): bool
    {
        if ($filialId <= 0 || !$this->podeAcessarEmpresa($usuario, $empresaId)) {
            return false;
        }

        if ($usuario->isSuperAdmin() || $this->acessoTodasFiliais($usuario, $empresaId)) {
            $stmt = $this->db->prepare(
                "SELECT 1 FROM filiais
                 WHERE id = :filial_id
                   AND empresa_id = :empresa_id
                   AND deletado_em IS NULL
                   AND status = 'ativa'"
            );
            $stmt->execute([
                'filial_id' => $filialId,
                'empresa_id' => $empresaId,
            ]);

            return (bool) $stmt->fetchColumn();
        }

        $sql = "SELECT 1
                FROM usuario_filiais uf
                INNER JOIN usuario_empresas ue ON ue.id = uf.usuario_empresa_id AND ue.empresa_id = uf.empresa_id
                INNER JOIN filiais f ON f.id = uf.filial_id AND f.empresa_id = uf.empresa_id
                WHERE ue.usuario_id = :usuario_id
                  AND ue.empresa_id = :empresa_id
                  AND ue.status = 'ativo'
                  AND uf.status = 'ativo'
                  AND uf.filial_id = :filial_id
                  AND f.deletado_em IS NULL
                  AND f.status = 'ativa'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usuario_id' => (int) $usuario->id,
            'empresa_id' => $empresaId,
            'filial_id' => $filialId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function definirContexto(UsuarioModel $usuario, int $empresaId, ?int $filialId = null): bool
    {
        if (!$this->podeAcessarEmpresa($usuario, $empresaId)) {
            return false;
        }

        if ($filialId !== null && !$this->podeAcessarFilial($usuario, $empresaId, $filialId)) {
            return false;
        }

        $sessao = new Sessao();
        $sessao->criar('empresaId', $empresaId);

        if ($filialId !== null) {
            $sessao->criar('filialId', $filialId);
        } else {
            $sessao->limpar('filialId');
        }

        return true;
    }

    public function empresaAtual(): ?int
    {
        $sessao = new Sessao();

        return $sessao->checar('empresaId') ? (int) $sessao->empresaId : null;
    }

    public function filialAtual(): ?int
    {
        $sessao = new Sessao();

        return $sessao->checar('filialId') ? (int) $sessao->filialId : null;
    }

    public function limparContexto(): void
    {
        $sessao = new Sessao();
        $sessao->limpar('empresaId');
        $sessao->limpar('filialId');
    }

    public function garantirContexto(UsuarioModel $usuario): void
    {
        $empresaAtual = $this->empresaAtual();

        if ($empresaAtual !== null && $this->podeAcessarEmpresa($usuario, $empresaAtual)) {
            $filialAtual = $this->filialAtual();

            if ($filialAtual !== null && !$this->podeAcessarFilial($usuario, $empresaAtual, $filialAtual)) {
                (new Sessao())->limpar('filialId');
            }

            return;
        }

        $empresas = $this->empresasDoUsuario($usuario);

        if ($empresas === []) {
            $this->limparContexto();
            return;
        }

        $empresaId = (int) $empresas[0]->id;
        $filiais = $this->filiaisDoUsuario($usuario, $empresaId);
        $filialId = $filiais !== [] ? (int) $filiais[0]->id : null;

        $this->definirContexto($usuario, $empresaId, $filialId);
    }
}
