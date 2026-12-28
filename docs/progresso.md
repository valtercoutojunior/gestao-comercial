# Progresso

Atualizado em: 27/12/2026.

## Estado atual

- **Framework Bebel instalado** no repositório `gestao-comercial` (commit
  inicial "Instalação inicial do Framework Bebel").
- **Adaptação comercial ainda não começou**: não há módulos, tabelas,
  permissões ou regras comerciais implementadas.
- Código atual é o Bebel original (blog + painel administrativo), com
  autenticação, RBAC, CSRF, upload, auditoria, menus, notificações, agenda,
  configurações e fluxo editorial funcionando.
- Nenhuma alteração foi feita no banco de dados nesta etapa.
- Nenhum módulo do blog foi removido.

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

## Validação

- `vendor\bin\phpunit` executado com sucesso: **46 testes, 150 asserções**.
- Nenhuma migração, seed ou alteração de banco foi executada.

## Próxima etapa

- Aguardar autorização para a **Etapa 2 — Requisitos funcionais comerciais**
  (ver `docs/roadmap.md`).

## Pendências encontradas

1. **Banco comercial inexistente**: sem tabelas de clientes, fornecedores,
   produtos, estoque, vendas/orçamentos e financeiro.
2. **RBAC apenas editorial**: níveis atuais são do blog/editorial; papéis
   comerciais precisam ser definidos em etapa própria.
3. **Módulos de blog ainda ativos e acoplados ao painel/site**: posts,
   categorias, tags, comentários, newsletter, carrosséis/banners, SEO e fluxo
   editorial. Não são comerciais; devem ser documentados antes de qualquer
   remoção/desativação.
4. **Identidade ainda é do Bebel/blog**: `composer.json` (`bebel/meu-blog` e
   descrição de blog), `.env.example`, `configuracoes.php` (padrões "Meu Blog"),
   README, docs, instalador, seeder e templates usam marcas/textos de blog.
5. **Dashboard atual é de blog**: KPIs e gráficos (Chart.js) precisam ser
   adaptados aos indicadores comerciais.
6. **Menus/sidebar do admin** apontam para módulos de blog e precisam ser
   reorganizados para os módulos comerciais.
7. **Assets por CDN**: Font Awesome, Bootstrap Icons e Chart.js são carregados
   via CDN nos layouts do admin; avaliar disponibilização local.
8. **Código/arquivo legado**: `app/Models/NivelAcessoModelOld.php` e
   `templates/setup/instalador copy.html` aparentam não ser usados; avaliar
   remoção futura com autorização.
9. **Testes cobrem apenas blog/editorial**: não há suíte para regras
   comerciais nem para `app/Core`, `app/Database` além do fluxo editorial.
10. **Documentação herdada**: `README.md`, `docs/INSTALACAO.md`,
    `docs/GUIA-NOVO-PROJETO.md` e `docs/CRUD-USUARIOS-UPLOAD.md` ainda citam o
    repositório/projeto Bebel e precisam ser revisados na etapa de
    documentação/identidade.
11. **Notificações de exemplo**: a migration `0017` insere notificações demo
    ("Bem-vindo ao painel" e "Novo contato recebido"); revisar no seeder
    comercial.
