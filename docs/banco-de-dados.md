# Banco de dados

Documento descritivo do esquema atual do **Gestão Comercial** (herdado do
Bebel). **Nenhuma alteração de banco foi feita nesta etapa.** O esquema contém
apenas tabelas do framework/blog; ainda não existem tabelas comerciais.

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

As migrations são idempotentes quando possível (uso de `IF NOT EXISTS` e
verificações via `information_schema`). A `0017` insere notificações de
exemplo; revisar em etapa de limpeza/seed comercial.

## 5. Observações e legado

- A tabela `banners` foi substituída por `carousels` nas migrations iniciais;
  verificar em bancos antigos se resíduos de `banners` ainda existem.
- `DatabaseSetup` já possui `notificacoes`, `historico_posts_eventos`,
  `post_revisoes` e `menus`, que também aparecem em migrations; o baseline e os
  arquivos incrementais são idempotentes, mas qualquer nova alteração deve ser
  testada em banco limpo e em banco existente.
- `NivelAcessoModelOld.php` é código legado duplicado (não referenciado nas
  rotas atuais); documentar antes de remover.
- Não há tabelas comerciais (clientes, fornecedores, produtos, estoque, vendas,
  financeiro etc.).

## 6. Tabelas comerciais previstas (não criadas)

Sugestão de escopo para etapas futuras, sujeita a modelagem e autorização:

- `clientes`, `cliente_enderecos`, `cliente_contatos`;
- `fornecedores`;
- `produtos`, `produto_categorias`, `produto_imagens`;
- `estoque_movimentacoes` (entrada, saída, ajuste, devolução);
- `orcamentos`, `orcamento_itens`;
- `vendas`, `venda_itens`, `venda_pagamentos`;
- `formas_pagamento`;
- `contas_receber`, `contas_pagar` (e parcelas/baixas);
- novas permissões e níveis comerciais em `permissoes`/`niveis_acesso`.

Nenhuma dessas tabelas deve ser criada sem uma etapa específica e autorizada.
