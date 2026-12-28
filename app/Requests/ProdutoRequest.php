<?php

namespace App\Requests;

use App\Models\ProdutoCategoriaModel;
use App\Models\ProdutoMarcaModel;
use App\Models\ProdutoModel;
use App\Models\UnidadeModel;
use App\Services\EmpresaContextoService;

class ProdutoRequest extends BaseRequest
{
    public function autorizar(): bool
    {
        return true;
    }

    protected function redirecionarPara(): ?string
    {
        return $this->route('id') !== null
            ? '/admin/produtos/editar/' . $this->route('id')
            : '/admin/produtos/cadastrar';
    }

    public function prepararParaValidacao(): void
    {
        $codigo = $this->request->input('codigo');
        if (is_string($codigo)) {
            $this->request->replace('codigo', mb_strtoupper(trim($codigo), 'UTF-8'));
        }

        $barras = $this->request->input('codigo_barras');
        if (is_string($barras)) {
            $limpo = trim($barras);
            $this->request->replace('codigo_barras', $limpo === '' ? null : $limpo);
        }

        foreach (['produto_categoria_id', 'produto_marca_id'] as $fk) {
            $val = $this->request->input($fk);
            if ($val === '' || $val === '0' || $val === 0) {
                $this->request->replace($fk, null);
            }
        }

        foreach (['preco_custo', 'preco_venda', 'preco_promocional', 'estoque_minimo', 'estoque_maximo'] as $num) {
            $val = $this->request->input($num);
            if ($val === null || (is_string($val) && trim($val) === '')) {
                $this->request->replace($num, in_array($num, ['preco_promocional', 'estoque_maximo'], true) ? null : '0');
                continue;
            }
            $this->request->replace($num, self::normalizarDecimal($val));
        }

        foreach (['promocao_inicio', 'promocao_fim'] as $dt) {
            $val = $this->request->input($dt);
            if (is_string($val)) {
                $limpo = trim($val);
                if ($limpo === '') {
                    $this->request->replace($dt, null);
                } else {
                    $normalizado = str_replace('T', ' ', $limpo);
                    if (strlen($normalizado) === 16) {
                        $normalizado .= ':00';
                    }
                    $this->request->replace($dt, $normalizado);
                }
            }
        }

        $controla = $this->request->input('controla_estoque');
        $this->request->replace('controla_estoque', !empty($controla) ? '1' : '0');
    }

    public function regras(): array
    {
        return [
            'codigo'               => 'required|string|max:60',
            'codigo_barras'        => 'nullable|string|max:60',
            'nome'                 => 'required|string|max:200',
            'produto_categoria_id' => 'nullable|integer',
            'produto_marca_id'     => 'nullable|integer',
            'unidade_id'           => 'required|integer',
            'tipo'                 => 'required|in:produto,servico',
            'controla_estoque'     => 'nullable|in:0,1',
            'preco_custo'          => 'required|numeric|min:0',
            'preco_venda'          => 'required|numeric|min:0',
            'preco_promocional'    => 'nullable|numeric|min:0',
            'promocao_inicio'      => 'nullable|string|max:19',
            'promocao_fim'         => 'nullable|string|max:19',
            'estoque_minimo'       => 'nullable|numeric|min:0',
            'estoque_maximo'       => 'nullable|numeric|min:0',
            'localizacao'          => 'nullable|string|max:150',
            'descricao'            => 'nullable|string|max:5000',
            'observacoes'          => 'nullable|string|max:3000',
            'motivo_preco'         => 'nullable|string|max:255',
            'status'               => 'required|in:ativa,inativa',
        ];
    }

    public function mensagens(): array
    {
        return [
            'codigo.required'            => 'Informe o código interno (SKU) do produto',
            'codigo.max'                 => 'O código interno deve ter no máximo 60 caracteres',
            'codigo_barras.max'          => 'O código de barras deve ter no máximo 60 caracteres',
            'nome.required'              => 'Informe o nome do produto',
            'nome.max'                   => 'O nome do produto deve ter no máximo 200 caracteres',
            'unidade_id.required'        => 'Selecione a unidade de medida',
            'unidade_id.integer'         => 'Unidade de medida inválida',
            'tipo.required'              => 'Selecione o tipo (produto ou serviço)',
            'tipo.in'                    => 'Tipo inválido',
            'preco_custo.required'       => 'Informe o preço de custo',
            'preco_custo.numeric'        => 'Preço de custo inválido',
            'preco_custo.min'            => 'Preço de custo não pode ser negativo',
            'preco_venda.required'       => 'Informe o preço de venda',
            'preco_venda.numeric'        => 'Preço de venda inválido',
            'preco_venda.min'            => 'Preço de venda não pode ser negativo',
            'preco_promocional.numeric'  => 'Preço promocional inválido',
            'preco_promocional.min'      => 'Preço promocional não pode ser negativo',
            'estoque_minimo.numeric'     => 'Estoque mínimo inválido',
            'estoque_minimo.min'         => 'Estoque mínimo não pode ser negativo',
            'estoque_maximo.numeric'     => 'Estoque máximo inválido',
            'estoque_maximo.min'         => 'Estoque máximo não pode ser negativo',
            'status.required'            => 'Selecione o status do produto',
            'status.in'                  => 'O status deve ser ativa ou inativa',
        ];
    }

    public function validar(?int $empresaId = null): bool
    {
        if (!parent::validar()) {
            return false;
        }

        $empresaId = $empresaId ?? (new EmpresaContextoService())->empresaAtual() ?? 0;
        if ($empresaId <= 0) {
            $empresaId = (new ProdutoCategoriaModel())->resolverEmpresaId();
        }

        $ignorarId = is_numeric($this->route('id')) && (int) $this->route('id') > 0
            ? (int) $this->route('id')
            : null;

        $modelo = new ProdutoModel();

        if ($modelo->existeCodigo((string) $this->validated['codigo'], $empresaId, $ignorarId)) {
            return $this->falhar('codigo', 'Já existe um produto cadastrado com este código interno nesta empresa.');
        }

        $barras = trim((string) ($this->validated['codigo_barras'] ?? ''));
        if ($barras !== '' && $modelo->existeCodigoBarras($barras, $empresaId, $ignorarId)) {
            return $this->falhar('codigo_barras', 'Já existe um produto cadastrado com este código de barras nesta empresa.');
        }

        $unidadeId = (int) $this->validated['unidade_id'];
        if (!(new UnidadeModel())->buscarPorId($unidadeId)) {
            return $this->falhar('unidade_id', 'A unidade de medida selecionada não foi encontrada.');
        }

        if (!empty($this->validated['produto_categoria_id'])) {
            $catId = (int) $this->validated['produto_categoria_id'];
            if (!(new ProdutoCategoriaModel())->buscarPorId($catId, $empresaId)) {
                return $this->falhar('produto_categoria_id', 'A categoria selecionada não pertence à empresa atual.');
            }
        }

        if (!empty($this->validated['produto_marca_id'])) {
            $marcaId = (int) $this->validated['produto_marca_id'];
            if (!(new ProdutoMarcaModel())->buscarPorId($marcaId, $empresaId)) {
                return $this->falhar('produto_marca_id', 'A marca selecionada não pertence à empresa atual.');
            }
        }

        $venda = (float) $this->validated['preco_venda'];
        $promo = $this->validated['preco_promocional'] !== null && $this->validated['preco_promocional'] !== ''
            ? (float) $this->validated['preco_promocional']
            : null;

        if ($promo !== null && $promo > 0 && $venda > 0 && $promo >= $venda) {
            return $this->falhar('preco_promocional', 'O preço promocional deve ser menor que o preço de venda.');
        }

        $inicio = $this->validated['promocao_inicio'] ?? null;
        $fim = $this->validated['promocao_fim'] ?? null;
        if ($inicio && $fim && strtotime($fim) < strtotime($inicio)) {
            return $this->falhar('promocao_fim', 'A data final da promoção deve ser posterior ou igual à inicial.');
        }

        $min = (float) ($this->validated['estoque_minimo'] ?? 0);
        $max = $this->validated['estoque_maximo'] !== null && $this->validated['estoque_maximo'] !== ''
            ? (float) $this->validated['estoque_maximo']
            : null;

        if ($max !== null && $max < $min) {
            return $this->falhar('estoque_maximo', 'O estoque máximo deve ser maior ou igual ao estoque mínimo.');
        }

        return true;
    }

    public static function normalizarDecimal(mixed $valor): string
    {
        $texto = trim((string) $valor);
        $texto = str_replace(['R$', ' '], '', $texto);

        if (str_contains($texto, ',') && str_contains($texto, '.')) {
            if (strrpos($texto, ',') > strrpos($texto, '.')) {
                $texto = str_replace('.', '', $texto);
                $texto = str_replace(',', '.', $texto);
            } else {
                $texto = str_replace(',', '', $texto);
            }
        } elseif (str_contains($texto, ',')) {
            $texto = str_replace(',', '.', $texto);
        }

        return $texto;
    }

    private function falhar(string $campo, string $mensagem): bool
    {
        $this->errors[$campo] = $mensagem;
        $this->validated = [];

        return false;
    }
}
