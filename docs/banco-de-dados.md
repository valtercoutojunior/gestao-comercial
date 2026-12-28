# Banco de dados

Documento descritivo do esquema atual do **Gestão Comercial** (herdado do
Bebel). Além das tabelas do framework/blog, a Fase 3 criou os cadastros
básicos comerciais descritos na seção 6 (migration
`0018_cadastros_basicos.sql`).

A modelagem completa do domínio comercial (multiempresa, parceiros, produtos,
estoque, compras, vendas, caixa e financeiro) está proposta em `docs/DER.md` e
resumida na seção 7. As migrations `0019` (núcleo multiempresa) e `0030`
(usuários, permissões individuais e papéis comerciais) foram aplicadas no banco
local; `0021` e `0023`–`0029` permanecem pendentes. O módulo de produtos foi
complementado pela migration `0031`; o banco local contém as tabelas
`produtos`, `produto_imagens`, `produto_marcas` e `produto_preco_historico`.

## 1. Convenções gerais

- SGBD: MySQL 5.7+ ou MariaDB 10.3+.
- Engine InnoDB, charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- Chaves primárias `id INT UNSIGNED AUTO_INCREMENT`.
- Acesso exclusivamente via PDO com prepared statements (`App\Database\Conexao`)
  e models que estendem `App\Database\Model`.
- Timestamps usuais: `cadastrado_em`, `atualizado_em` e exclusão lógica
  `deletado_em` (quando aplicável).
- Configuração de conexão em `.env`: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`,
  `DB_PASS` (lidas em `app/configuracoes.php`).
- Baseline criado por `App\Database\DatabaseSetup` via
  `php migrations/executar.php --criar`; alterações incrementais em
  `migrations/arquivos/NNNN_descricao.sql` (nunca editar arquivo já aplicado).
- Tabela de controle: `migrations` (registra o baseline `0000` e cada arquivo
  `.sql` aplicado).
- Permissões são identificadas por `slug`; o módulo lógico fica em
  `permissoes.modulo`.

## 2. Inventário de tabelas atuais

### 2.1 Núcleo, autenticação e RBAC

| Tabela | Finalidade | Campos/relacionamentos principais |
|---|---|---|
| `usuarios` | Usuários do sistema (painel, site e autores) | `nome`, `email` (único), `senha` (hash), `telefone`, `cpf` (único opcional), `avatar`, `biografia`, endereço (`cep`, `endereco`, `numero`, `bairro`, `cidade`, `uf`, `complemento`), `observacao`, tokens de validação/recuperação, `email_verificado_em`, `ultimo_login`, `precisa_trocar_senha`, `status` (`ativo`/`inativo`/`bloqueado`), soft delete |
| `niveis_acesso` | Papéis/perfis do RBAC | `nome`, `slug` (único), `descricao`, soft delete |
| `permissoes` | Permissões por slug | `nome`, `slug` (único), `label_slug`, `modulo`, `descricao` |
| `nivel_permissoes` | Vínculo nível ↔ permissão | `nivel_id` → `niveis_acesso`, `permissao_id` → `permissoes` |
| `usuario_niveis` | Vínculo usuário ↔ nível | `usuario_id` → `usuarios`, `nivel_id` → `niveis_acesso` |

Níveis semeados atualmente: `super_administrador`, `administrador`, `editor`,
`autor`, `colaborador`, `assinante`.

### 2.2 Blog e fluxo editorial (não comerciais)

| Tabela | Finalidade |
|---|---|
| `categorias` | Categorias de posts (slug, status, soft delete) |
| `posts_status` | Status editoriais (slug, visível, `editorial`) |
| `posts` | Posts do blog; autor (`usuario_id`), status (`status_id`), SEO, contadores, campos do fluxo editorial (`aprovado_por`, `rejeitado_por`, `publicado_por`, `revisao_pendente`, `versao_publicada`, `arquivar_em`, soft delete) |
| `tags` | Tags de posts |
| `post_categoria` | Relação N:N posts ↔ categorias |
| `post_tags` | Relação N:N posts ↔ tags |
| `midias` | Arquivos de mídia (imagens, documentos) |
| `post_midias` | Relação N:N posts ↔ mídias |
| `seo` | Metadados de SEO por entidade |
| `comentarios` | Comentários de posts com respostas, moderação, curtidas, denúncias e soft delete |
| `favoritos` | Posts favoritados por usuários |
| `anexos` | Anexos vinculados a entidades |
| `historico_posts` | Versões/histórico de posts (`PostVersaoModel`) |
| `historico_posts_eventos` | Eventos do histórico/auditoria editorial (`HistoricoPostModel`) |
| `post_revisoes` | Revisões de conteúdo do fluxo editorial |

### 2.3 Conteúdo institucional e site

| Tabela | Finalidade |
|---|---|
| `paginas` | Páginas institucionais (slug, conteúdo, status, SEO, soft delete) |
| `configuracoes` | Chave/valor por `grupo` (`chave` única, `valor`, `tipo`, `descricao`, `autoload`) |
| `menus` | Menus do site/admin (slug, localização, ícone, status, soft delete) |
| `menus_itens` | Itens de menu com hierarquia (`parent_id`), URL, ordem, ícone, soft delete |
| `redes_sociais` | Links de redes sociais com ordem e soft delete |
| `carousels` | Banners/carrosséis da home (substituíram a antiga tabela `banners`), ordem, visibilidade e agendamento |
| `newsletter` | Inscritos na newsletter do blog |
| `contatos` | Mensagens do formulário de contato (`nome`, `email`, `telefone`, `assunto`, `mensagem`, `lido`) |

### 2.4 Operação administrativa

| Tabela | Finalidade |
|---|---|
| `logs_atividade` | Log de ações (`usuario_id`, `modulo`, `ip`, `navegador`, `acao`, `entidade`, `entidade_id`, `detalhes` JSON, `resultado`) |
| `auditoria` | Trilha de auditoria (`usuario_id`, `ip`, `evento`, `tabela`, `registro_id`, `antes` JSON, `depois` JSON) |
| `notificacoes` | Notificações globais ou por usuário (`usuario_id`, `criado_por_id`, `titulo`, `mensagem`, `tipo`, `icone`, `url`, `lido`, soft delete) |
| `agendas` | Compromissos (`usuario_id`, `titulo`, `descricao`, dados de cliente, `local`, `data_inicio`, `data_fim`, `dia_inteiro`, `status`, `classificacao`, `observacoes`, soft delete) |

## 3. Relacionamentos relevantes

- `usuario_niveis.usuario_id` → `usuarios.id`; `nivel_id` → `niveis_acesso.id`.
- `nivel_permissoes.nivel_id` → `niveis_acesso.id`; `permissao_id` →
  `permissoes.id`.
- `posts.usuario_id` → `usuarios.id`; `posts.status_id` → `posts_status.id`.
- `post_categoria` / `post_tags` ligam posts a categorias/tags.
- `comentarios.post_id` → `posts.id`; `usuario_id` → `usuarios.id`;
  `comentario_pai_id` → `comentarios.id`.
- `menus_itens.menu_id` → `menus.id`; `parent_id` → `menus_itens.id`.
- `agendas.usuario_id` → `usuarios.id` (`ON DELETE RESTRICT`).
- `notificacoes.usuario_id` / `criado_por_id` → `usuarios.id`
  (`ON DELETE SET NULL`).
- `auditoria.usuario_id` e `logs_atividade.usuario_id` → `usuarios.id`
  (`ON DELETE SET NULL`).

## 4. Migrations existentes

Arquivos em `migrations/arquivos/` (ordem aplicada):

- `0001`–`0004`: banners/carrosséis e visibilidade de carrosséis.
- `0005`: criação das tabelas de menus (`menus`, `menus_itens`).
- `0006`: campos de endereço em `usuarios`.
- `0007`: `arquivar_em` em `posts`.
- `0008`: otimização de índices de logs/auditoria.
- `0009`: permissões e configurações do site.
- `0010`: soft delete em `paginas`.
- `0011`: timestamps em `configuracoes`.
- `0012`: coluna `atualizado_em` em `contatos`, `auditoria` e `post_tags`.
- `0013`: normalização de CPF em `usuarios`.
- `0014`: fluxo editorial de posts (campos, histórico, revisões, módulo/resultado em logs).
- `0015`: status `aprovado`.
- `0016`: módulo de agenda (`agendas` + permissões).
- `0017`: módulo de notificações (`notificacoes` + permissões + registros iniciais).
- `0018`: cadastros básicos comerciais (`produto_categorias`, `unidades`,
  `formas_pagamento`, `condicoes_pagamento`, `bancos`) e 25 permissões
  vinculadas a `super_administrador` e `administrador` (aplicada no ambiente
  local).

As migrations são idempotentes quando possível (uso de `IF NOT EXISTS` e
verificações via `information_schema`). A `0017` insere notificações de
exemplo; revisar em etapa de limpeza/seed comercial. As migrations `0019`–`0030`
estão listadas na seção 7.3 e detalhadas em `docs/DER.md`; `0019` e `0030` já
foram aplicadas no ambiente local.

## 5. Observações e legado

- A tabela `banners` foi substituída por `carousels` nas migrations iniciais;
  verificar em bancos antigos se resíduos de `banners` ainda existem.
- `DatabaseSetup` já possui `notificacoes`, `historico_posts_eventos`,
  `post_revisoes` e `menus`, que também aparecem em migrations; o baseline e os
  arquivos incrementais são idempotentes, mas qualquer nova alteração deve ser
  testada em banco limpo e em banco existente.
- `NivelAcessoModelOld.php` é código legado duplicado (não referenciado nas
  rotas atuais); documentar antes de remover.
- Ainda não existem tabelas de clientes, fornecedores, produtos, estoque,
  compras, vendas, caixa, financeiro ou relatórios; essas tabelas estão apenas
  propostas em `docs/DER.md`.

## 6. Cadastros básicos comerciais (Fase 3 — criados)

Criados pela migration `0018_cadastros_basicos.sql` (aplicada no ambiente
local):

| Tabela | Campos principais | Observações |
| --- | --- | --- |
| `produto_categorias` | `nome`, `descricao`, `status` | Categorias do catálogo de produtos |
| `unidades` | `nome`, `sigla`, `descricao`, `status` | Sigla normalizada em maiúsculas na aplicação |
| `formas_pagamento` | `nome`, `descricao`, `status` | Formas de pagamento |
| `condicoes_pagamento` | `nome`, `descricao`, `status` | Condições de pagamento |
| `bancos` | `codigo` (opcional), `nome`, `descricao`, `status` | Código normalizado em maiúsculas |

Todas usam `id`, `cadastrado_em`, `atualizado_em` e `deletado_em` (soft delete),
com `status ENUM('ativa','inativa')` padrão `ativa` e índices em nome, status e
`deletado_em`. A unicidade de nome/sigla/código é validada na aplicação e ignora
registros com `deletado_em` preenchido (não há restrição `UNIQUE` no banco para
permitir recadastro após a lixeira — DT-024).

A migration também registra 25 permissões (5 por módulo, com slugs
`produto_categorias_*`, `unidades_*`, `formas_pagamento_*`,
`condicoes_pagamento_*` e `bancos_*`), vinculadas aos níveis
`super_administrador` e `administrador`.

A modelagem proposta ajusta três dessas tabelas na migration `0020`:
`produto_categorias`, `formas_pagamento` e `condicoes_pagamento` passam a ter
`empresa_id`; `formas_pagamento` recebe `tipo`; `condicoes_pagamento` recebe
parâmetros de parcelamento. `unidades` e `bancos` permanecem globais.

## 7. Modelo comercial proposto (não aplicado)

O dicionário completo de campos, tipos, PKs, FKs, índices, constraints e
diagramas está em `docs/DER.md`. Esta seção resume o escopo e a ordem de
implantação.

### 7.1 Estrutura multiempresa

- `empresas` é a raiz do tenant; `filiais` e `depositos` pertencem à empresa.
- `usuario_empresas` concede acesso à empresa e `usuario_filiais` restringe
  filiais (ou `acesso_todas_filiais=1`); `usuarios` e o RBAC continuam globais.
- `empresa_configuracoes` guarda parâmetros por empresa; `configuracoes`
  permanece global.
- `empresa_sequencias` controla a numeração sequencial de documentos por
  empresa.
- Tabelas comerciais usam `empresa_id` e FKs compostas `(id, empresa_id)` para
  impedir referências entre empresas.
- `auditoria` e `logs_atividade` recebem `empresa_id`/`filial_id` anuláveis
  para contexto e filtro por tenant.

### 7.2 Catálogo resumido das tabelas propostas

| Domínio | Tabelas propostas |
| --- | --- |
| Núcleo | `empresas`, `filiais`, `depositos`, `usuario_empresas`, `usuario_filiais`, `empresa_configuracoes`, `empresa_sequencias` |
| Parceiros | `clientes`, `cliente_enderecos`, `cliente_contatos`, `fornecedores`, `fornecedor_enderecos`, `fornecedor_contatos` |
| Produtos | `produtos`, `produto_imagens`, `produto_marcas`, `produto_preco_historico` |
| Estoque | `estoque_saldos`, `estoque_movimentacoes`, `estoque_transferencias`, `estoque_transferencia_itens` |
| Financeiro (base) | `financeiro_categorias`, `contas_bancarias`, `conta_bancaria_movimentos` |
| Caixa | `caixas`, `caixa_movimentos` |
| Compras | `compras`, `compra_itens`, `compra_recebimentos`, `compra_recebimento_itens` |
| Orçamentos/vendas | `orcamentos`, `orcamento_itens`, `vendas`, `venda_itens`, `venda_pagamentos`, `venda_devolucoes`, `venda_devolucao_itens` |
| Financeiro (contas/baixas) | `contas_receber`, `contas_receber_parcelas`, `contas_pagar`, `contas_pagar_parcelas`, `financeiro_baixas`, `financeiro_baixa_itens` |

Resumo das decisões: dinheiro em `DECIMAL(15,2)`, quantidades/custos unitários
em `DECIMAL(15,4)`, timestamps novos em `DATETIME`, cadastros com lixeira e
documentos/ledgers sem exclusão física (cancelamento/estorno), ledgers de caixa
e banco, custo médio ponderado por depósito e resumos financeiros mantidos em
transação com as baixas. As tabelas de `0019` e `0030` já existem no banco
local; as demais dependem de `0020`–`0029`.

### 7.3 Sequência de migrations proposta

| Migration | Conteúdo |
| --- | --- |
| `0019_nucleo_multiempresa.sql` | Núcleo multiempresa, contexto em auditoria/logs e seed da empresa/filial/depósito padrão |
| `0020_escopo_empresa_cadastros.sql` | `empresa_id` e novos campos nos cadastros da Fase 3, com backfill |
| `0021_parceiros_comerciais.sql` | Clientes, fornecedores, endereços e contatos |
| `0022_produtos.sql` | Produtos e imagens |
| `0031_produtos_completo.sql` | Subcategorias, marcas, promoção, miniaturas e histórico de preços |
| `0023_estoque.sql` | Saldos, movimentações e transferências |
| `0024_financeiro_base.sql` | Categorias financeiras, contas bancárias e movimentos bancários |
| `0025_caixa.sql` | Sessões de caixa e movimentos de dinheiro |
| `0026_compras.sql` | Compras, itens, recebimentos e itens de recebimento |
| `0027_orcamentos_vendas.sql` | Orçamentos, vendas, pagamentos e devoluções |
| `0028_financeiro_contas_baixas.sql` | Contas a receber/pagar, parcelas, baixas e itens |
| `0029_papeis_comerciais.sql` | Permissões de relatórios, níveis e vínculos de permissões comerciais propostos |
| `0030_usuarios_permissoes_empresas.sql` | `usuario_permissoes`, permissões da Etapa 05, catálogo comercial e papéis comerciais |

Cada migration de módulo deve registrar suas permissões no padrão da `0018`.
A `0019` vincula os administradores existentes à empresa/filial padrão para
preservar o acesso; a `0020` deve fazer backfill antes de aplicar `NOT NULL`.
As migrations `0019`, `0020`, `0022`, `0030` e `0031` foram aplicadas no banco
local. `0021` e `0023`–`0029` permanecem pendentes de aprovação explícita.
