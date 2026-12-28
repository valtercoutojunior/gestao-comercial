<?php

namespace App\Controllers\Admin;

use App\Core\Auditoria;
use App\Core\Helpers;
use App\Core\Request;
use App\Services\EmpresaContextoService;

class ContextoController extends AdminController
{
    public function trocar(Request $request): void
    {
        $empresaId = (int) $request->input('empresa_id', 0);
        $filialRaw = $request->input('filial_id', '');
        $filialId = ($filialRaw !== '' && (int) $filialRaw > 0) ? (int) $filialRaw : null;

        $servico = new EmpresaContextoService();
        $antesEmpresa = $servico->empresaAtual();
        $antesFilial = $servico->filialAtual();

        if ($empresaId !== $antesEmpresa && $filialId !== null && !$servico->podeAcessarFilial($this->usuario, $empresaId, $filialId)) {
            $filiais = $servico->filiaisDoUsuario($this->usuario, $empresaId);
            $filialId = $filiais !== [] ? (int) $filiais[0]->id : null;
        }

        if (!$servico->definirContexto($this->usuario, $empresaId, $filialId)) {
            $this->registrarAcessoNegado('trocar_contexto', [
                'empresa_id' => $empresaId,
                'filial_id'  => $filialId,
            ]);
            $this->mensagem->erro('Você não tem acesso à empresa ou filial selecionada.')->flash();
            Helpers::redirecionar($this->destinoRetorno());
            return;
        }

        Auditoria::registrar(
            'update',
            'usuario_empresas',
            (int) $this->usuario->id,
            ['empresa_id' => $antesEmpresa, 'filial_id' => $antesFilial],
            ['empresa_id' => $empresaId, 'filial_id' => $filialId]
        );

        $this->mensagem->sucesso('Contexto de empresa/filial atualizado.')->flash();
        Helpers::redirecionar($this->destinoRetorno());
    }

    private function destinoRetorno(): string
    {
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');

        if ($referer !== '') {
            $partes = parse_url($referer);
            $caminho = $partes['path'] ?? '';

            if ($caminho !== '' && str_starts_with($caminho, BASE_URL_ADMIN . '/')) {
                return $caminho;
            }
        }

        return '/admin/dashboard';
    }
}
