# DER — Modelagem do banco comercial

Proposta de modelagem completa do domínio comercial do **Gestão Comercial**
para aprovação. Data: 27/12/2026.

> **Situação:** documento de modelagem. As migrations `0019`–`0030` foram
> criadas em `migrations/arquivos/`; `0019` (núcleo multiempresa) e `0030`
> (usuários, permissões individuais e papéis comerciais) foram aplicadas em
> 28/12/2026. `0020`–`0029` permanecem pendentes. O banco local está com 46
> tabelas (ver `docs/banco-de-dados.md`).

## 1. Escopo

O modelo cobre:

- estrutura **multiempresa**, **multifilial** e **multidepósito**;
- vínculo de usuários a empresas/filiais com isolamento de dados;
- cadastros básicos, parceiros (clientes/fornecedores) e produtos;
- estoque por depósito, movimentações, transferências e custo médio;
- compras, recebimentos, orçamentos, vendas, pagamentos e devoluções;
- caixa (sessões e movimentações de dinheiro);
- financeiro (categorias, contas bancárias, contas a receber/pagar, parcelas e
  baixas);
- auditoria e logs com contexto de empresa/filial.

Princípios: rastreabilidade, preservação do histórico, integridade referencial
por empresa, precisão decimal e compatibilidade com o RBAC, PDO, CSRF,
auditoria e demais componentes existentes do Bebel.

## 2. Convenções da modelagem

### 2.1 Tipos e nomes

- Engine InnoDB, `utf8mb4`, collation `utf8mb4_unicode_ci`.
- Chaves primárias: `id INT UNSIGNED AUTO_INCREMENT`.
- Chaves estrangeiras: mesmo tipo do `id` referenciado (`INT UNSIGNED`).
- Nomes de tabelas em português, minúsculas e `snake_case`.
- Dinheiro: `DECIMAL(15,2)`.
- Quantidades e custos unitários: `DECIMAL(15,4)`.
- Percentuais: `DECIMAL(5,2)`.
- Datas sem hora: `DATE`. Data/hora de negócio e timestamps de tabelas novas:
  `DATETIME` (evita o limite de 2038 do `TIMESTAMP` e conversão implícita de
  fuso). As tabelas existentes permanecem com `TIMESTAMP`.
- `cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`;
  `atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE
  CURRENT_TIMESTAMP`; `deletado_em DATETIME NULL`.
- Tabelas imutáveis de ledger (`estoque_movimentacoes`, `caixa_movimentos`,
  `conta_bancaria_movimentos` e `financeiro_baixa_itens`) possuem apenas
  `cadastrado_em`.

### 2.2 Campos comuns

- **Cadastros com lixeira** (`empresas`, `filiais`, `depositos`, `clientes`,
  `cliente_enderecos`, `cliente_contatos`, `fornecedores`,
  `fornecedor_enderecos`, `fornecedor_contatos`, `produtos`,
  `financeiro_categorias`, `contas_bancarias` e os cadastros da Fase 3):
  `id`, campos próprios, `status ENUM('ativa','inativa') NOT NULL DEFAULT
  'ativa'`, `cadastrado_em`, `atualizado_em`, `deletado_em`.
- **Documentos transacionais** (compras, recebimentos, orçamentos, vendas,
  devoluções, transferências, baixas): sem `deletado_em`. O ciclo de vida usa
  `status`; cancelamento e estorno são registrados e nunca apagam o documento.
- **Vínculos de acesso** (`usuario_empresas`, `usuario_filiais`):
  `status ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo'`, sem lixeira.
- **Tabelas de ledger**: sem `atualizado_em` nem `deletado_em`; correções por
  lançamento de estorno vinculado.

### 2.3 Isolamento multiempresa

- `empresas` é a raiz do tenant. Praticamente todas as tabelas comerciais
  possuem `empresa_id INT UNSIGNED NOT NULL`.
- Referências a tabelas do mesmo tenant usam **FK composta**
  `(entidade_id, empresa_id)` → `tabela_pai (id, empresa_id)`, com
  `ON DELETE RESTRICT ON UPDATE RESTRICT`. Isso impede que um registro de uma
  empresa aponte para outro registro de empresa diferente.
- As tabelas pai referenciadas por FK composta possuem
  `UNIQUE (id, empresa_id)`.
- Referências globais (`unidades`, `bancos`, `usuarios`) usam FK simples.
- Referências opcionais a usuários (`vendedor_usuario_id`, `usuario_id`,
  `responsavel_usuario_id`, `cancelada_por_usuario_id` etc.) usam
  `ON DELETE SET NULL`, pois o usuário pode ser excluído definitivamente sem
  apagar o documento histórico.
- Em FKs compostas a coluna `empresa_id` é `NOT NULL`; por isso não se usa
  `ON DELETE SET NULL` nessas FKs: usa-se `RESTRICT`.
- Catálogos **globais**: `unidades` e `bancos`. Catálogos **por empresa**:
  `produto_categorias`, `formas_pagamento`, `condicoes_pagamento`,
  `financeiro_categorias` e `contas_bancarias`.
- `usuarios` continua global (identidade/RBAC). O acesso comercial é concedido
  por `usuario_empresas` e restringido por `usuario_filiais`; o
  `super_administrador` mantém acesso irrestrito.

### 2.4 Unicidade e exclusão lógica

- Seguindo a DT-024, cadastros com lixeira não usam `UNIQUE` de negócio no
  banco para permitir recadastro após exclusão lógica. A unicidade é validada
  na aplicação (Requests/Services), ignorando `deletado_em` e o próprio id.
- Índices não únicos são criados para desempenho e detecção de duplicidade.
- `empresa_sequencias`, `empresa_configuracoes`, vínculos de acesso, saldos e
  documentos sem lixeira usam `UNIQUE` no banco.

### 2.5 Numeração de documentos

- Documentos numerados usam `numero INT UNSIGNED NOT NULL` e
  `UNIQUE (empresa_id, numero)`.
- A sequência é controlada por `empresa_sequencias` (`empresa_id` +
  `tipo_documento`), com incremento dentro da mesma transação da inclusão do
  documento (`SELECT ... FOR UPDATE`). Números nunca são reutilizados.
- Tipos previstos: `compra`, `compra_recebimento`, `orcamento`, `venda`,
  `venda_devolucao`, `transferencia`, `baixa`.

### 2.6 Restrições lógicas (`CHECK`)

As regras abaixo devem ser validadas nos Services e, quando o SGBD suportar
`CHECK` (MySQL 8.0.16+/9.x e MariaDB 10.2+), também declaradas no banco. O
projeto ainda declara suporte a MySQL 5.7, que ignora `CHECK`:

- dinheiro e quantidades de itens/parcelas não negativos (itens e parcelas
  `> 0`; `financeiro_baixas.valor_total > 0`);
- `estoque_saldos.quantidade >= 0` e `custo_medio >= 0`;
- `caixas.valor_abertura >= 0`; `caixa_movimentos.valor <> 0`;
  `conta_bancaria_movimentos.valor <> 0`; movimentos de estoque
  `quantidade <> 0`;
- `valor_baixado <= valor` em parcelas e contas;
- `deposito_origem_id <> deposito_destino_id` em transferências;
- exatamente uma das parcelas (receber ou pagar) preenchida em
  `financeiro_baixa_itens`;
- exatamente um destino (`conta_bancaria_id` ou `caixa_id`) em
  `financeiro_baixas` confirmada;
- `status` e demais `ENUM` restritos aos valores documentados.

## 3. Visão geral por área

| Área | Tabelas novas | Tabelas existentes alteradas |
| --- | --- | --- |
| Núcleo multiempresa | `empresas`, `filiais`, `depositos`, `usuario_empresas`, `usuario_filiais`, `empresa_configuracoes`, `empresa_sequencias` | — |
| Auditoria/logs | — | `auditoria`, `logs_atividade` |
| Cadastros básicos | — | `produto_categorias`, `formas_pagamento`, `condicoes_pagamento` |
| Parceiros | `clientes`, `cliente_enderecos`, `cliente_contatos`, `fornecedores`, `fornecedor_enderecos`, `fornecedor_contatos` | — |
| Produtos | `produtos`, `produto_imagens` | — |
| Estoque | `estoque_saldos`, `estoque_movimentacoes`, `estoque_transferencias`, `estoque_transferencia_itens` | — |
| Financeiro (base) | `financeiro_categorias`, `contas_bancarias`, `conta_bancaria_movimentos` | — |
| Caixa | `caixas`, `caixa_movimentos` | — |
| Compras | `compras`, `compra_itens`, `compra_recebimentos`, `compra_recebimento_itens` | — |
| Orçamentos e vendas | `orcamentos`, `orcamento_itens`, `vendas`, `venda_itens`, `venda_pagamentos`, `venda_devolucoes`, `venda_devolucao_itens` | — |
| Financeiro (contas/baixas) | `contas_receber`, `contas_receber_parcelas`, `contas_pagar`, `contas_pagar_parcelas`, `financeiro_baixas`, `financeiro_baixa_itens` | — |

Total previsto: **41 tabelas novas** e **5 tabelas existentes alteradas**
(3 cadastros + `auditoria` + `logs_atividade`). Catálogos globais `unidades` e
`bancos` não são alterados.

## 4. Núcleo multiempresa

```mermaid
erDiagram
    EMPRESAS ||--o{ FILIAIS : possui
    EMPRESAS ||--o{ DEPOSITOS : possui
    FILIAIS ||--o{ DEPOSITOS : contem
    EMPRESAS ||--o{ USUARIO_EMPRESAS : libera
    USUARIOS ||--o{ USUARIO_EMPRESAS : acessa
    USUARIO_EMPRESAS ||--o{ USUARIO_FILIAIS : restringe
    FILIAIS ||--o{ USUARIO_FILIAIS : permite
    EMPRESAS ||--o{ EMPRESA_CONFIGURACOES : configura
    EMPRESAS ||--o{ EMPRESA_SEQUENCIAS : numera
    EMPRESAS ||--o{ AUDITORIA : contextualiza
```

### 4.1 `empresas`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `razao_social` | `VARCHAR(200)` | obrigatório |
| `nome_fantasia` | `VARCHAR(200)` | opcional |
| `cnpj` | `VARCHAR(14)` | somente dígitos; único na aplicação ignorando lixeira |
| `inscricao_estadual` | `VARCHAR(30)` | opcional |
| `inscricao_municipal` | `VARCHAR(30)` | opcional |
| `regime_tributario` | `ENUM('mei','simples_nacional','lucro_presumido','lucro_real','outro')` | opcional |
| `email` / `telefone` | `VARCHAR(150)` / `VARCHAR(20)` | opcionais |
| `cep`, `logradouro`, `numero`, `complemento`, `bairro`, `cidade`, `uf` | conforme endereço | opcionais; `uf CHAR(2)` |
| `observacoes` | `TEXT` | opcional |

Chaves: PK `id`; `status`, timestamps e `deletado_em` comuns. Índices:
`cnpj`, `status`, `deletado_em`.

### 4.2 `filiais`

Campos comuns de cadastro com lixeira, mais:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | FK → `empresas.id`; imutável após criação |
| `codigo` | `VARCHAR(20)` | obrigatório; único por empresa na aplicação (ignorando lixeira) |
| `nome` | `VARCHAR(150)` | obrigatório |
| `cnpj` | `VARCHAR(14)` | opcional; somente dígitos |
| `inscricao_estadual` | `VARCHAR(30)` | opcional |
| `telefone` / `email` | `VARCHAR(20)` / `VARCHAR(150)` | opcionais |
| endereço | `cep`, `logradouro`, `numero`, `complemento`, `bairro`, `cidade`, `uf` | opcionais |
| `responsavel_usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `matriz` | `TINYINT(1)` | `NOT NULL DEFAULT 0`; apenas uma matriz ativa por empresa (regra de serviço) |

Chaves: FK `empresa_id`; `UNIQUE (id, empresa_id)`; índices
`(empresa_id, status)`, `(empresa_id, deletado_em)`, `responsavel_usuario_id`.

### 4.3 `depositos`

Campos comuns de cadastro com lixeira, mais:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório; compõe a FK composta |
| `filial_id` | `INT UNSIGNED` | obrigatório |
| `codigo` | `VARCHAR(20)` | obrigatório; único por empresa/filial na aplicação |
| `nome` | `VARCHAR(150)` | obrigatório |
| `tipo` | `ENUM('estoque','loja','avaria','devolucao','outro')` | `NOT NULL DEFAULT 'estoque'` |
| `localizacao` | `VARCHAR(200)` | opcional |
| `responsavel_usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `padrao` | `TINYINT(1)` | `NOT NULL DEFAULT 0`; no máximo um padrão por filial (regra de serviço) |

Chaves: FK composta `(filial_id, empresa_id)` → `filiais (id, empresa_id)`;
`UNIQUE (id, empresa_id)`; índices `(empresa_id, filial_id)`,
`(empresa_id, status)`, `(empresa_id, deletado_em)`.

### 4.4 `usuario_empresas`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `usuario_id` | `INT UNSIGNED` | obrigatório; FK → `usuarios.id` (`ON DELETE CASCADE`) |
| `empresa_id` | `INT UNSIGNED` | obrigatório; FK → `empresas.id` (`RESTRICT`) |
| `acesso_todas_filiais` | `TINYINT(1)` | `NOT NULL DEFAULT 0`; se `1`, dispensa linhas em `usuario_filiais` |
| `status` | `ENUM('ativo','inativo')` | `NOT NULL DEFAULT 'ativo'` |

Chaves: `UNIQUE (usuario_id, empresa_id)`, `UNIQUE (id, empresa_id)`;
índices `(empresa_id, status)`. Timestamps comuns; sem lixeira.

### 4.5 `usuario_filiais`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `usuario_empresa_id` | `INT UNSIGNED` | obrigatório |
| `empresa_id` | `INT UNSIGNED` | obrigatório; garante a mesma empresa do vínculo |
| `filial_id` | `INT UNSIGNED` | obrigatório |
| `status` | `ENUM('ativo','inativo')` | `NOT NULL DEFAULT 'ativo'` |

Chaves: FK composta `(usuario_empresa_id, empresa_id)` →
`usuario_empresas (id, empresa_id)` (`ON DELETE CASCADE`); FK composta
`(filial_id, empresa_id)` → `filiais (id, empresa_id)` (`RESTRICT`);
`UNIQUE (usuario_empresa_id, filial_id)`; índices `(empresa_id, filial_id)`.
Timestamps comuns; sem lixeira.

### 4.6 `empresa_configuracoes`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório; FK → `empresas.id` (`RESTRICT`) |
| `chave` | `VARCHAR(100)` | obrigatória |
| `valor` | `TEXT` | opcional |
| `tipo` | `ENUM('texto','numero','decimal','booleano','json')` | `NOT NULL DEFAULT 'texto'` |
| `descricao` | `VARCHAR(255)` | opcional |
| `autoload` | `TINYINT(1)` | `NOT NULL DEFAULT 0` |

Chaves: `UNIQUE (empresa_id, chave)`. Timestamps comuns; sem lixeira. A tabela
global `configuracoes` continua para parâmetros do sistema/site.

### 4.7 `empresa_sequencias`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório; FK → `empresas.id` (`RESTRICT`) |
| `tipo_documento` | `VARCHAR(40)` | obrigatório; valores da seção 2.5 |
| `ultimo_numero` | `INT UNSIGNED` | `NOT NULL DEFAULT 0` |

Chaves: `UNIQUE (empresa_id, tipo_documento)`. Timestamps comuns; sem lixeira.

### 4.8 Contexto em auditoria e logs

Alterações em tabelas existentes:

- `auditoria`: adicionar `empresa_id INT UNSIGNED NULL` e
  `filial_id INT UNSIGNED NULL`, FKs simples (`ON DELETE SET NULL`) para
  `empresas`/`filiais`, índices `(empresa_id, cadastrado_em)` e `(filial_id)`.
- `logs_atividade`: mesmas colunas e regras.

Registros antigos permanecem com `NULL` (contexto global/legado). O
preenchimento automático será feito pelo hook de auditoria em etapa de código;
a modelagem apenas disponibiliza o contexto e permite filtrar por empresa.

## 5. Cadastros básicos (ajustes)

### 5.1 `produto_categorias` (por empresa)

- Adicionar `empresa_id INT UNSIGNED NOT NULL` (após backfill da migration) com
  FK → `empresas.id` (`RESTRICT`).
- `UNIQUE (id, empresa_id)` para permitir FK composta em `produtos`.
- Unicidade aplicacional de `nome` passa a ser por `(empresa_id, nome)`,
  ignorando lixeira.
- Índices adicionais: `(empresa_id, nome)`, `(empresa_id, status)`,
  `(empresa_id, deletado_em)`.

### 5.2 `formas_pagamento` (por empresa)

- Adicionar `empresa_id INT UNSIGNED NOT NULL` (após backfill) e
  `tipo ENUM('dinheiro','pix','cartao_credito','cartao_debito','boleto',
  'transferencia','cheque','outro') NOT NULL DEFAULT 'outro'`.
- `tipo` orienta o comportamento operacional: `dinheiro` gera movimento em
  `caixa_movimentos` quando recebido/pago em espécie; demais tipos podem ser
  vinculados a `conta_bancaria_id` no pagamento/baixa.
- `UNIQUE (id, empresa_id)`; índices `(empresa_id, nome)`,
  `(empresa_id, tipo)`, `(empresa_id, status)`, `(empresa_id, deletado_em)`.

### 5.3 `condicoes_pagamento` (por empresa)

- Adicionar `empresa_id INT UNSIGNED NOT NULL` (após backfill) e os parâmetros
  de parcelamento:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `quantidade_parcelas` | `SMALLINT UNSIGNED` | `NOT NULL DEFAULT 1`; `>= 1` |
| `dias_primeira_parcela` | `SMALLINT UNSIGNED` | `NOT NULL DEFAULT 0`; `>= 0` |
| `intervalo_dias` | `SMALLINT UNSIGNED` | `NOT NULL DEFAULT 30`; `>= 0` |

- `UNIQUE (id, empresa_id)`; índices `(empresa_id, nome)`,
  `(empresa_id, status)`, `(empresa_id, deletado_em)`.
- Usada para gerar automaticamente as parcelas de `contas_receber`/
  `contas_pagar`; a data-base é a data do documento (venda/compra/emissão).
- Os cadastros existentes da Fase 3 continuam com `status
  ENUM('ativa','inativa')` e unicidade aplicacional por empresa.

### 5.4 `unidades` e `bancos`

Permanecem **globais** (sem `empresa_id`). `unidades` é referenciada por
`produtos` e itens (snapshot da sigla); `bancos` é referenciado por
`contas_bancarias`.

## 6. Parceiros comerciais

```mermaid
erDiagram
    EMPRESAS ||--o{ CLIENTES : possui
    CLIENTES ||--o{ CLIENTE_ENDERECOS : tem
    CLIENTES ||--o{ CLIENTE_CONTATOS : tem
    EMPRESAS ||--o{ FORNECEDORES : possui
    FORNECEDORES ||--o{ FORNECEDOR_ENDERECOS : tem
    FORNECEDORES ||--o{ FORNECEDOR_CONTATOS : tem
    USUARIOS ||--o{ CLIENTES : responsavel
    USUARIOS ||--o{ FORNECEDORES : responsavel
```

### 6.1 `clientes`

Campos comuns de cadastro com lixeira, mais:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório; FK → `empresas.id` |
| `codigo` | `VARCHAR(30)` | opcional; único por empresa na aplicação (ignorando lixeira) |
| `tipo_pessoa` | `ENUM('fisica','juridica')` | obrigatório |
| `nome` | `VARCHAR(200)` | obrigatório (nome completo ou razão social) |
| `nome_fantasia` | `VARCHAR(200)` | opcional |
| `cpf` | `VARCHAR(11)` | somente dígitos; obrigatório para PF (serviço); único por empresa |
| `cnpj` | `VARCHAR(14)` | somente dígitos; obrigatório para PJ (serviço); único por empresa |
| `rg` | `VARCHAR(20)` | opcional |
| `inscricao_estadual` / `inscricao_municipal` | `VARCHAR(30)` | opcionais |
| `data_nascimento` | `DATE` | opcional |
| `email` / `telefone` / `celular` / `whatsapp` | `VARCHAR(150)` / `VARCHAR(20)` | opcionais |
| `site` | `VARCHAR(200)` | opcional |
| `responsavel_usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `observacoes` | `TEXT` | opcional |

Chaves: FK `empresa_id`; `UNIQUE (id, empresa_id)`; índices
`(empresa_id, nome)`, `(empresa_id, cpf)`, `(empresa_id, cnpj)`,
`(empresa_id, status)`, `(empresa_id, deletado_em)`, `responsavel_usuario_id`.
Dados pessoais seguem a LGPD (acesso mínimo, finalidade e auditoria).

### 6.2 `cliente_enderecos`

Campos comuns de cadastro com lixeira, mais:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório; compõe a FK composta |
| `cliente_id` | `INT UNSIGNED` | obrigatório |
| `tipo` | `ENUM('principal','cobranca','entrega','outro')` | `NOT NULL DEFAULT 'principal'` |
| `cep`, `logradouro`, `numero`, `complemento`, `bairro`, `cidade`, `uf`, `pais` | endereço | `logradouro`, `numero`, `bairro`, `cidade`, `uf` obrigatórios; `pais` padrão `Brasil` |
| `referencia` | `VARCHAR(150)` | opcional |
| `principal` | `TINYINT(1)` | `NOT NULL DEFAULT 0`; no máximo um principal por cliente (serviço) |

Chaves: FK composta `(cliente_id, empresa_id)` → `clientes (id, empresa_id)`;
índices `(empresa_id, cliente_id)`, `(cliente_id, principal)`.

### 6.3 `cliente_contatos`

Campos comuns de cadastro com lixeira, mais:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `cliente_id` | `INT UNSIGNED` | obrigatório |
| `nome` | `VARCHAR(150)` | obrigatório |
| `cargo` / `departamento` | `VARCHAR(100)` | opcionais |
| `email` / `telefone` / `celular` | `VARCHAR(150)` / `VARCHAR(20)` | opcionais |
| `principal` | `TINYINT(1)` | `NOT NULL DEFAULT 0` |
| `observacoes` | `TEXT` | opcional |

Chaves: FK composta `(cliente_id, empresa_id)`; índices
`(empresa_id, cliente_id)`.

### 6.4 `fornecedores`

Campos comuns de cadastro com lixeira, mais:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório; FK → `empresas.id` |
| `codigo` | `VARCHAR(30)` | opcional; único por empresa na aplicação |
| `tipo_pessoa` | `ENUM('fisica','juridica')` | obrigatório |
| `nome` | `VARCHAR(200)` | obrigatório (nome/razão social) |
| `nome_fantasia` | `VARCHAR(200)` | opcional |
| `cpf` / `cnpj` | `VARCHAR(11)` / `VARCHAR(14)` | somente dígitos; regra PF/PJ; único por empresa |
| `rg` | `VARCHAR(20)` | opcional |
| `inscricao_estadual` / `inscricao_municipal` | `VARCHAR(30)` | opcionais |
| `email` / `telefone` / `celular` / `whatsapp` | `VARCHAR(150)` / `VARCHAR(20)` | opcionais |
| `site` | `VARCHAR(200)` | opcional |
| `responsavel_usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `prazo_entrega_dias` | `SMALLINT UNSIGNED` | opcional |
| `observacoes` | `TEXT` | opcional |

Chaves: FK `empresa_id`; `UNIQUE (id, empresa_id)`; índices
`(empresa_id, nome)`, `(empresa_id, cpf)`, `(empresa_id, cnpj)`,
`(empresa_id, status)`, `(empresa_id, deletado_em)`.

### 6.5 `fornecedor_enderecos` e `fornecedor_contatos`

Mesma estrutura de `cliente_enderecos` e `cliente_contatos`, trocando
`cliente_id` por `fornecedor_id` e a FK composta para
`fornecedores (id, empresa_id)`. Endereços têm FK composta
`(fornecedor_id, empresa_id)`; contatos idem.

## 7. Produtos

```mermaid
erDiagram
    EMPRESAS ||--o{ PRODUTOS : possui
    PRODUTO_CATEGORIAS ||--o{ PRODUTOS : classifica
    UNIDADES ||--o{ PRODUTOS : mede
    PRODUTOS ||--o{ PRODUTO_IMAGENS : possui
```

### 7.1 `produtos`

Campos comuns de cadastro com lixeira, mais:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório; FK → `empresas.id` |
| `produto_categoria_id` | `INT UNSIGNED` | opcional |
| `unidade_id` | `INT UNSIGNED` | obrigatório; FK → `unidades.id` (`RESTRICT`) |
| `codigo` | `VARCHAR(60)` | obrigatório (SKU); único por empresa na aplicação |
| `codigo_barras` | `VARCHAR(60)` | opcional; único por empresa na aplicação quando preenchido |
| `nome` | `VARCHAR(200)` | obrigatório |
| `descricao` | `TEXT` | opcional |
| `tipo` | `ENUM('produto','servico')` | `NOT NULL DEFAULT 'produto'` |
| `controla_estoque` | `TINYINT(1)` | `NOT NULL DEFAULT 1`; `0` para serviços |
| `preco_custo` | `DECIMAL(15,4)` | `NOT NULL DEFAULT 0`; custo de referência |
| `preco_venda` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `estoque_minimo` | `DECIMAL(15,4)` | `NOT NULL DEFAULT 0` |
| `estoque_maximo` | `DECIMAL(15,4)` | opcional |
| `localizacao` | `VARCHAR(150)` | opcional |
| `observacoes` | `TEXT` | opcional |

Chaves: FK `empresa_id`; FK composta `(produto_categoria_id, empresa_id)` →
`produto_categorias (id, empresa_id)` (`RESTRICT`; nullable); FK `unidade_id`;
`UNIQUE (id, empresa_id)`; índices `(empresa_id, codigo)`,
`(empresa_id, codigo_barras)`, `(empresa_id, nome)`,
`(empresa_id, produto_categoria_id)`, `(empresa_id, status)`,
`(empresa_id, deletado_em)`.

### 7.2 `produto_imagens`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `produto_id` | `INT UNSIGNED` | obrigatório |
| `arquivo` | `VARCHAR(255)` | obrigatório; caminho relativo em `uploads/` |
| `nome_original` | `VARCHAR(255)` | opcional |
| `mime` | `VARCHAR(100)` | opcional |
| `tamanho` | `INT UNSIGNED` | opcional; bytes |
| `ordem` | `SMALLINT UNSIGNED` | `NOT NULL DEFAULT 0` |
| `principal` | `TINYINT(1)` | `NOT NULL DEFAULT 0`; no máximo uma por produto (serviço) |
| `texto_alternativo` | `VARCHAR(200)` | opcional |

FK composta `(produto_id, empresa_id)` → `produtos (id, empresa_id)`; índices
`(empresa_id, produto_id, ordem)`. Timestamps comuns; sem lixeira: a remoção da
imagem apaga o registro e o arquivo com auditoria (não é documento histórico).
Upload sempre via `App\Bibliotecas\Upload`.

## 8. Estoque

```mermaid
erDiagram
    DEPOSITOS ||--o{ ESTOQUE_SALDOS : mantem
    PRODUTOS ||--o{ ESTOQUE_SALDOS : saldo
    DEPOSITOS ||--o{ ESTOQUE_MOVIMENTACOES : movimenta
    PRODUTOS ||--o{ ESTOQUE_MOVIMENTACOES : movimenta
    ESTOQUE_TRANSFERENCIAS ||--o{ ESTOQUE_TRANSFERENCIA_ITENS : possui
    DEPOSITOS ||--o{ ESTOQUE_TRANSFERENCIAS : origem
    DEPOSITOS ||--o{ ESTOQUE_TRANSFERENCIAS : destino
```

### 8.1 `estoque_saldos`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `deposito_id` | `INT UNSIGNED` | obrigatório |
| `produto_id` | `INT UNSIGNED` | obrigatório |
| `quantidade` | `DECIMAL(15,4)` | `NOT NULL DEFAULT 0`; `>= 0` (sem saldo negativo por padrão) |
| `custo_medio` | `DECIMAL(15,4)` | `NOT NULL DEFAULT 0`; custo médio ponderado |

Chaves: FKs compostas para `depositos` e `produtos`;
`UNIQUE (empresa_id, deposito_id, produto_id)`; índices
`(empresa_id, produto_id)` e `(empresa_id, deposito_id)`. Timestamps
`cadastrado_em`/`atualizado_em`. Sem lixeira. Atualizado somente em transação
com `estoque_movimentacoes` (bloqueio de linha).

### 8.2 `estoque_movimentacoes`

Ledger imutável de estoque. Campos próprios:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `deposito_id` | `INT UNSIGNED` | obrigatório |
| `produto_id` | `INT UNSIGNED` | obrigatório |
| `tipo` | `ENUM('entrada','saida','ajuste','transferencia','devolucao','estorno')` | obrigatório |
| `quantidade` | `DECIMAL(15,4)` | `NOT NULL`; **delta assinado** (positivo entrada, negativo saída); `<> 0` |
| `custo_unitario` | `DECIMAL(15,4)` | opcional; custo da entrada/saída (média ponderada) |
| `saldo_anterior` | `DECIMAL(15,4)` | obrigatório; saldo do depósito/produto antes |
| `saldo_posterior` | `DECIMAL(15,4)` | obrigatório; deve ser `saldo_anterior + quantidade` |
| `origem_tipo` | `ENUM('compra_recebimento','venda','venda_devolucao','transferencia','ajuste','inventario','manual')` | obrigatório |
| `origem_id` | `INT UNSIGNED` | opcional; id do documento de origem (referência polimórfica, sem FK) |
| `estorno_de_id` | `INT UNSIGNED` | opcional; movimento estornado |
| `usuario_id` | `INT UNSIGNED` | opcional; FK → `usuarios.id` (`SET NULL`) |
| `observacao` | `VARCHAR(255)` | opcional |

Chaves: FKs compostas `(deposito_id, empresa_id)`, `(produto_id, empresa_id)` e
`(estorno_de_id, empresa_id)` (auto-referência); `UNIQUE (id, empresa_id)`;
índices `(empresa_id, produto_id, cadastrado_em)`,
`(empresa_id, deposito_id, cadastrado_em)`, `(origem_tipo, origem_id)`,
`(estorno_de_id, empresa_id)`. Sem atualização/exclusão: correção por estorno
(quantidade oposta, `estorno_de_id` preenchido). Só `cadastrado_em`.

### 8.3 `estoque_transferencias`

Documento de transferência entre depósitos da mesma empresa. Campos próprios:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `numero` | `INT UNSIGNED` | obrigatório; sequência `transferencia` |
| `deposito_origem_id` | `INT UNSIGNED` | obrigatório |
| `deposito_destino_id` | `INT UNSIGNED` | obrigatório; diferente da origem |
| `status` | `ENUM('rascunho','pendente','concluida','cancelada')` | `NOT NULL DEFAULT 'rascunho'` |
| `data_transferencia` | `DATETIME` | opcional; preenchida na conclusão |
| `usuario_solicitante_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `usuario_conclusao_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `observacao` | `TEXT` | opcional |
| `cancelada_em` | `DATETIME` | opcional |
| `cancelada_por_usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `motivo_cancelamento` | `VARCHAR(255)` | opcional |

Chaves: FKs compostas para `depositos` (origem e destino);
`UNIQUE (empresa_id, numero)`, `UNIQUE (id, empresa_id)`; índices
`(empresa_id, status)`, `(empresa_id, deposito_origem_id)`,
`(empresa_id, deposito_destino_id)`. A transferência só movimenta estoque na
conclusão (duas linhas em `estoque_movimentacoes`, saída na origem e entrada no
destino, com o mesmo custo médio); não há depósito de trânsito nesta versão.
Cancelamento permitido apenas antes da conclusão.

### 8.4 `estoque_transferencia_itens`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `transferencia_id` | `INT UNSIGNED` | obrigatório |
| `produto_id` | `INT UNSIGNED` | obrigatório; produto com `controla_estoque=1` |
| `quantidade` | `DECIMAL(15,4)` | obrigatório; `> 0` |
| `custo_unitario` | `DECIMAL(15,4)` | opcional; snapshot na conclusão |
| `observacao` | `VARCHAR(255)` | opcional |

Chaves: FKs compostas `(transferencia_id, empresa_id)` e
`(produto_id, empresa_id)`; `UNIQUE (transferencia_id, produto_id)` (serviço
consolida linhas duplicadas); índice `(empresa_id, produto_id)`. Timestamps
comuns; sem lixeira.

## 9. Financeiro — base

```mermaid
erDiagram
    EMPRESAS ||--o{ FINANCEIRO_CATEGORIAS : possui
    EMPRESAS ||--o{ CONTAS_BANCARIAS : possui
    FILIAIS ||--o{ CONTAS_BANCARIAS : pode_ter
    BANCOS ||--o{ CONTAS_BANCARIAS : identifica
    CONTAS_BANCARIAS ||--o{ CONTA_BANCARIA_MOVIMENTOS : registra
    USUARIOS ||--o{ CONTA_BANCARIA_MOVIMENTOS : opera
```

### 9.1 `financeiro_categorias`

Campos comuns de cadastro com lixeira, mais:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório; FK → `empresas.id` |
| `nome` | `VARCHAR(150)` | obrigatório; único por empresa/tipo na aplicação |
| `tipo` | `ENUM('receita','despesa')` | obrigatório |
| `descricao` | `TEXT` | opcional |

Chaves: FK `empresa_id`; `UNIQUE (id, empresa_id)`; índices
`(empresa_id, tipo, nome)`, `(empresa_id, status)`, `(empresa_id, deletado_em)`.

### 9.2 `contas_bancarias`

Campos comuns de cadastro com lixeira, mais:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório; FK → `empresas.id` |
| `filial_id` | `INT UNSIGNED` | opcional; nulo = conta da empresa; preenchido = restrita à filial |
| `banco_id` | `INT UNSIGNED` | obrigatório; FK → `bancos.id` (`RESTRICT`) |
| `agencia` | `VARCHAR(20)` | opcional |
| `numero_conta` | `VARCHAR(30)` | opcional |
| `digito` | `VARCHAR(5)` | opcional |
| `tipo` | `ENUM('corrente','poupanca','caixa','outro')` | `NOT NULL DEFAULT 'corrente'` |
| `titular` | `VARCHAR(200)` | opcional |
| `documento_titular` | `VARCHAR(14)` | opcional; somente dígitos |
| `saldo_inicial` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `data_saldo_inicial` | `DATE` | opcional |
| `observacoes` | `TEXT` | opcional |

Chaves: FK `empresa_id`; FK `banco_id`; FK composta `(filial_id, empresa_id)`
→ `filiais (id, empresa_id)` (`RESTRICT`; ignorada quando `filial_id` é nulo);
`UNIQUE (id, empresa_id)`; índices `(empresa_id, banco_id)`,
`(empresa_id, filial_id)`, `(empresa_id, status)`,
`(empresa_id, deletado_em)`. Unicidade de conta/agência/dígito por empresa na
aplicação. O saldo corrente é `saldo_inicial + SUM(conta_bancaria_movimentos.valor)`.

### 9.3 `conta_bancaria_movimentos`

Ledger imutável das movimentações bancárias da conta. Campos próprios:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `conta_bancaria_id` | `INT UNSIGNED` | obrigatório |
| `tipo` | `ENUM('venda','recebimento','pagamento','devolucao','transferencia','taxa','estorno','ajuste')` | obrigatório |
| `valor` | `DECIMAL(15,2)` | `NOT NULL`; **delta assinado** (positivo entra, negativo sai); `<> 0` |
| `descricao` | `VARCHAR(255)` | opcional |
| `origem_tipo` | `ENUM('venda_pagamento','financeiro_baixa','venda_devolucao','venda_cancelamento','transferencia','manual')` | obrigatório |
| `origem_id` | `INT UNSIGNED` | opcional; id do documento de origem (polimórfico) |
| `estorno_de_id` | `INT UNSIGNED` | opcional; movimento estornado |
| `usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `data_movimento` | `DATETIME` | obrigatório |

Chaves: FK composta `(conta_bancaria_id, empresa_id)`; FK composta de
auto-referência `(estorno_de_id, empresa_id)`; `UNIQUE (id, empresa_id)`;
índices `(conta_bancaria_id, data_movimento)`, `(empresa_id, data_movimento)`,
`(origem_tipo, origem_id)`. Sem atualização/exclusão; só `cadastrado_em`.
Movimentos são gerados por baixas bancárias, pagamentos eletrônicos imediatos,
devoluções/cancelamentos e ajustes/transferências; correções por estorno
vinculado.

## 10. Caixa

```mermaid
erDiagram
    EMPRESAS ||--o{ CAIXAS : possui
    FILIAIS ||--o{ CAIXAS : opera
    CAIXAS ||--o{ CAIXA_MOVIMENTOS : registra
    USUARIOS ||--o{ CAIXAS : abre_fecha
    USUARIOS ||--o{ CAIXA_MOVIMENTOS : opera
```

### 10.1 `caixas`

Sessão de caixa (abertura/fechamento) de uma filial. Campos próprios:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `filial_id` | `INT UNSIGNED` | obrigatório |
| `identificacao` | `VARCHAR(60)` | obrigatório (ex.: terminal/descrição) |
| `usuario_abertura_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `usuario_fechamento_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `data_abertura` | `DATETIME` | obrigatório |
| `data_fechamento` | `DATETIME` | opcional |
| `valor_abertura` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `valor_fechamento_sistema` | `DECIMAL(15,2)` | opcional; esperado em dinheiro |
| `valor_fechamento_informado` | `DECIMAL(15,2)` | opcional; contado |
| `diferenca` | `DECIMAL(15,2)` | opcional; `informado - sistema` |
| `status` | `ENUM('aberto','fechado','cancelado')` | `NOT NULL DEFAULT 'aberto'` |
| `observacao` | `TEXT` | opcional |

Chaves: FK composta `(filial_id, empresa_id)`; `UNIQUE (id, empresa_id)`;
índices `(empresa_id, filial_id, status)`, `(empresa_id, status)`. Regra de
serviço: no máximo uma sessão `aberto` por filial/identificacao. Somente
dinheiro compõe o saldo do caixa; pagamentos em outras formas ficam vinculados
à sessão por `venda_pagamentos.caixa_id` para conferência.

### 10.2 `caixa_movimentos`

Ledger imutável do dinheiro em espécie da sessão. Campos próprios:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `caixa_id` | `INT UNSIGNED` | obrigatório |
| `tipo` | `ENUM('venda','recebimento','pagamento','devolucao','suprimento','sangria','despesa','estorno','ajuste')` | obrigatório |
| `valor` | `DECIMAL(15,2)` | `NOT NULL`; **delta assinado** (positivo entra, negativo sai); `<> 0` |
| `descricao` | `VARCHAR(255)` | opcional |
| `origem_tipo` | `ENUM('venda_pagamento','financeiro_baixa','venda_devolucao','venda_cancelamento','manual')` | obrigatório |
| `origem_id` | `INT UNSIGNED` | opcional; id do documento de origem (polimórfico) |
| `estorno_de_id` | `INT UNSIGNED` | opcional; movimento estornado |
| `usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `data_movimento` | `DATETIME` | obrigatório |

Chaves: FK composta `(caixa_id, empresa_id)`; FK composta de auto-referência
`(estorno_de_id, empresa_id)`; `UNIQUE (id, empresa_id)`; índices
`(caixa_id, data_movimento)`, `(empresa_id, data_movimento)`,
`(origem_tipo, origem_id)`. Sem atualização/exclusão; só `cadastrado_em`.
Abertura e fechamento ficam em `caixas` (não geram movimento). O saldo esperado
é `valor_abertura + SUM(caixa_movimentos.valor)`.

## 11. Compras

```mermaid
erDiagram
    EMPRESAS ||--o{ COMPRAS : possui
    FILIAIS ||--o{ COMPRAS : realiza
    FORNECEDORES ||--o{ COMPRAS : fornece
    CONDICOES_PAGAMENTO ||--o{ COMPRAS : define
    COMPRAS ||--o{ COMPRA_ITENS : possui
    COMPRAS ||--o{ COMPRA_RECEBIMENTOS : recebe
    COMPRA_RECEBIMENTOS ||--o{ COMPRA_RECEBIMENTO_ITENS : possui
    COMPRA_ITENS ||--o{ COMPRA_RECEBIMENTO_ITENS : atendido
    DEPOSITOS ||--o{ COMPRA_RECEBIMENTOS : entrada
    PRODUTOS ||--o{ COMPRA_ITENS : produto
```

### 11.1 `compras`

Documento de compra. Campos próprios:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `filial_id` | `INT UNSIGNED` | obrigatório |
| `fornecedor_id` | `INT UNSIGNED` | obrigatório |
| `numero` | `INT UNSIGNED` | obrigatório; sequência `compra` |
| `data_compra` | `DATE` | obrigatório |
| `data_previsao_entrega` | `DATE` | opcional |
| `condicao_pagamento_id` | `INT UNSIGNED` | opcional |
| `status` | `ENUM('rascunho','aberta','recebida_parcial','recebida','cancelada')` | `NOT NULL DEFAULT 'rascunho'` |
| `subtotal` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `valor_desconto` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `valor_frete` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `outras_despesas` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `total` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `observacoes` | `TEXT` | opcional |
| `usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`; criador) |
| `cancelada_em` | `DATETIME` | opcional |
| `cancelada_por_usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `motivo_cancelamento` | `VARCHAR(255)` | opcional |

Chaves: FKs compostas para `filiais`, `fornecedores` e
`condicoes_pagamento` (quando preenchida); `UNIQUE (empresa_id, numero)`,
`UNIQUE (id, empresa_id)`; índices `(empresa_id, fornecedor_id, data_compra)`,
`(empresa_id, status)`, `(empresa_id, filial_id)`. Totais mantidos pelo
serviço e reconciliados com os itens; só editável em `rascunho`. Não há
exclusão física.

### 11.2 `compra_itens`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `compra_id` | `INT UNSIGNED` | obrigatório |
| `produto_id` | `INT UNSIGNED` | obrigatório |
| `produto_codigo` | `VARCHAR(60)` | snapshot obrigatório |
| `produto_nome` | `VARCHAR(200)` | snapshot obrigatório |
| `unidade_sigla` | `VARCHAR(10)` | snapshot obrigatório |
| `quantidade` | `DECIMAL(15,4)` | obrigatório; `> 0` |
| `preco_unitario` | `DECIMAL(15,4)` | obrigatório; `> 0` |
| `valor_desconto` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `total` | `DECIMAL(15,2)` | obrigatório; `round(quantidade * preco_unitario, 2) - valor_desconto` |

Chaves: FKs compostas `(compra_id, empresa_id)` e
`(produto_id, empresa_id)`; `UNIQUE (id, empresa_id)` (para recebimentos);
índice `(empresa_id, produto_id)`. Timestamps comuns; sem lixeira. A quantidade
recebida é calculada pela soma de `compra_recebimento_itens`.

### 11.3 `compra_recebimentos`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `compra_id` | `INT UNSIGNED` | obrigatório |
| `numero` | `INT UNSIGNED` | obrigatório; sequência `compra_recebimento` |
| `deposito_id` | `INT UNSIGNED` | obrigatório; destino do estoque |
| `data_recebimento` | `DATETIME` | obrigatório |
| `documento` | `VARCHAR(60)` | opcional (ex.: nº da nota) |
| `data_documento` | `DATE` | opcional |
| `valor_total` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0`; soma dos itens |
| `status` | `ENUM('confirmado','cancelado')` | `NOT NULL DEFAULT 'confirmado'` |
| `cancelado_em` | `DATETIME` | opcional |
| `cancelado_por_usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `motivo_cancelamento` | `VARCHAR(255)` | opcional |
| `usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `observacao` | `TEXT` | opcional |

Chaves: FKs compostas `(compra_id, empresa_id)` e
`(deposito_id, empresa_id)`; `UNIQUE (empresa_id, numero)`,
`UNIQUE (id, empresa_id)`; índices `(empresa_id, compra_id, data_recebimento)`,
`(empresa_id, status)`. Ao confirmar, gera entradas em `estoque_movimentacoes`
e atualiza `estoque_saldos`; ao cancelar, gera estornos e reverte o
recebimento. Não pode exceder a quantidade comprada.

### 11.4 `compra_recebimento_itens`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `recebimento_id` | `INT UNSIGNED` | obrigatório |
| `compra_item_id` | `INT UNSIGNED` | obrigatório |
| `produto_id` | `INT UNSIGNED` | obrigatório |
| `quantidade` | `DECIMAL(15,4)` | obrigatório; `> 0` |
| `custo_unitario` | `DECIMAL(15,4)` | obrigatório; `>= 0` |
| `total` | `DECIMAL(15,2)` | obrigatório; `round(quantidade * custo_unitario, 2)` |

Chaves: FKs compostas `(recebimento_id, empresa_id)`,
`(compra_item_id, empresa_id)`, `(produto_id, empresa_id)`; `UNIQUE
(recebimento_id, compra_item_id)`; índice `(empresa_id, produto_id)`.
Timestamps comuns; sem lixeira.

## 12. Orçamentos

```mermaid
erDiagram
    EMPRESAS ||--o{ ORCAMENTOS : possui
    FILIAIS ||--o{ ORCAMENTOS : realiza
    CLIENTES ||--o{ ORCAMENTOS : solicita
    ORCAMENTOS ||--o{ ORCAMENTO_ITENS : possui
    PRODUTOS ||--o{ ORCAMENTO_ITENS : produto
    ORCAMENTOS ||--o| VENDAS : converte
```

### 12.1 `orcamentos`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `filial_id` | `INT UNSIGNED` | obrigatório |
| `cliente_id` | `INT UNSIGNED` | opcional |
| `numero` | `INT UNSIGNED` | obrigatório; sequência `orcamento` |
| `data_orcamento` | `DATETIME` | obrigatório |
| `data_validade` | `DATE` | opcional |
| `vendedor_usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `condicao_pagamento_id` | `INT UNSIGNED` | opcional |
| `status` | `ENUM('rascunho','enviado','aprovado','recusado','expirado','convertido','cancelado')` | `NOT NULL DEFAULT 'rascunho'` |
| `subtotal` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `valor_desconto` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `valor_frete` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `outras_despesas` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `total` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `observacoes` | `TEXT` | opcional |
| `convertido_em` | `DATETIME` | opcional |
| `usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |

Chaves: FKs compostas para `filiais`, `clientes` e
`condicoes_pagamento`; `UNIQUE (empresa_id, numero)`, `UNIQUE (id, empresa_id)`;
índices `(empresa_id, cliente_id, data_orcamento)`,
`(empresa_id, status)`. Sem lixeira; descartado via `status='cancelado'`.
`expirado` pode ser atualizado por rotina/serviço quando `data_validade` passar
sem conversão.

### 12.2 `orcamento_itens`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `orcamento_id` | `INT UNSIGNED` | obrigatório |
| `produto_id` | `INT UNSIGNED` | obrigatório |
| `produto_codigo` / `produto_nome` / `unidade_sigla` | snapshots | obrigatórios |
| `quantidade` | `DECIMAL(15,4)` | `> 0` |
| `preco_unitario` | `DECIMAL(15,2)` | `> 0` |
| `valor_desconto` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `total` | `DECIMAL(15,2)` | `round(quantidade * preco_unitario, 2) - valor_desconto` |

Chaves: FKs compostas `(orcamento_id, empresa_id)` e
`(produto_id, empresa_id)`; índice `(empresa_id, produto_id)`. Timestamps
comuns; sem lixeira. Na conversão, os itens são copiados para `venda_itens`; o
orçamento não é apagado.

## 13. Vendas, pagamentos e devoluções

```mermaid
erDiagram
    EMPRESAS ||--o{ VENDAS : possui
    FILIAIS ||--o{ VENDAS : realiza
    DEPOSITOS ||--o{ VENDAS : saida
    CLIENTES ||--o{ VENDAS : compra
    ORCAMENTOS ||--o| VENDAS : origina
    CAIXAS ||--o{ VENDAS : sessao
    VENDAS ||--o{ VENDA_ITENS : possui
    VENDAS ||--o{ VENDA_PAGAMENTOS : recebe
    VENDAS ||--o{ VENDA_DEVOLUCOES : devolve
    VENDA_DEVOLUCOES ||--o{ VENDA_DEVOLUCAO_ITENS : possui
    VENDA_ITENS ||--o{ VENDA_DEVOLUCAO_ITENS : devolvido
    PRODUTOS ||--o{ VENDA_ITENS : produto
    FORMAS_PAGAMENTO ||--o{ VENDA_PAGAMENTOS : forma
    CONTAS_BANCARIAS ||--o{ VENDA_PAGAMENTOS : destino
```

### 13.1 `vendas`

Documento de venda concluída; preservado integralmente. Campos próprios:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `filial_id` | `INT UNSIGNED` | obrigatório |
| `deposito_id` | `INT UNSIGNED` | obrigatório; depósito de saída do estoque |
| `cliente_id` | `INT UNSIGNED` | opcional (venda sem identificação) |
| `orcamento_id` | `INT UNSIGNED` | opcional; no máximo uma venda por orçamento |
| `numero` | `INT UNSIGNED` | obrigatório; sequência `venda` |
| `data_venda` | `DATETIME` | obrigatório |
| `origem` | `ENUM('venda','pdv','orcamento')` | `NOT NULL DEFAULT 'venda'` |
| `vendedor_usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `caixa_id` | `INT UNSIGNED` | opcional; sessão de caixa do PDV |
| `condicao_pagamento_id` | `INT UNSIGNED` | opcional |
| `status` | `ENUM('rascunho','concluida','cancelada')` | `NOT NULL DEFAULT 'rascunho'` |
| `subtotal` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `valor_desconto` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `valor_frete` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `outras_despesas` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `total` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `observacoes` | `TEXT` | opcional |
| `usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`; criador) |
| `cancelada_em` | `DATETIME` | opcional |
| `cancelada_por_usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `motivo_cancelamento` | `VARCHAR(255)` | opcional |

Chaves: FKs compostas para `filiais`, `depositos`, `clientes`,
`orcamentos`, `caixas` e `condicoes_pagamento`; `UNIQUE (empresa_id, numero)`,
`UNIQUE (id, empresa_id)`, `UNIQUE (empresa_id, orcamento_id)` (múltiplos nulos
permitidos); índices `(empresa_id, cliente_id, data_venda)`,
`(empresa_id, status)`, `(empresa_id, filial_id)`, `(empresa_id, caixa_id)`.
Após `concluida`, a venda é imutável; correções via cancelamento/devolução e
estornos. `rascunho` é editável; não há exclusão física. Cancelamento gera
estornos de estoque e financeiros: parcelas em aberto são reduzidas/canceladas;
valores já baixados geram movimento de saída em `caixa_movimentos` ou
`conta_bancaria_movimentos` com `origem_tipo='venda_cancelamento'`.

### 13.2 `venda_itens`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `venda_id` | `INT UNSIGNED` | obrigatório |
| `produto_id` | `INT UNSIGNED` | obrigatório |
| `produto_codigo` / `produto_nome` / `unidade_sigla` | snapshots | obrigatórios |
| `quantidade` | `DECIMAL(15,4)` | `> 0` |
| `preco_unitario` | `DECIMAL(15,2)` | `> 0` |
| `valor_desconto` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `total` | `DECIMAL(15,2)` | `round(quantidade * preco_unitario, 2) - valor_desconto` |
| `custo_unitario` | `DECIMAL(15,4)` | opcional; custo médio no momento da conclusão (margem/histórico) |

Chaves: FKs compostas `(venda_id, empresa_id)` e
`(produto_id, empresa_id)`; `UNIQUE (id, empresa_id)` (para devoluções); índices
`(empresa_id, produto_id)`, `(venda_id)`. Timestamps comuns; sem lixeira.
Serviços (`controla_estoque=0`) não geram movimento de estoque.

### 13.3 `venda_pagamentos`

Registra as formas/valores de pagamento da venda (à vista ou a prazo).

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `venda_id` | `INT UNSIGNED` | obrigatório |
| `forma_pagamento_id` | `INT UNSIGNED` | obrigatório |
| `condicao_pagamento_id` | `INT UNSIGNED` | opcional; obrigatória quando `a_prazo=1` (serviço) |
| `caixa_id` | `INT UNSIGNED` | opcional; sessão de caixa que processou |
| `conta_bancaria_id` | `INT UNSIGNED` | opcional; destino bancário de formas eletrônicas |
| `valor` | `DECIMAL(15,2)` | obrigatório; `> 0` |
| `a_prazo` | `TINYINT(1)` | `NOT NULL DEFAULT 0` |
| `data_pagamento` | `DATETIME` | obrigatória quando `a_prazo=0`; nula quando a prazo |
| `status` | `ENUM('ativo','estornado')` | `NOT NULL DEFAULT 'ativo'` |
| `estornado_em` | `DATETIME` | opcional |
| `estornado_por_usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `observacao` | `VARCHAR(255)` | opcional |

Chaves: FKs compostas `(venda_id, empresa_id)`, `(forma_pagamento_id,
empresa_id)`, `(condicao_pagamento_id, empresa_id)`, `(caixa_id, empresa_id)`,
`(conta_bancaria_id, empresa_id)`; índices `(empresa_id, venda_id)`,
`(empresa_id, forma_pagamento_id)`, `(empresa_id, status)`. Regras:
`forma_pagamento.tipo='dinheiro'` e `a_prazo=0` geram `caixa_movimentos`
(`tipo='venda'`); formas eletrônicas imediatas com `conta_bancaria_id` geram
`conta_bancaria_movimentos` (`tipo='venda'`); linhas a prazo geram parcelas em
`contas_receber`; o estorno é registrado sem apagar a linha.

### 13.4 `venda_devolucoes`

Documento de devolução de venda (parcial ou total), sem exclusão física.
Campos próprios:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `venda_id` | `INT UNSIGNED` | obrigatório |
| `filial_id` | `INT UNSIGNED` | obrigatório |
| `deposito_id` | `INT UNSIGNED` | obrigatório; destino do estoque devolvido |
| `numero` | `INT UNSIGNED` | obrigatório; sequência `venda_devolucao` |
| `data_devolucao` | `DATETIME` | obrigatório |
| `motivo` | `VARCHAR(255)` | opcional |
| `valor_total` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `status` | `ENUM('rascunho','concluida','cancelada')` | `NOT NULL DEFAULT 'rascunho'` |
| `usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `observacoes` | `TEXT` | opcional |
| `cancelada_em` | `DATETIME` | opcional |
| `cancelada_por_usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `motivo_cancelamento` | `VARCHAR(255)` | opcional |

Chaves: FKs compostas para `vendas`, `filiais` e `depositos`;
`UNIQUE (empresa_id, numero)`, `UNIQUE (id, empresa_id)`; índices
`(empresa_id, venda_id)`, `(empresa_id, status)`. Concluída é imutável; o
cancelamento só é permitido em rascunho. Devolução concluída reduz/cancela
parcelas em aberto e, para valores já baixados, gera movimento de saída em
`caixa_movimentos` ou `conta_bancaria_movimentos` com
`origem_tipo='venda_devolucao'`; os detalhes operacionais ficam no Service de
Vendas/Financeiro.

### 13.5 `venda_devolucao_itens`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `devolucao_id` | `INT UNSIGNED` | obrigatório |
| `venda_item_id` | `INT UNSIGNED` | obrigatório |
| `produto_id` | `INT UNSIGNED` | obrigatório |
| `quantidade` | `DECIMAL(15,4)` | obrigatório; `> 0` |
| `valor_unitario` | `DECIMAL(15,2)` | obrigatório; `>= 0` (valor da venda) |
| `valor_total` | `DECIMAL(15,2)` | obrigatório; `round(quantidade * valor_unitario, 2)` |
| `reintegrar_estoque` | `TINYINT(1)` | `NOT NULL DEFAULT 1`; se `0`, não gera entrada de estoque (ex.: avaria) |

Chaves: FKs compostas `(devolucao_id, empresa_id)`,
`(venda_item_id, empresa_id)` e `(produto_id, empresa_id)`; índices
`(empresa_id, devolucao_id)`, `(empresa_id, venda_item_id)`. Timestamps comuns;
sem lixeira. Regra: soma das quantidades devolvidas por item não pode exceder a
quantidade vendida.

## 14. Financeiro — contas e baixas

```mermaid
erDiagram
    EMPRESAS ||--o{ CONTAS_RECEBER : possui
    CLIENTES ||--o{ CONTAS_RECEBER : deve
    VENDAS ||--o| CONTAS_RECEBER : origina
    CONTAS_RECEBER ||--o{ CONTAS_RECEBER_PARCELAS : divide
    EMPRESAS ||--o{ CONTAS_PAGAR : possui
    FORNECEDORES ||--o{ CONTAS_PAGAR : credor
    COMPRAS ||--o| CONTAS_PAGAR : origina
    CONTAS_PAGAR ||--o{ CONTAS_PAGAR_PARCELAS : divide
    FINANCEIRO_BAIXAS ||--o{ FINANCEIRO_BAIXA_ITENS : aloca
    FINANCEIRO_BAIXA_ITENS }o--o| CONTAS_RECEBER_PARCELAS : recebe
    FINANCEIRO_BAIXA_ITENS }o--o| CONTAS_PAGAR_PARCELAS : paga
    FORMAS_PAGAMENTO ||--o{ FINANCEIRO_BAIXAS : forma
    CONTAS_BANCARIAS ||--o{ FINANCEIRO_BAIXAS : destino
    CAIXAS ||--o{ FINANCEIRO_BAIXAS : destino
```

### 14.1 `contas_receber`

Título a receber (gerado por venda a prazo ou lançamento manual). Campos
próprios:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `filial_id` | `INT UNSIGNED` | obrigatório |
| `cliente_id` | `INT UNSIGNED` | obrigatório |
| `venda_id` | `INT UNSIGNED` | opcional; no máximo um título por venda |
| `financeiro_categoria_id` | `INT UNSIGNED` | opcional |
| `descricao` | `VARCHAR(255)` | obrigatória |
| `data_emissao` | `DATE` | obrigatória |
| `valor_total` | `DECIMAL(15,2)` | obrigatório; soma das parcelas |
| `valor_recebido` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0`; resumo mantido pelo serviço |
| `status` | `ENUM('aberta','parcialmente_recebida','recebida','cancelada')` | `NOT NULL DEFAULT 'aberta'` |
| `observacoes` | `TEXT` | opcional |

Chaves: FKs compostas para `filiais`, `clientes`, `vendas`,
`financeiro_categorias`; `UNIQUE (empresa_id, venda_id)` (múltiplos nulos
permitidos), `UNIQUE (id, empresa_id)`; índices `(empresa_id, cliente_id,
status)`, `(empresa_id, data_emissao)`. Sem lixeira; cancelamento via status.
`valor_recebido`/`status` são atualizados exclusivamente em transação com
`financeiro_baixas`/`financeiro_baixa_itens`; conferência por soma das parcelas.

### 14.2 `contas_receber_parcelas`

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `conta_receber_id` | `INT UNSIGNED` | obrigatório |
| `numero_parcela` | `SMALLINT UNSIGNED` | obrigatório; `>= 1` |
| `data_vencimento` | `DATE` | obrigatória |
| `valor` | `DECIMAL(15,2)` | obrigatório; `> 0` |
| `valor_recebido` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0`; resumo das baixas |
| `status` | `ENUM('aberta','parcialmente_recebida','recebida','cancelada')` | `NOT NULL DEFAULT 'aberta'` |

Chaves: FK composta `(conta_receber_id, empresa_id)`; `UNIQUE
(conta_receber_id, numero_parcela)`, `UNIQUE (id, empresa_id)`; índices
`(empresa_id, data_vencimento, status)`, `(empresa_id, status)`. Parcelas são
geradas conforme `condicoes_pagamento` (ou informadas no lançamento manual).

### 14.3 `contas_pagar`

Título a pagar (gerado por compra ou lançamento manual). Campos próprios:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `filial_id` | `INT UNSIGNED` | obrigatório |
| `fornecedor_id` | `INT UNSIGNED` | opcional; obrigatório quando `compra_id` preenchido (serviço) |
| `compra_id` | `INT UNSIGNED` | opcional; no máximo um título por compra |
| `financeiro_categoria_id` | `INT UNSIGNED` | opcional |
| `descricao` | `VARCHAR(255)` | obrigatória |
| `data_emissao` | `DATE` | obrigatória |
| `valor_total` | `DECIMAL(15,2)` | obrigatório; soma das parcelas |
| `valor_pago` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0`; resumo mantido pelo serviço |
| `status` | `ENUM('aberta','parcialmente_paga','paga','cancelada')` | `NOT NULL DEFAULT 'aberta'` |
| `observacoes` | `TEXT` | opcional |

Chaves: FKs compostas para `filiais`, `fornecedores`, `compras`,
`financeiro_categorias`; `UNIQUE (empresa_id, compra_id)` (múltiplos nulos
permitidos), `UNIQUE (id, empresa_id)`; índices `(empresa_id, fornecedor_id,
status)`, `(empresa_id, data_emissao)`. Regras de consistência iguais às de
`contas_receber`; em lançamento manual, `fornecedor_id` pode ser nulo e a
`descricao` identifica o favorecido.

### 14.4 `contas_pagar_parcelas`

Mesma estrutura de `contas_receber_parcelas`, com:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `conta_pagar_id` | `INT UNSIGNED` | obrigatório |
| `numero_parcela` | `SMALLINT UNSIGNED` | obrigatório |
| `data_vencimento` | `DATE` | obrigatória |
| `valor` | `DECIMAL(15,2)` | `> 0` |
| `valor_pago` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0`; resumo das baixas |
| `status` | `ENUM('aberta','parcialmente_paga','paga','cancelada')` | `NOT NULL DEFAULT 'aberta'` |

Chaves: FK composta `(conta_pagar_id, empresa_id)`; `UNIQUE
(conta_pagar_id, numero_parcela)`, `UNIQUE (id, empresa_id)`; índices
`(empresa_id, data_vencimento, status)`, `(empresa_id, status)`.

### 14.5 `financeiro_baixas`

Cabeçalho de recebimento ou pagamento que liquida uma ou mais parcelas. Campos
próprios:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `filial_id` | `INT UNSIGNED` | obrigatório |
| `numero` | `INT UNSIGNED` | obrigatório; sequência `baixa` |
| `tipo` | `ENUM('recebimento','pagamento')` | obrigatório |
| `data_baixa` | `DATETIME` | obrigatória |
| `valor_total` | `DECIMAL(15,2)` | obrigatório; soma dos itens |
| `forma_pagamento_id` | `INT UNSIGNED` | obrigatório |
| `conta_bancaria_id` | `INT UNSIGNED` | opcional |
| `caixa_id` | `INT UNSIGNED` | opcional |
| `observacao` | `TEXT` | opcional |
| `usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `status` | `ENUM('confirmada','estornada')` | `NOT NULL DEFAULT 'confirmada'` |
| `estornada_em` | `DATETIME` | opcional |
| `estornada_por_usuario_id` | `INT UNSIGNED` | FK → `usuarios.id` (`SET NULL`) |
| `motivo_estorno` | `VARCHAR(255)` | opcional |

Chaves: FKs compostas para `filiais`, `formas_pagamento`,
`contas_bancarias` e `caixas`; `UNIQUE (empresa_id, numero)`,
`UNIQUE (id, empresa_id)`; índices `(empresa_id, data_baixa, tipo)`,
`(empresa_id, status)`, `(empresa_id, conta_bancaria_id)`,
`(empresa_id, caixa_id)`. `conta_bancaria_id` e `caixa_id` são destinos
alternativos: uma baixa confirmada deve ter **exatamente um** deles preenchido
(para dinheiro, `caixa_id`; para banco, `conta_bancaria_id`). Baixa em dinheiro
gera `caixa_movimentos`; baixa bancária gera `conta_bancaria_movimentos`. Estorno
não apaga: marca `status`, preenche campos de estorno, reverte itens/resumos e
gera movimento inverso no caixa ou na conta bancária conforme o destino.

### 14.6 `financeiro_baixa_itens`

Alocação de uma baixa em uma parcela. Campos próprios:

| Campo | Tipo | Regra |
| --- | --- | --- |
| `empresa_id` | `INT UNSIGNED` | obrigatório |
| `baixa_id` | `INT UNSIGNED` | obrigatório |
| `conta_receber_parcela_id` | `INT UNSIGNED` | opcional |
| `conta_pagar_parcela_id` | `INT UNSIGNED` | opcional |
| `valor_principal` | `DECIMAL(15,2)` | obrigatório; `> 0`; reduz o saldo da parcela |
| `valor_juros` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `valor_multa` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `valor_desconto` | `DECIMAL(15,2)` | `NOT NULL DEFAULT 0` |
| `valor_total` | `DECIMAL(15,2)` | obrigatório; `principal + juros + multa - desconto` |
| `observacao` | `VARCHAR(255)` | opcional |

Chaves: FKs compostas `(baixa_id, empresa_id)`,
`(conta_receber_parcela_id, empresa_id)`,
`(conta_pagar_parcela_id, empresa_id)`; índices `(empresa_id, baixa_id)`,
`(empresa_id, conta_receber_parcela_id)`,
`(empresa_id, conta_pagar_parcela_id)`. Regra: exatamente uma das parcelas
preenchida e coerente com `financeiro_baixas.tipo`; `valor_principal` não pode
exceder o saldo da parcela. Só `cadastrado_em`; estorno pelo cabeçalho.

## 15. Integridade e regras transversais

1. **Isolamento**: toda consulta de negócio deve filtrar `empresa_id` (e
   `filial_id` quando a entidade for da filial). FKs compostas impedem
   referências cruzadas; o Service valida contexto do usuário.
2. **Saldos e ledger**: `estoque_saldos` e os resumos financeiros
   (`valor_recebido`, `valor_pago`, status) são atualizados somente em
   transação PDO com as tabelas de movimento/baixa; os ledgers são imutáveis.
3. **Documentos**: após conclusão, compras recebidas, vendas, devoluções e
   baixas não são editados nem apagados. Correções usam cancelamento/estorno
   com auditoria.
4. **Custo médio**: entradas recalculam o custo médio ponderado do
   produto/depósito; saídas usam o custo médio corrente; devoluções de venda
   usam o custo snapshot de `venda_itens.custo_unitario`.
5. **Numeração**: obtida em `empresa_sequencias` com bloqueio de linha e
   incremento na mesma transação do documento.
6. **Integridade financeira**: parcelas não podem receber/pagar acima do
   saldo; juros/multa/desconto ficam no item de baixa; a soma de
   `valor_principal` atualiza os resumos; estornos são compensatórios.
7. **LGPD**: dados de clientes/fornecedores são acessados pelo mínimo
   necessário, com finalidade registrada e auditoria; exclusão é lógica, e a
   exclusão permanente deve respeitar histórico e obrigações legais.
8. **Auditoria**: criação, alteração, cancelamento, estorno, baixa e
   movimentação relevante registram `antes`/`depois` sem expor dados sensíveis
   desnecessários; `empresa_id`/`filial_id` preenchidos no contexto.

## 16. Plano de migrations criado

Todas as migrations devem ser idempotentes quando possível e conter
permissions/vínculos do módulo conforme o padrão da `0018` (exceto a `0029`,
dedicada a papéis e permissões de relatórios). Os arquivos `0019`–`0030` foram
criados; `0019` e `0030` foram aplicadas seletivamente em 28/12/2026 e
`0020`–`0029` permanecem pendentes de aprovação.

| Migration | Conteúdo | Dependências |
| --- | --- | --- |
| `0019_nucleo_multiempresa.sql` | `empresas`, `filiais`, `depositos`, `usuario_empresas`, `usuario_filiais`, `empresa_configuracoes`, `empresa_sequencias`; colunas de contexto em `auditoria`/`logs_atividade`; seed da empresa/filial/depósito padrão e vínculo inicial de administradores; permissões de empresas/filiais/depósitos | — |
| `0020_escopo_empresa_cadastros.sql` | `empresa_id` em `produto_categorias`, `formas_pagamento`, `condicoes_pagamento` (backfill + `NOT NULL` + FKs/índices); `tipo` em formas; parâmetros de parcelamento em condições | `0019` |
| `0021_parceiros_comerciais.sql` | `clientes`, `cliente_enderecos`, `cliente_contatos`, `fornecedores`, `fornecedor_enderecos`, `fornecedor_contatos` + permissões | `0019` |
| `0022_produtos.sql` | `produtos`, `produto_imagens` + permissões | `0020` |
| `0023_estoque.sql` | `estoque_saldos`, `estoque_movimentacoes`, `estoque_transferencias`, `estoque_transferencia_itens` + permissões | `0022` |
| `0024_financeiro_base.sql` | `financeiro_categorias`, `contas_bancarias`, `conta_bancaria_movimentos` + permissões | `0019` |
| `0025_caixa.sql` | `caixas`, `caixa_movimentos` + permissões | `0019` |
| `0026_compras.sql` | `compras`, `compra_itens`, `compra_recebimentos`, `compra_recebimento_itens` + permissões | `0021`, `0022`, `0023` |
| `0027_orcamentos_vendas.sql` | `orcamentos`, `orcamento_itens`, `vendas`, `venda_itens`, `venda_pagamentos`, `venda_devolucoes`, `venda_devolucao_itens` + permissões | `0021`, `0022`, `0023`, `0024`, `0025` |
| `0028_financeiro_contas_baixas.sql` | `contas_receber`, `contas_receber_parcelas`, `contas_pagar`, `contas_pagar_parcelas`, `financeiro_baixas`, `financeiro_baixa_itens` + permissões | `0021`, `0024`, `0026`, `0027` |
| `0029_papeis_comerciais.sql` | permissões de `relatorios`, níveis comerciais propostos (`gerente`, `vendedor`, `estoquista`, `financeiro`) e vínculos de permissões | `0021`–`0028` |
| `0030_usuarios_permissoes_empresas.sql` | `usuario_permissoes`, permissões da Etapa 05, catálogo comercial e papéis comerciais | `0019` |

### 16.1 Backfill e compatibilidade

- A `0019` deve criar uma empresa padrão (ex.: “Empresa Principal”), uma
  filial matriz e um depósito padrão quando necessário para o ambiente atual; a
  nomenclatura pode ser ajustada na aprovação. Os usuários com níveis
  `super_administrador`/`administrador` existentes devem ser vinculados à
  empresa/filial padrão para não perderem acesso; os demais recebem acesso
  depois.
- A `0020` adiciona `empresa_id` inicialmente anulável, faz backfill com o id
  da empresa padrão e só então aplica `NOT NULL` e as FKs. Os cadastros da Fase
  3 estão vazios no ambiente local, mas o script deve funcionar com dados.
- `unidades` e `bancos` não recebem `empresa_id`; permanecem globais.
- As migrations devem ser validadas em banco limpo e em cópia do banco atual
  antes de produção, com backup prévio. Nenhuma execução deve ocorrer sem
  autorização.
- A `0019` não altera as tabelas de blog; a limpeza editorial continua fora
  desta etapa.

## 17. Permissões e papéis comerciais propostos

As permissões continuam no RBAC existente (`permissoes`, `nivel_permissoes`,
`usuario_niveis`) com slug `<modulo>_<acao>`. Proposta de módulos/ações:

| Módulo | Ações principais |
| --- | --- |
| `empresas`, `filiais`, `depositos` | `index`, `cadastrar`, `editar`, `detalhes`, `deletar` |
| `clientes`, `fornecedores`, `produtos` | `index`, `cadastrar`, `editar`, `detalhes`, `deletar` |
| `estoque` | `index`, `movimentar`, `transferir`, `ajustar` |
| `compras` | `index`, `cadastrar`, `editar`, `receber`, `cancelar`, `detalhes` |
| `orcamentos` | `index`, `cadastrar`, `editar`, `converter`, `cancelar`, `detalhes` |
| `vendas` | `index`, `cadastrar`, `cancelar`, `devolver`, `detalhes` |
| `caixas` | `index`, `abrir`, `fechar`, `movimentar`, `estornar` |
| `financeiro` | `index`, `categorias`, `contas_bancarias`, `movimentar`, `contas_receber`, `contas_pagar`, `baixar`, `estornar` |
| `relatorios` | `index`, `vendas`, `estoque`, `financeiro` |

Papéis sugeridos na `0029`: `gerente` (supervisão comercial), `vendedor`
(vendas/orçamentos/PDV/clientes), `estoquista` (produtos/estoque/compras) e
`financeiro` (caixa/financeiro/relatórios). O `super_administrador` mantém
acesso irrestrito; `administrador` recebe os novos módulos por padrão. O
detalhamento final de cada vínculo deve ser aprovado junto com a modelagem.

## 18. Pontos para aprovação

1. Escopo e nomes das 41 tabelas propostas, incluindo a separação entre
   clientes/fornecedores, `financeiro_baixa_itens` e
   `conta_bancaria_movimentos`.
2. Catálogos por empresa (`produto_categorias`, `formas_pagamento`,
   `condicoes_pagamento`, `financeiro_categorias`, `contas_bancarias`) versus
   globais (`unidades`, `bancos`).
3. Regras de acesso: vínculo obrigatório a empresa/filial, `acesso_todas_filiais`
   e tratamento do `super_administrador`.
4. Uso de `DATETIME` nas tabelas novas, `DECIMAL(15,2)`/`DECIMAL(15,4)` e
   política de sem saldo negativo por padrão.
5. Ciclo de documentos (sem exclusão física; cancelamento/estorno) e a
   integração financeira de vendas à vista, devoluções e compras: ledgers de
   caixa e banco, redução/cancelamento de parcelas em aberto e estornos/refunds
   pelos Services das etapas de Vendas/Financeiro.
6. Sequência `0019`–`0029`, empresa/filial/depósito padrão da `0019` e
   backfill da `0020`.
7. Papéis e permissões comerciais da `0029`.
