# Arquitetura

Documento de referência da estrutura atual do projeto **Gestão Comercial**,
que utiliza o framework **Bebel** como fundação. Nesta fase o código ainda é o
Bebel original (blog + painel administrativo); a adaptação comercial ainda não
começou.

## 1. Visão geral

Aplicação PHP monolítica MVC, servida por Apache + `.htaccess` (ou servidor
embutido), com um único front controller (`index.php`) e rotas definidas em
`rotas/web.php`.

Fluxo de uma requisição:

1. `index.php` carrega `vendor/autoload.php` (PSR-4 `App\` → `app/`) e
   `app/configuracoes.php` (constantes lidas do `.env`).
2. Configura erros, handler global (`ErroHandler`) e headers de segurança;
   redireciona para HTTPS em produção.
3. Se o sistema não estiver instalado (`.env` + `storage/instalacao.json`),
   executa o assistente (`Instalador::executar()`).
4. Carrega `rotas/web.php`:
   - aplica a proteção CSRF global para POST/PUT/PATCH/DELETE;
   - registra rotas do site, do painel do usuário e do admin;
   - registra o hook de auditoria (`Auditoria::registrarHook()`);
   - executa `Rota::start()`.
5. `bebel/router` instancia o controller via `ClassLoaderLaravel`, que injeta
   `Request` e `BaseRequest` automaticamente nos métodos.
6. O controller interage com Models/Services/Requests e renderiza Twig via
   `App\Suporte\Template`, ou responde JSON/redirect.

## 2. Estrutura de diretórios

```text
index.php              Front controller
rotas/web.php          Definição de rotas (site, painel, admin, instalador)
app/
  Bibliotecas/         Upload (imagens/arquivos) e ViaCep (CEP)
  Controllers/         SiteController, PainelController, UsuarioController, AgendaController
  Controllers/Admin/   Controllers do painel administrativo
  Core/                Sessão, CSRF, Rota, Request, Controller, Container,
                       Permissoes, Mensagem, Email, Throttle, ErroHandler,
                       Helpers, Auditoria, Instalador/Instalacao
  Database/            Conexao, Model, Relacao, Attribute, Paginador, Traits,
                       DatabaseSetup (tabelas), DatabaseSeeder (dados)
  Models/              Modelos PDO (Usuario, Post, Categoria, Agenda, etc.)
  Requests/            Validação de formulários (BaseRequest)
  Services/            Regras de negócio (PostService, FluxoEditorialService,
                       AuditoriaService, CarouselService, InstaladorService, LimpezaLogsService)
  Suporte/             Template (Twig), ResultadoOperacao, FiltroListagem, Ator
configuracoes.php      Constantes do sistema a partir do .env
templates/
  admin/               Layout e views do painel + assets
  site/                Views públicas + assets
  assets/              CSS/JS/imagens compartilhados e Summernote
  setup/               Assistente de instalação
migrations/            Executor CLI e arquivos SQL numerados
scripts/               Seeder, backup.bat, restaurar.bat
storage/               Logs, throttle, backups, estado da instalação (protegido)
uploads/               Uploads protegidos por .htaccess
tests/                 PHPUnit (TestCase + Unidade + FluxoEditorial)
docs/                  Documentação do projeto
```

## 3. Camadas e responsabilidades

### Núcleo (`app/Core`)

- `Rota`, `Request`, `Controller`: roteamento, acesso à requisição e respostas
  (`redirecionar`, `json`, `abortar`, leitura de entrada com `apenas()`).
- `Sessao`, `Csrf`, `Throttle`: sessão, token CSRF, limitação de tentativas.
- `Permissoes`: verificação de permissão por slug/nível e papéis especiais.
- `Mensagem`, `FormErros`, `Helpers`: flash, erros de validação, utilidades
  (CPF, telefone, slug, URL, datas, moeda).
- `Email`: envio via PHPMailer (SMTP ou `mail`), com templates Twig.
- `Auditoria`: registro de ações e captura automática das rotas do admin.
- `ErroHandler`: exceções/erros com log em `storage/logs/erros.log`.
- `Instalador`/`Instalacao`: assistente web `/setup`, gravação do `.env` e
  controle de instalação.
- `ClassLoaderLaravel`: apenas o nome; é o loader de DI do `bebel/router`.

### Persistência (`app/Database`)

- `Conexao`: PDO singleton com prepared statements.
- `Model`: modelos ativos com casts, preenchimento em massa, query builder
  (`where`, `join`, `orderBy`, paginação etc.), traits (`TemSlug`,
  `NormalizaTexto`) e relacionamentos via `Relacao`.
- `DatabaseSetup`: cria banco e tabelas do baseline (usado por
  `migrations/executar.php --criar`).
- `DatabaseSeeder`: permissões, níveis, menus, configurações, páginas e dados
  demo (modo produção cria apenas o essencial + superadmin).

### Domínio (`app/Models`, `app/Requests`, `app/Services`)

- Models espelham as tabelas atuais e concentram consultas e regras de
  persistência.
- Requests validam entrada dos formulários antes de chegar ao Model.
- Services concentram regras de negócio mais complexas (fluxo editorial,
  auditoria, carousel, instalação, limpeza de logs).

### Apresentação (`templates`, assets)

- Twig 4 com helpers globais (`temPermissao`, `csrf_field`, `url`, `old`,
  `erro`, formatação de datas/moeda etc.).
- Layout admin com Bootstrap 5.3.8 local, Bootstrap Icons, Font Awesome 6.5
  (CDN), Chart.js 4.4.1 (CDN) e Summernote local.
- Layout do site com Bootstrap 5.3.8 local e assets próprios.

## 4. Componentes existentes

| Componente | Local | Finalidade | Reutilização comercial |
|---|---|---|---|
| Autenticação | `Admin/LoginController`, `RegistroController`, `RecuperarSenhaController`, `LoginModel`, `Sessao`, `Throttle` | Login, cadastro, verificação de e-mail, recuperação de senha | Reutilizar integralmente |
| RBAC | `Permissoes`, `NivelAcessoModel`, `PermissaoModel`, `UsuarioModel` | Níveis, permissões por slug, vínculo usuário-nível | Reutilizar; papéis comerciais serão definidos em etapa própria |
| Usuários e perfil | `Admin/UsuarioController`, `PerfilController`, `PainelController` | CRUD de usuários, avatar, perfil, endereço, senha | Reutilizar (clientes serão entidade separada) |
| Upload e CEP | `Bibliotecas/Upload`, `Bibliotecas/ViaCep` | Imagens/arquivos com validação e WebP; busca de CEP | Reutilizar em produtos, clientes e documentos |
| Auditoria e logs | `Auditoria`, `AuditoriaService`, `LogAtividadeModel`, `AuditoriaModel`, `Admin/AtividadeController`, `LimpezaLogsController` | Trilha de ações, exportação CSV, limpeza | Reutilizar e estender aos módulos comerciais |
| Notificações | `NotificacaoModel`, `Admin/NotificacaoController`, topbar | Avisos por usuário/sistema | Reutilizar (ex.: estoque baixo, contas vencendo) |
| Agenda | `AgendaModel`, `AgendaController` (site/admin) | Compromissos com FullCalendar, visibilidade por usuário | Adaptar como agenda comercial |
| Contatos | `ContatoModel`, `Admin/ContatoController` | Mensagens do formulário do site | Adaptar como atendimento/CRM ou manter |
| Menus | `MenuModel`, `MenuItemModel`, `Admin/MenuController` | Menus dinâmicos do admin | Reutilizar; atualizar itens para módulos comerciais |
| Configurações | `ConfiguracaoModel`, `Admin/ConfiguracaoController` | Chaves de configuração agrupadas | Reutilizar para dados da empresa/loja |
| Páginas e redes sociais | `PaginaModel`, `RedeSocialModel` | Conteúdo institucional e links | Avaliar manutenção (institucional) |
| Site/painel público | `SiteController`, `PainelController`, views `site/` | Home, posts, categorias, busca, perfil do assinante | Adaptar/reduzir para portal comercial |
| Dashboard | `Admin/DashboardController`, `dashboard/index.html`, JS com Chart.js | KPIs e gráficos do blog | Adaptar para indicadores comerciais |
| Instalador | `Instalador`, `Instalacao`, `Admin/InstalacaoController`, `templates/setup` | `/setup`, migrações pelo painel | Reutilizar; ajustar identidade padrão |
| Testes | `tests/TestCase.php`, suítes `Unidade` e `Fluxo Editorial` | Base PHPUnit com limpeza de dados | Reutilizar base; criar suítes comerciais |

## 5. Módulos atuais do Bebel

- **Blog/site:** posts, categorias, tags, comentários, mídias, SEO, busca,
  páginas institucionais, newsletter, carrosséis/banners, redes sociais.
- **Painel editorial:** fluxo editorial (rascunho → revisão → aprovado →
  publicado), histórico e revisões de posts, fila de revisões.
- **Painel usuário:** perfil, avatar, artigos do próprio usuário, agenda.
- **Administração:** usuários, níveis/permissões, auditoria, log de atividade,
  configurações, menus, contatos, notificações, agenda, limpeza de logs,
  instalador/migrações.

**Atenção:** posts, comentários, newsletter e carrosséis/banners são módulos
de blog herdados do Bebel e **não são módulos comerciais**. Devem ser mantidos
até uma etapa autorizada de limpeza/desativação.

## 6. Extensão para o domínio comercial

Ao criar novos módulos, seguir o mesmo padrão:

1. Migration numerada em `migrations/arquivos/` (somente em etapa autorizada).
2. Model em `app/Models` estendendo `App\Database\Model`.
3. Request de validação em `app/Requests`.
4. Service em `app/Services` para regras de negócio.
5. Controller em `app/Controllers/Admin` com verificação de permissão.
6. Rotas em `rotas/web.php` dentro do grupo `Admin`.
7. Views em `templates/admin/views/<modulo>/`.
8. Permissões registradas em `permissoes`/`nivel_permissoes`.
9. Testes em `tests/` e atualização da documentação.

## 7. Dependências e assets

- Composer: `bebel/router` (dev-main), `twig/twig` (4.x-dev),
  `phpmailer/phpmailer` (dev-master), `phpunit/phpunit` 11.5.50.
- Bootstrap 5.3.8 local em `templates/admin/assets/libs/bootstrap5` e
  `templates/site/assets/libs/bootstrap5`.
- Font Awesome, Bootstrap Icons e Chart.js são carregados por CDN nos layouts
  do admin (dependência de internet; avaliação de assets locais está registrada
  em `docs/decisoes-tecnicas.md`).

## 8. Mapeamento para a transformação comercial (Etapa 03)

Esta seção registra a análise de separação entre o **núcleo técnico** do Bebel
e as **funcionalidades editoriais/blog**, para orientar a adaptação comercial.
Nada foi removido ou implementado nesta etapa.

### 8.1 Núcleo técnico (preservar)

Componentes independentes de blog, que devem ser mantidos:

- `app/Core/*`: roteamento, request, controller base, sessão, CSRF, throttle,
  permissões/RBAC, mensagens, erros de formulário, helpers, e-mail, auditoria,
  erro handler, container e instalador.
- `app/Database/Conexao.php`, `Model.php`, `Relacao.php`, `Attribute.php`,
  `Paginador.php`, `Traits/*`, `MassAssignmentException.php`,
  `ProgressoInterface.php`.
- `app/Bibliotecas/Upload.php` e `ViaCep.php`.
- `app/Suporte/Template.php`, `ResultadoOperacao.php`, `FiltroListagem.php`.
  `Ator.php` é um contexto de autorização reutilizável, embora hoje só seja
  usado pelo fluxo editorial.
- `app/Models`: `UsuarioModel`, `NivelAcessoModel`, `PermissaoModel`,
  `ConfiguracaoModel`, `MenuModel`, `MenuItemModel`, `NotificacaoModel`,
  `AuditoriaModel`, `LogAtividadeModel`, `LoginModel`, `RegistroModel`,
  `RecuperarSenhaModel`, `AgendaModel` (adaptável).
- `app/Requests`: `BaseRequest`, `UsuarioRequest`, `SenhaRequest`,
  `PerfilRequest`, `PerfilPainelRequest`, `SenhaPainelRequest`,
  `ConfiguracaoRequest`, `MenuRequest`, `MenuItemRequest`,
  `NivelAcessoRequest`, `PermissaoRequest`, `NotificacaoRequest`,
  `AgendaRequest`, `AgendaAdminRequest`, `EnderecoPainelRequest`.
- `app/Services`: `AuditoriaService`, `InstaladorService`,
  `LimpezaLogsService`.
- `app/Controllers/Admin`: `AdminController` (adaptar autorização),
  `LoginController`, `RegistroController`, `RecuperarSenhaController`,
  `PerfilController`, `UsuarioController`, `NivelAcessoController`,
  `PermissaoController`, `AuditoriaController`, `AtividadeController`,
  `LimpezaLogsController`, `ConfiguracaoController`, `MenuController`,
  `NotificacaoController`, `InstalacaoController`, `AgendaController`
  (adaptável), `ContatoController` (avaliar/adaptar).
- `app/Controllers/UsuarioController.php` (usuário logado/estado da sessão).
- `migrations/executar.php`, `scripts/backup.bat`, `scripts/restaurar.bat`,
  `scripts/seeder.php` (estrutura preservada; conteúdo editorial do seeder
  precisa ser separado em etapa futura).
- Layout admin/base, componentes de acessibilidade e assets locais Bootstrap.
- `tests/TestCase.php` e testes de unidade não editoriais.

### 8.2 Funcionalidades editoriais/blog (preservar até autorização de limpeza)

- **Controllers:** `SiteController`, `PainelController`,
  `Admin/PostController`, `Admin/RevisaoPostController`,
  `Admin/PostTagController`, `Admin/TagController`,
  `Admin/CategoriaController`, `Admin/CarouselController`,
  `Admin/PaginaController`, `Admin/RedeSocialController`,
  `Admin/DashboardController` (KPIs de blog).
- **Models:** `PostModel`, `PostStatusModel`, `PostTagModel`,
  `PostRevisaoModel`, `PostVersaoModel`, `HistoricoPostModel`,
  `CategoriaModel`, `TagModel`, `CarouselModel`, `PaginaModel`,
  `RedeSocialModel`.
- **Requests:** `PostRequest`, `PostPainelRequest`, `PostTagRequest`,
  `TagRequest`, `CategoriaRequest`, `CarouselRequest`, `PaginaRequest`,
  `RedeSocialRequest`.
- **Services:** `FluxoEditorialService`; `PostService` e `CarouselService`
  estão definidos mas **sem referências** no código atual (candidatos a
  remoção futura após confirmação).
- **Views:** `templates/site/**` (site/blog e painel do assinante),
  `templates/admin/views/posts`, `posts_status`, `post_tags`, `tags`,
  `categorias`, `carousels`, `revisoes`, `paginas`, `redes_sociais`.
- **Testes:** suíte `Fluxo Editorial` e `tests/Unidade/PostStatusModelTest.php`.
- **Arquivo legado:** `app/Models/NivelAcessoModelOld.php`.

### 8.3 Dependências entre arquivos (matriz resumida)

| Origem | Depende de | Impacto na transformação |
|---|---|---|
| `AdminController` | `Permissoes::ehEquipeEditorial()` (admin/superadmin/editor) | Bloqueia papéis comerciais (vendedor, estoquista, financeiro); autorização deve ser adaptada |
| `SiteController` | `PostModel`, `CategoriaModel`, `CarouselModel`, `PaginaModel`, `RedeSocialModel`, `MenuModel`, `ConfiguracaoModel`, `ContatoModel`, `NotificacaoModel` | Precisa ser reescrito/reduzido antes de remover modelos de blog |
| `PainelController` | `PostModel`, `PostStatusModel`, `PostTagModel`, `TagModel`, `FluxoEditorialService` | Painel público do assinante é editorial; decidir manter/remover na limpeza |
| `Admin/DashboardController` | `PostModel`, `CategoriaModel`, `TagModel`, `UsuarioModel` + JS `BLOG_DASHBOARD` | Dashboard comercial deve substituir as consultas antes de remover blog |
| `Admin/PostController`, `RevisaoPostController` | Models de posts/tags/revisões + `FluxoEditorialService` + `Ator` | Bloco editorial acoplado; remover junto |
| `FluxoEditorialService` | `PostModel`, `PostStatusModel`, `PostRevisaoModel`, `HistoricoPostModel`, `PostVersaoModel` | Dependência exclusiva de blog |
| `PostRequest` / `PostPainelRequest` | `FluxoEditorialService` (transições/constantes) | Remover junto com o fluxo editorial |
| `PostModel` / `TagModel` / `CategoriaModel` | Relações mútuas e `Relacao` | Cadeia de dependência de blog |
| `Admin/CategoriaController`, `TagController`, `PostTagController` | Models de blog + views próprias | Bloco editorial |
| `Admin/CarouselController`, `PaginaController`, `RedeSocialController` | Models de conteúdo do site/blog | Avaliar se páginas/redes sociais permanecem como conteúdo institucional |
| `Admin/ContatoController` | `ContatoModel` + views de contato | Pode virar atendimento/CRM ou ser desativado |
| `Admin/AgendaController` e `AgendaController` (site) | `AgendaModel`, `UsuarioModel` | Reutilizar/adaptar como agenda comercial |
| `ConfiguracaoModel::GRUPOS` | Grupos `geral`, `rodape`, `contato`, `sistema`, `seo` (textos de blog) | Adaptar grupos para empresa/sistema/fiscal/impressão |
| `DatabaseSetup` | Cria tabelas de blog, RBAC, site e operacionais | Baseline preservado; novas tabelas só por migrations autorizadas |
| `DatabaseSeeder` | Trunca e popula tabelas de blog, RBAC, menus, configurações e site | Produção hoje ainda semeia `posts_status`, menus de blog, páginas e redes sociais |
| `migrations/0014`, `0015` | Fluxo editorial e permissões de posts | Preservar até limpeza; não editar aplicadas |
| `templates/admin/views/_fragmentos/sidebar.html` | Permissões e URLs de posts/blog/menus/páginas/contatos | Nova navegação comercial por área |
| `rotas/web.php` | Rotas de site, painel e admin (blog, editorial, RBAC, operação) | Novos módulos entram no grupo `Admin`; rotas de blog saem só na limpeza |
| `tests/FluxoEditorial/*` | Models/serviço editorial e banco real | Serão removidos/substituídos apenas na etapa de limpeza do blog |

### 8.4 Tabelas exclusivas do blog × compartilhadas

**Exclusivas do blog/editorial** (não usar em módulos comerciais):

- `categorias`, `posts_status`, `posts`, `tags`, `post_categoria`,
  `post_tags`, `midias`, `post_midias`, `seo`, `comentarios`, `favoritos`,
  `anexos`, `historico_posts`, `historico_posts_eventos`, `post_revisoes`.
- `carousels`, `newsletter` (conteúdo de blog/site).
- `paginas`, `redes_sociais` (institucional do blog; avaliar manutenção).

**Compartilhadas / adaptáveis:**

- `usuarios`, `niveis_acesso`, `permissoes`, `nivel_permissoes`,
  `usuario_niveis` (RBAC reutilizado; novos níveis/permissões comerciais).
- `configuracoes` (chave/valor; grupos serão adaptados).
- `menus`, `menus_itens` (navegação; itens de blog serão substituídos).
- `notificacoes`, `auditoria`, `logs_atividade` (genéricos).
- `agendas` (já possui campos de cliente; adaptável).
- `contatos` (mensagens do site; adaptável ou arquivável).
- `migrations` (controle técnico).

Detalhamento completo em `docs/banco-de-dados.md`.

### 8.5 Componentes reutilizáveis

- Autenticação/sessão/throttle/CSRF e RBAC por slug.
- CRUD de usuários, níveis, permissões, perfil/avatar, configurações, menus,
  notificações, auditoria, log de atividade, limpeza de logs e instalador.
- `Upload` (com GD/WebP) e `ViaCep` para cadastros comerciais.
- `Model`/`Relacao`/`Paginador`, `FiltroListagem`, `ResultadoOperacao`,
  `Template` Twig. Não há cadastro genérico de categorias: categorias de
  produtos serão criadas em módulo comercial próprio.
- Backup/restauração (`scripts/*.bat`) e executor de migrations.
- Base de testes (`tests/TestCase.php`).
- `AgendaModel`/`ContatoModel`/`NotificacaoModel` como base de módulos
  correlatos.

## 9. Nova organização funcional comercial (proposta)

A navegação e a organização de permissões/views/modelos/controllers serão
agrupadas nas 13 áreas solicitadas:

| Área funcional | Escopo | Base existente | Principais artefatos novos/adaptados | Dependências |
|---|---|---|---|---|
| **Administrativo** | Dashboard comercial, usuários, níveis/permissões, auditoria, logs, notificações, agenda, perfil, instalação | `AdminController`, `UsuarioController`, `NivelAcessoController`, `PermissaoController`, `AuditoriaController`, `AtividadeController`, `NotificacaoController`, `AgendaController`, `PerfilController`, `InstalacaoController` | Adaptar `AdminController` (autorização) e dashboard; nova sidebar | RBAC, usuários |
| **Cadastros** | Tabelas auxiliares: categorias de produtos, unidades, formas/condições de pagamento, bancos, naturezas financeiras | Nenhum diretamente; padrão CRUD do Bebel | Controllers/Models/Requests/views próprios + migrations | Nenhuma (base para Produtos/Financeiro) |
| **Produtos** | Produtos/serviços, categorias, SKU/código, preços, imagens, tributos (a definir) | `Upload`, CRUD padrão, `CategoriaModel` apenas como referência de padrão | Estrutura própria de produtos (não reutilizar tabela de categorias do blog) | Cadastros, Upload |
| **Clientes** | Clientes PF/PJ, endereços, contatos, histórico, limite/crédito (a definir) | `Upload` (documentos), `Logradouro`/UF de usuários como referência | Estrutura própria; cliente ≠ usuário do sistema | LGPD, Cadastros |
| **Fornecedores** | Fornecedores PF/PJ, contatos, prazos, histórico | Padrão CRUD/RBAC/auditoria | Estrutura própria | Cadastros |
| **Estoque** | Saldos, movimentações (entrada/saída/ajuste/devolução), estoque mínimo, alertas | `NotificacaoModel`, `Auditoria`, `Upload` (opcional) | Movimentações + saldo consistente; integração com compras/vendas | Produtos |
| **Compras** | Pedidos de compra, itens, recebimento, entrada de estoque, contas a pagar | Padrão CRUD, auditoria | Estrutura própria; integração com Estoque/Financeiro | Fornecedores, Produtos, Estoque, Financeiro |
| **PDV** | Venda rápida: busca de produtos, carrinho, cliente opcional, pagamento, baixa de estoque, caixa | Sessão/CSRF/RBAC, JS vanilla | Controller/Service/view específicos de PDV | Produtos, Estoque, Vendas, Caixa |
| **Vendas** | Orçamentos, pedidos/vendas, itens, descontos, pagamentos, status, cancelamento/devolução | `NotificacaoModel`, auditoria | Estrutura própria (orçamento → venda) | Clientes, Produtos, Estoque, Caixa, Financeiro |
| **Caixa** | Abertura/fechamento, sangria/suprimento, recebimentos, conferência | Auditoria/RBAC | Estrutura própria; movimentos do PDV/vendas | Vendas, Financeiro |
| **Financeiro** | Contas a receber/pagar, parcelas, baixas, formas de pagamento, fluxo de caixa | `Auditoria`, `NotificacaoModel`, `ConfiguracaoModel` | Estrutura própria; precisão decimal | Vendas, Compras, Caixa, Cadastros |
| **Relatórios** | Vendas, estoque, clientes, fornecedores, financeiro, exportações CSV, gráficos | Chart.js (CDN), padrão de exportação CSV de auditoria/logs | Consultas/relatórios dedicados | Todos os módulos de dados |
| **Configurações** | Empresa, sistema, e-mail/SMTP, fiscal (a definir), impressão, backup/restauração, limpeza de logs, instalação | `ConfiguracaoModel`, `Admin/ConfiguracaoController`, `InstalacaoController`, `LimpezaLogsController`, scripts `.bat` | Adaptar `GRUPOS` e textos; novos grupos comerciais | Administrativo |

Convenções propostas para os novos módulos (a implementar em etapas
autorizadas):

- Permissões: `<modulo>_<acao>` (ex.: `clientes_index`, `vendas_cadastrar`),
  com `permissoes.modulo` igual ao nome da área/módulo.
- URLs administrativas: manter as URLs atuais dos módulos reutilizados e usar
  prefixos novos (`/admin/clientes`, `/admin/produtos`, `/admin/vendas`,
  `/admin/pdv`, `/admin/caixa`, `/admin/financeiro`, `/admin/relatorios`,
  `/admin/cadastros`, `/admin/compras`, `/admin/estoque`,
  `/admin/fornecedores`) para os novos.
- Views em `templates/admin/views/<modulo>/`; Models/Requests/Services mantêm
  os namespaces atuais (`App\Models`, `App\Requests`, `App\Services`).
- Menu lateral reorganizado por área funcional, condicionado a
  `temPermissao()`.
- Cálculos monetários e de estoque em Services, com transações PDO quando
  houver mais de uma tabela envolvida.

## 10. Destino dos módulos atuais

| Módulo atual | Destino proposto | Observação |
|---|---|---|
| Autenticação, usuários, perfil, níveis, permissões | **Manter** | Base do RBAC e do Administrativo |
| Auditoria, log de atividade, limpeza de logs, notificações | **Manter** | Reutilizar nos módulos comerciais |
| Configurações, menus, instalador | **Adaptar** | Configurações da empresa, menus comerciais, identidade |
| Agenda (admin/site) | **Adaptar** | Agenda comercial/compromissos |
| Contatos | **Adaptar ou arquivar** | Definir se vira atendimento/CRM ou sai com o site |
| Upload/ViaCep | **Manter** | Reutilizar em produtos/clientes/fornecedores |
| Dashboard | **Adaptar** | KPIs comerciais; hoje depende de Posts/Categorias/Tags |
| Site público (`SiteController`, views `site/`) | **Adaptar** | Definir landing/login ou desativar conteúdo de blog |
| Painel do assinante (`PainelController`) | **Adaptar ou remover** | Hoje é editorial (posts do usuário) |
| Posts, status, revisões, tags, categorias, post_tags | **Remover futuramente** | Após nova base comercial e autorização expressa |
| Comentários, favoritos, mídias de posts, SEO, anexos | **Remover futuramente (tabelas/rotas)** | Sem models/controllers dedicados hoje; confirmar dependências antes |
| Newsletter | **Remover futuramente** | Sem código de aplicação; apenas tabela/seeder |
| Carrosséis/banners e `CarouselService` | **Remover futuramente** | `CarouselService` sem referências |
| Páginas institucionais e redes sociais | **Avaliar** | Podem permanecer como conteúdo institucional do novo sistema |
| `NivelAcessoModelOld`, `templates/setup/instalador copy.html`, `PostService` | **Remover futuramente** | Código/arquivo sem referências; confirmar antes |

## 11. Plano seguro de migração (proposto)

Cada fase exige autorização e etapa própria. As Fases 1, 2 e 3 foram autorizadas
e implementadas em 27/12/2026 (DT-023 e DT-024).

1. **Fase 0 — Baseline (concluída):** backup do banco, suíte verde
   (`46 testes`), documentação do mapa de dependências; nenhuma alteração
   de código/banco.
2. **Fase 1 — Isolar sem apagar (concluída):** mantidos módulos de blog
   funcionando; criada a flag `MODULOS_BLOG_ATIVOS` (padrão `false`), que
   oculta o grupo editorial na sidebar sem remover rotas/tabelas/controllers.
   Contatos e Notificações foram movidos para a navegação base; nenhum módulo
   ou tabela foi removido.
3. **Fase 2 — Adaptar base administrativa (concluída parcialmente):**
   `Permissoes::podeAcessarAdmin()` e `AdminController` passaram a autorizar
   papéis comerciais por permissão (preservando `super_administrador`,
   `administrador`, `editor` e as permissões específicas por controller);
   identidade padrão, `ConfiguracaoModel`, sidebar e dashboard base foram
   adaptados. O dashboard editorial foi preservado atrás da flag.
4. **Fase 3 — Cadastros básicos (concluída):** migration
   `0018_cadastros_basicos.sql` com `produto_categorias`, `unidades`,
   `formas_pagamento`, `condicoes_pagamento` e `bancos`, 25 permissões e
   vínculos para `super_administrador`/`administrador`. CRUDs implementados
   sobre base compartilhada (`CadastroBasicoModel`, `CadastroBasicoRequest`,
   `CadastroBasicoService`, `CadastroBasicoController` — DT-024), com rotas,
   views em `templates/admin/views/cadastros/`, grupo "Cadastros" na sidebar,
   soft delete/lixeira, auditoria e testes. Nenhum módulo do blog foi removido.
5. **Fase 4 — Entidades comerciais:** Clientes, Fornecedores e Produtos
   (reutilizando `Upload`/`ViaCep`, LGPD e auditoria).
6. **Fase 5 — Operação:** Estoque → Compras → Vendas/Orçamentos → Caixa → PDV
   → Financeiro, cada módulo com migrations próprias, regras em Services,
   transações PDO, permissões, auditoria e testes.
7. **Fase 6 — Relatórios e integrações:** relatórios/exportações, KPIs do
   dashboard, notificações de estoque/contas, agenda comercial, ajustes de
   contatos/CRM.
8. **Fase 7 — Limpeza do editorial/blog:** após aprovação expressa, remover
   menus/permissões/rotas/controllers/models/views/testes e criar migration
   para tabelas exclusivas do blog, com backup prévio e verificação de FKs.
   Atualizar seeder de produção para não depender de tabelas removidas.
9. **Fase 8 — Qualidade e deploy:** cobertura de testes comerciais, revisão de
   segurança/LGPD/RBAC/CSRF/uploads, performance/índices, documentação e
   checklist de produção.

Critérios de segurança para cada fase: backup antes de migration, testes
verdes, preservação do RBAC/CSRF/Upload/Auditoria, nenhuma remoção de tabela
sem inventário de dependências, e documentação atualizada em
`docs/progresso.md`.
