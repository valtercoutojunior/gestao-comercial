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
