# Progresso

Atualizado em: 28/12/2026.

## Estado atual

- **Framework Bebel instalado** no repositório `gestao-comercial` (commit
  inicial "Instalação inicial do Framework Bebel").
- **Fases 1, 2 e 3 implementadas**: blog isolado por feature flag (sem
  remoção), base administrativa adaptada (RBAC, identidade, menus/sidebar e
  dashboard) e cadastros básicos comerciais (categorias de produtos, unidades,
  formas e condições de pagamento, bancos).
- **Migration `0018_cadastros_basicos.sql` aplicada** no banco local: cinco
  tabelas comerciais e 25 permissões (50 vínculos com os níveis
  `super_administrador` e `administrador`).
- **Modelagem comercial completa proposta** em `docs/DER.md` (41 tabelas novas
  e 5 alteradas, multiempresa/multifilial/multidepósito, estoque, compras,
  vendas, caixa e financeiro), com regras em `docs/regras-de-negocio.md` e
  sequência de migrations `0019`–`0029` em `docs/banco-de-dados.md`.
- **Migrations `0019`, `0020`, `0022`, `0030` e `0031` aplicadas** no banco local: núcleo
  multiempresa, `usuario_permissoes`, permissões da Etapa 05, catálogo
  comercial, produtos, imagens, categorias hierárquicas, marcas e papéis
  `gerente`, `vendedor`, `estoquista` e `financeiro`.
- **Migrations `0021` e `0023`–`0029` ainda não aplicadas**; os módulos de
  clientes, fornecedores, estoque, compras, vendas, caixa, financeiro e
  relatórios continuam pendentes.
- **Etapa 05 — Usuários e Permissões concluída e revisada**: permissões
  individuais, associação a empresas/filiais com troca de contexto na topbar,
  ativação/desativação, proteção de sessão de usuários inativos/bloqueados,
  isolamento de usuários/auditoria por empresa, proteção contra escalação de
  privilégio, auditoria com `empresa_id`/`filial_id` e de acesso negado,
  correções de perfil e testes ampliados.
- **Etapa 06 — Produtos e Imagens concluída**: catálogo completo, categorias
  hierárquicas, marcas, unidades, preços, promoções, histórico de preços,
  imagens múltiplas, miniaturas, busca/filtros/paginação e CSV implementados.
- Nenhum módulo, rota ou tabela do blog foi removido.
- Suíte de testes verde: **73 testes, 352 asserções**.

## Etapas concluídas

### Etapa 0 — Instalação do Framework Bebel

- Projeto base obtido e publicado no repositório `gestao-comercial`.
- Commit inicial criado com a mensagem "Instalação inicial do Framework Bebel".
- Dependências instaladas (`vendor/` presente) e `.env` local configurado.

### Etapa 1 — Análise e documentação inicial

- Estrutura analisada (rotas, controllers, models, requests, services, core,
  banco, templates, assets, migrations, scripts e testes).
- Documentação criada/atualizada:
  - `AGENTS.md`
  - `docs/arquitetura.md`
  - `docs/regras-de-negocio.md`
  - `docs/banco-de-dados.md`
  - `docs/roadmap.md`
  - `docs/progresso.md`
  - `docs/decisoes-tecnicas.md`
- Documentos herdados do Bebel preservados: `docs/INSTALACAO.md`,
  `docs/GUIA-NOVO-PROJETO.md`, `docs/CRUD-USUARIOS-UPLOAD.md`.

### Etapa 03 — Transformação para Gestão Comercial (mapeamento e plano)

- Todos os módulos existentes mapeados e classificados em:
  - **núcleo técnico** (mantido);
  - **compartilhado/adaptável** (configurações, menus, agenda, contatos,
    notificações, dashboard, site/painel);
  - **editorial/blog** (preservado até etapa de limpeza autorizada).
- Dependências entre controllers, models, services, requests, views, rotas,
  templates, seeder e migrations identificadas (matriz em
  `docs/arquitetura.md`, seção 8.3).
- Tabelas exclusivas do blog separadas das compartilhadas (seção 8.4).
- Componentes reutilizáveis levantados (seção 8.5).
- Nova organização funcional comercial proposta nas 13 áreas solicitadas:
  Administrativo, Cadastros, Produtos, Clientes, Fornecedores, Estoque,
  Compras, PDV, Vendas, Caixa, Financeiro, Relatórios e Configurações
  (seção 9 de `docs/arquitetura.md`).
- Destino de cada módulo atual definido (manter, adaptar, remover futuramente)
  na seção 10.
- Plano seguro de migração em fases proposto na seção 11.
- Decisões registradas em `docs/decisoes-tecnicas.md` (DT-015 a DT-022).

### Fase 1 + Fase 2 — Isolamento do blog e base administrativa

- **Feature flag do blog**: `MODULOS_BLOG_ATIVOS` (padrão `false`) adicionada
  em `app/configuracoes.php`, `.env.example` e como global Twig.
- **Sidebar adaptada**:
  - grupo editorial/blog oculto quando `MODULOS_BLOG_ATIVOS=false`;
  - Contatos e Notificações movidos para a navegação base (módulos
    compartilhados);
  - grupo "Site / Aparência" renomeado para "Configurações";
  - marca/ícone do admin e texto "Ver site" ajustados.
- **Rotas, controllers, models, views, testes e tabelas do blog preservados**;
  o dashboard editorial continua acessível quando a flag é ativada.
- **Autorização por permissão**: criado `Permissoes::podeAcessarAdmin()`
  (DT-017/DT-023), usado por `AdminController`, login, cadastro e recuperação
  de senha:
  - `super_administrador` mantém acesso irrestrito;
  - `administrador` e `editor` continuam liberados;
  - papéis comerciais com ao menos uma permissão de módulo não editorial
    passam a acessar o painel, sujeitos às permissões de cada controller;
  - autores/colaboradores com permissões apenas editoriais continuam sem
    acesso ao painel administrativo.
- **Identidade adaptada**: defaults de `SITE_NOME`, `SITE_DESCRICAO`,
  `URL_DESENVOLVIMENTO`, `.env.example`, `ConfiguracaoModel::GRUPOS`,
  fallbacks do seeder, `ViaCep` e `composer.json`/`composer.lock` para
  "Gestão Comercial".
- **Dashboard base**: quando a flag do blog está desativada,
  `DashboardController` renderiza `dashboard/comercial.html` com indicadores
  disponíveis (usuários, contatos, notificações e agenda) condicionados às
  permissões do usuário; o dashboard de blog foi preservado atrás da flag.
- **Testes adicionados**: `tests/Unidade/AcessoAdminTest.php` cobre visitante,
  usuário sem permissões, permissões editoriais, permissão comercial, níveis
  administrativo/editorial, superadmin e fallback por slug.

### Fase 3 — Cadastros básicos comerciais

- **Migration `0018_cadastros_basicos.sql`**: criadas as tabelas
  `produto_categorias`, `unidades`, `formas_pagamento`, `condicoes_pagamento`
  e `bancos`, com `nome`, `descricao`, `status` (`ativa`/`inativa`),
  timestamps e soft delete por `deletado_em`; campos extras `sigla` em
  `unidades` e `codigo` (opcional) em `bancos`.
- **Permissões**: 25 slugs `<modulo>_<acao>` (`index`, `cadastrar`, `editar`,
  `detalhes`, `deletar`) vinculados a `super_administrador` e `administrador`.
- **Base compartilhada (DT-024)**: `CadastroBasicoModel`,
  `CadastroBasicoRequest`, `CadastroBasicoService` e
  `CadastroBasicoController`, especializados nos cinco cadastros. O
  `Auditoria::TABELAS` recebeu o mapeamento dos novos controllers, sem
  alteração da lógica do núcleo.
- **Regras implementadas**: normalização de textos, sigla/código em maiúsculas
  e status padrão `ativa`; unicidade aplicacional por nome (e sigla/código)
  ignorando registros na lixeira e o próprio registro na edição; exclusão
  lógica com lixeira, restauração e exclusão permanente; auditoria de criação,
  atualização, exclusão, restauração e exclusão permanente.
- **Interface**: rotas `/admin/produto-categorias`, `/admin/unidades`,
  `/admin/formas-pagamento`, `/admin/condicoes-pagamento` e `/admin/bancos`
  com ações de listagem, cadastro, edição, detalhes, lixeira, restauração e
  exclusão; views compartilhadas em `templates/admin/views/cadastros/`; grupo
  "Cadastros" adicionado à sidebar condicionado às permissões.
- **Testes adicionados**: `tests/Unidade/CadastrosBasicosTest.php` cobre
  tabelas dos Models, normalização, ciclo de vida com lixeira/restauração/
  exclusão permanente, auditoria, unicidade ignorando lixeira, validação de
  unidade e código opcional de banco.

### Etapa 04 — Modelagem do banco comercial (em aprovação)

- **Documento criado**: `docs/DER.md` com visão geral, convenções, diagramas
  Mermaid, dicionário de campos/tipos/PKs/FKs/índices/constraints, regras de
  integridade, plano de migrations e pontos para aprovação.
- **Escopo modelado**: núcleo multiempresa (`empresas`, `filiais`,
  `depositos`, `usuario_empresas`, `usuario_filiais`,
  `empresa_configuracoes`, `empresa_sequencias`), contexto em
  `auditoria`/`logs_atividade`, ajustes nos cadastros da Fase 3, parceiros,
  produtos, estoque, financeiro base (incluindo ledger bancário), caixa,
  compras, orçamentos, vendas, devoluções, contas a receber/pagar, parcelas e
  baixas.
- **Decisões propostas**: isolamento por `empresa_id` com FKs compostas
  `(id, empresa_id)`; catálogos globais `unidades`/`bancos` e por empresa
  `produto_categorias`/`formas_pagamento`/`condicoes_pagamento`/
  `financeiro_categorias`/`contas_bancarias`; dinheiro `DECIMAL(15,2)`;
  quantidades/custos `DECIMAL(15,4)`; timestamps novos em `DATETIME`; cadastros
  com lixeira e documentos/ledgers com cancelamento/estorno; numeração por
  `empresa_sequencias`.
- **Documentos atualizados**: `docs/banco-de-dados.md` (modelo proposto e
  sequência `0019`–`0029`), `docs/regras-de-negocio.md` (regras comerciais
  modeladas), `docs/decisoes-tecnicas.md` (DT-025) e `docs/roadmap.md`.
- **Revisão interna**: ajustadas as regras de destino único em
  `financeiro_baixas` e os checks de `valor_total`/`valor_abertura`; incluído o
  ledger `conta_bancaria_movimentos` para pagamentos eletrônicos, baixas e
  estornos bancários; definidos estornos de devolução/cancelamento via caixa ou
  banco; `contas_pagar.fornecedor_id` passou a ser opcional em lançamentos
  manuais.
- **Sem alteração de banco na ocasião**: as migrations `0019`–`0029` foram
  criadas em `migrations/arquivos/`; a execução seletiva de `0019` e `0030`
  ocorreu depois, na Etapa 05.

### Etapa 05 — Usuários e Permissões

- **Migration `0030_usuarios_permissoes_empresas.sql`**: criada a tabela
  `usuario_permissoes` (`conceder`/`negar`), as permissões
  `usuarios_status`, `usuarios_permissoes`, `usuarios_empresas`,
  `niveis_acesso_permissoes_index` e `niveis_acesso_atualizar_permissoes`,
  o catálogo comercial (53 permissões) e os papéis `gerente`, `vendedor`,
  `estoquista` e `financeiro` com seus vínculos.
- **Banco local**: aplicadas seletivamente `0019_nucleo_multiempresa.sql` e
  `0030_usuarios_permissoes_empresas.sql`; `0020`–`0029` permanecem pendentes.
- **Permissões individuais**: `UsuarioModel` agrega permissões de níveis e
  aplica concessões/negações individuais; tela
  `/admin/usuario/permissoes/{id}` e rota de atualização com auditoria.
- **Empresas e filiais**: `UsuarioModel::sincronizarEmpresas()` mantém
  `usuario_empresas`/`usuario_filiais`; `EmpresaContextoService` valida acesso
  por empresa/filial, `acesso_todas_filiais`, define contexto em sessão e é
  inicializado no `AdminController`.
- **Ativação/desativação**: rota
  `POST /admin/usuario/alternar-status/{id}` com permissão
  `usuarios_status`; `UsuarioController::usuario()` invalida sessão de usuário
  inativo/bloqueado/deletado.
- **Interface**: formulário de usuário com associação a empresas/filiais e
  link para permissões individuais; detalhes exibem empresas e permissões
  individuais; ações da listagem incluem alternar status.
- **Testes adicionados/ampliados**: `tests/Unidade/UsuariosPermissoesTest.php`
  cobre os seis papéis obrigatórios (`super_administrador`, `administrador`,
  `gerente`, `vendedor`, `estoquista`, `financeiro`), bypass de
  `super_administrador`, permissões individuais, autenticação e erros de login
  (`inativo`/`bloqueado`/`senha inválida`), isolamento por empresa/filial em
  usuários/auditoria/contexto, bloqueio de empresa/filial inativa e limpeza de
  sessão de usuário inativo.
- **Revisão e endurecimento (28/12/2026)**:
  - `ContextoController@trocar` (`POST /admin/contexto/trocar`) e seletor de
    empresa/filial na `topbar.html` via helper Twig `contextoAtual()`;
  - `UsuarioController` isola listagem, ações, níveis e empresas/filiais pelo
    escopo do operador, preserva vínculos externos ao editar, bloqueia
    edição/atribuição de `super_administrador` por não-superadmin, corrige o
    snapshot `$antes` na auditoria de atualização e permissões individuais e
    impede autoexclusão permanente;
  - `AdminController` registra tentativas de acesso negado (`access_denied` em
    `auditoria` e `logs_atividade`); `Auditoria`, `AuditoriaModel`,
    `LogAtividadeModel` e `AuditoriaService` gravam `empresa_id`/`filial_id`;
    `AuditoriaController` e `AtividadeController` filtram por empresa;
  - `LoginController` mantém `precisaTrocarSenha` até a troca efetiva e limpa
    contexto no logout; `UsuarioController::usuario()` limpa toda a sessão de
    usuários inativos; `LoginModel` diferencia mensagem/motivo de conta
    bloqueada e inativa;
  - `PermissaoController::renderAcoes()` passou a excluir via `POST` com CSRF;
    views `_formulario_conteudo.html`, `_detalhes_conteudo.html` e
    `perfil/index.html` tiveram links de permissões, `<form>` aninhado de
    avatar e `name="biografia"` corrigidos.
  - Nota: as permissões de PDV são cobertas pelo módulo `vendas` e `caixas`
    (conforme `docs/DER.md`, `origem = 'pdv'`).

## Validação

- `php migrations/executar.php` aplicou `0018_cadastros_basicos.sql` com
  sucesso; 5 tabelas e 25 permissões (50 vínculos) verificadas no banco local.
- `vendor\bin\phpunit` executado com sucesso: **59 testes, 203 asserções**.
- `composer validate --no-check-publish --no-check-all` sem erros nas fases
  anteriores; nenhuma dependência foi alterada nesta fase.
- Templates administrativos novos e a sidebar compilados no Twig sem erros.
- Nenhum módulo, rota ou tabela do blog foi removido.
- Modelagem da Etapa 04 revisada e migrations `0019`–`0029` criadas; nenhuma
  executada e nenhum teste de código novo necessário.
- Validação estática das migrations `0019`–`0029`: **41 tabelas novas**, **68
  permissões**, **189 constraints**, sem tabelas/constraints/permissões
  duplicadas, referências desconhecidas ou parênteses desbalanceados.
- `vendor\bin\phpunit` reexecutado após a atualização documental: **59 testes,
  203 asserções**, sem falhas.
- `composer validate --no-check-publish --no-check-all` sem erros.
- Etapa 05: `0019` e `0030` aplicadas seletivamente; banco com 46 tabelas, 21
  migrations, 208 permissões e 10 níveis.
- `vendor\bin\phpunit` após revisão da Etapa 05: **69 testes, 290
  asserções**, sem falhas.
- `php -l` sem erros nos 17 arquivos PHP alterados/criados.
- Views Twig alteradas (`_fragmentos/topbar.html`,
  `usuarios/_formulario_conteudo.html`, `usuarios/_detalhes_conteudo.html` e
  `perfil/index.html`) compiladas sem erros.

## Próxima etapa

- **Migrations `0020`–`0029`** permanecem pendentes de aprovação para execução
  (backfill dos cadastros, parceiros, produtos, estoque, financeiro, caixa,
  compras, orçamentos/vendas, contas/baixas e consolidação da `0029`).
- Depois, iniciar a **Fase 4 — Entidades comerciais** (clientes, fornecedores e
  produtos), reutilizando `Upload`, `ViaCep`, auditoria, RBAC e o contexto de
  empresa/filial da Etapa 05.
- Não avançar para outros módulos comerciais nem criar novas migrations sem
  autorização.

## Pendências encontradas

1. ~~Autorização do painel restrita ao editorial~~ **Resolvido na Fase 2**
   (DT-017/DT-023).
2. **Banco comercial parcial**: cadastros básicos criados na Fase 3 e núcleo
   multiempresa/usuários aplicado em `0019`/`0030`; a modelagem completa está
   em `docs/DER.md`, mas ainda sem tabelas de clientes, fornecedores, produtos,
   estoque, compras, PDV, vendas, caixa, financeiro ou relatórios e com
   migrations `0020`–`0029` pendentes.
3. **Dependências críticas do blog** (preservadas):
   - `SiteController` depende de models de blog/site (`PostModel`,
     `CategoriaModel`, `CarouselModel`, `PaginaModel`, `RedeSocialModel`,
     `ContatoModel`, etc.);
   - `PainelController` depende de posts e `FluxoEditorialService`;
   - seeder de produção ainda semeia `posts_status`, menus de blog, páginas e
     redes sociais;
   - suíte `Fluxo Editorial` e `PostStatusModelTest` dependem do banco/modelos
     de blog;
   - `DashboardController` mantém o caminho do blog quando a flag está ativa.
4. **Tabelas de blog exclusivas** identificadas: `categorias`, `posts_status`,
   `posts`, `tags`, `post_categoria`, `post_tags`, `midias`, `post_midias`,
   `seo`, `comentarios`, `favoritos`, `anexos`, `historico_posts`,
   `historico_posts_eventos`, `post_revisoes`, `carousels`, `newsletter`;
   `paginas`/`redes_sociais` a avaliar. Não remover sem backup, inventário de
   FKs e autorização.
5. **Tabelas sem model/controller próprio no código atual**: `comentarios`,
   `midias`, `newsletter`, `anexos`, `seo`, `favoritos` (dados/seed apenas).
6. **Código/arquivo órfão**: `app/Models/NivelAcessoModelOld.php`,
   `templates/setup/instalador copy.html`, `app/Services/PostService.php` e
   `app/Services/CarouselService.php` sem referências; candidatos a remoção
   futura (DT-020).
7. **Identidade ainda parcialmente herdada**: README, docs herdados, instalador,
   templates/setup, nome padrão do banco (`database_meu_blog`) e textos de
   interface/site ainda citam o Bebel/blog.
8. **Menus/sidebar comerciais**: grupo "Cadastros" adicionado na Fase 3; os
   itens das demais áreas comerciais serão adicionados conforme as permissões
   forem criadas nas próximas fases.
9. **Assets por CDN**: Font Awesome, Bootstrap Icons e Chart.js via CDN no
   admin; avaliar disponibilização local.
10. **Documentação herdada**: `README.md`, `docs/INSTALACAO.md`,
    `docs/GUIA-NOVO-PROJETO.md` e `docs/CRUD-USUARIOS-UPLOAD.md` ainda citam o
    Bebel/blog.
11. **Notificações de exemplo**: migration `0017` insere notificações demo;
    revisar no seeder comercial.
12. **Decisões em aberto** (DT-022): portal público/área do cliente, cadastro
    público de usuários, permanência de páginas/redes sociais, assets locais,
    escopo fiscal/impressão e precisão decimal.
