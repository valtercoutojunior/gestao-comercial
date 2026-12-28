# Regras de negócio

Este documento separa:

- **Regras já implementadas** no framework Bebel (estado atual do código);
- **Regras e domínios comerciais** que serão definidos e implementados nas
  próximas etapas (ainda **não implementados**).

> Situação atual: o Bebel foi instalado e documentado; a adaptação comercial
> ainda **não começou**. Nenhuma regra comercial abaixo deve ser considerada
> implementada.

## 1. Regras implementadas (framework Bebel)

### 1.1 Autenticação e conta

- Login por e-mail e senha; senha armazenada com hash do PHP
  (`Helpers::gerarSenha`/`verificarSenha`).
- Cadastro pode exigir verificação de e-mail por token
  (`token_validacao`/`email_verificado_em`).
- Recuperação de senha por token com expiração
  (`token_recuperacao`/`token_recuperacao_expira_em`).
- Usuário criado pelo seeder/instalador pode ser obrigado a trocar a senha no
  primeiro login (`precisa_trocar_senha`).
- Usuários possuem status `ativo`, `inativo` ou `bloqueado`.
- Tentativas de login são limitadas por `Throttle`.

### 1.2 RBAC (controle de acesso)

- Permissões são identificadas por **slug** (ex.: `usuarios_index`,
  `posts_cadastrar`) e agrupadas por `modulo`.
- Níveis de acesso vinculam permissões (`nivel_permissoes`); usuários vinculam
  níveis (`usuario_niveis`).
- O nível `super_administrador` tem acesso irrestrito
  (`UsuarioModel::isSuperAdmin()`).
- Acesso ao painel administrativo exige nível `administrador` (ou
  `super_administrador`); a equipe editorial inclui `editor`.
- Toda rota/ação administrativa deve validar permissão no controller
  (`Permissoes::temPermissao()`, `temNivel()`, `ehSuperAdmin()`) e refletir a
  permissão na interface Twig (`temPermissao()`).
- Níveis atuais semeados: `super_administrador`, `administrador`, `editor`,
  `autor`, `colaborador`, `assinante`. Níveis comerciais ainda não existem.

### 1.3 Fluxo editorial (blog — não é módulo comercial)

- Posts passam por status editoriais (`rascunho`, `pendente`, `em-revisao`,
  `aprovado`, `publicado`, `rejeitado`, `arquivado` etc., conforme
  `posts_status`).
- Por padrão o autor não aprova/rejeita o próprio post; o superadministrador
  pode ter exceção controlada por `POSTS_APROVACAO_PROPRIO_SUPERADMIN`, sempre
  auditada.
- Enquanto o post está na fila de revisão, o autor pode ser bloqueado de
  editá-lo (`POSTS_BLOQUEIO_EDICAO_NA_FILA`).
- Histórico de alterações e revisões são registrados
  (`historico_posts`, `historico_posts_eventos`, `post_revisoes`).

### 1.4 Exclusão lógica e lixeira

- Entidades administrativas relevantes (usuários, categorias, páginas, menus,
  agendas, notificações etc.) usam soft delete via `deletado_em`.
- A exclusão comum move para a lixeira; a exclusão permanente só é feita por
  ação explícita e registrada na auditoria.

### 1.5 Auditoria e logs

- Ações relevantes são registradas em `auditoria` (`evento`, `tabela`,
  `registro_id`, `antes`, `depois`, `usuario_id`, `ip`).
- Rotas administrativas são rastreadas automaticamente pelo hook
  `Auditoria::registrarHook()`.
- `logs_atividade` registra módulo, ação, entidade, resultado e detalhes;
  `AuditoriaService` grava sucessos, negações, erros e exceções.
- A auditoria não deve ser removida por usuários comuns; limpeza é
  administrativa (`LimpezaLogsController`).

### 1.6 Uploads

- Uploads passam por `App\Bibliotecas\Upload`, com validação de extensão,
  MIME e tamanho; imagens são redimensionadas/convertidas (ex.: avatar WebP
  320×320, até 3 MB).
- Diretórios de upload possuem `.htaccess` para bloquear execução de scripts.
- Arquivos enviados por usuários não são versionados no Git.

### 1.7 Agenda, notificações e contatos

- Agenda: compromissos com `usuario_id`, período (`data_inicio`/`data_fim`),
  status (`agendado`, `confirmado`, `concluido`, `cancelado`), soft delete e
  classificação visual Bootstrap.
  - Administradores veem os compromissos de todos; demais usuários veem os
    próprios (regras em `AgendaModel`).
- Notificações podem ser globais (`usuario_id` nulo) ou de um usuário; possuem
  tipo visual, ícone, URL, estado lido e soft delete.
- Contatos recebem mensagens do formulário público, com controle de lidas.

### 1.8 Configurações, menus e páginas

- Configurações são chave/valor agrupadas por `grupo`, com tipo e descrição.
- Menus e itens de menu são administráveis, com ordem, ícone, URL e lixeira.
- Páginas institucionais (ex.: Termos, Privacidade, Sobre) são conteúdos
  editáveis com slug, status e SEO.

### 1.9 Segurança e LGPD (regras permanentes)

- Toda requisição mutante exige CSRF válido (global em `rotas/web.php`).
- Consultas usam PDO com prepared statements; nunca concatenar entrada do
  usuário em SQL.
- Saídas em Twig são escapadas por padrão (autoescape).
- Credenciais ficam no `.env` e nunca são versionadas ou exibidas.
- Em produção: erros fora do navegador, HTTPS obrigatório, SMTP real.
- Dados pessoais (CPF, endereço, telefone, e-mail) devem ter finalidade
  explícita, acesso mínimo e registro de auditoria; futuros dados de clientes
  devem seguir a LGPD.

## 2. Módulos de blog herdados (não comerciais)

Não considerar como módulos comerciais:

- Posts, categorias, tags e mídias de posts;
- Comentários e favoritos;
- Newsletter;
- Carrosséis/banners;
- SEO de posts;
- Fluxo editorial de posts e revisões.

Esses módulos permanecem ativos até etapa autorizada de limpeza/desativação.
Não apagar antes de documentar finalidade e obter autorização.

## 3. Domínio comercial (a definir — não implementado)

As regras abaixo são apenas o escopo previsto para discussão nas próximas
etapas; **não há código, tabelas ou permissões comerciais no projeto ainda**.

### 3.1 Clientes

- Cadastro de pessoa física/jurídica com dados de contato, endereço,
  documentos e histórico de relacionamento.
- Possível distinção entre **cliente** e **usuário do sistema**: usuários do
  RBAC autenticam no painel; clientes são registros comerciais.
- Regras de crédito, limite, inadimplência e LGPD a definir.

### 3.2 Fornecedores

- Cadastro de fornecedores, contatos, prazos e histórico de compras.

### 3.3 Produtos e estoque

- Cadastro de produtos/serviços, categorias, preço de custo/venda, código/SKU,
  unidade, tributos (se aplicável) e imagens.
- Movimentações de estoque (entrada, saída, ajuste, devolução) com saldo
  atualizado e auditoria; alerta de estoque mínimo.

### 3.4 Vendas, orçamentos e pedidos

- Orçamento com itens, desconto, validade e conversão em venda.
- Venda com itens, forma de pagamento, status e baixa de estoque.
- Regras de cancelamento, estorno e numeração sequencial a definir.

### 3.5 Financeiro

- Contas a receber e a pagar, parcelamentos, baixas/pagamentos e fluxo de
  caixa.
- Formas de pagamento e conciliação; valores monetários tratados com precisão
  decimal (evitar float em cálculos críticos) — decisão formal a registrar.

### 3.6 Relatórios e dashboard

- Indicadores comerciais: vendas por período, ticket médio, produtos mais
  vendidos, estoque baixo, inadimplência, fluxo de caixa.
- Dashboard atual (KPIs de blog) será adaptado em etapa própria.

### 3.7 Papéis e permissões comerciais

- Novos níveis previstos (ex.: gerente, vendedor, estoquista, financeiro)
  serão definidos por migration/seeder em etapa autorizada, reutilizando o
  RBAC existente.

## 4. Regras de processo do projeto

- Desenvolver apenas a etapa solicitada e autorizada.
- Não alterar o banco de dados sem etapa específica e autorizada.
- Toda regra comercial implementada deve ser documentada aqui e coberta por
  testes.
- Toda decisão técnica relevante deve ser registrada em
  `docs/decisoes-tecnicas.md`.
