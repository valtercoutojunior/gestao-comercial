# Roadmap

Etapas previstas para transformar o framework Bebel em um sistema
**Gestão Comercial**. Cada etapa só inicia com autorização explícita.

Legenda de status: `Concluída`, `Em andamento`, `Pendente`.

## Etapa 0 — Fundação: instalação do Framework Bebel

Status: **Concluída**

- Obter o projeto base (Bebel) e publicar no repositório
  `gestao-comercial`.
- Preservar o núcleo, autenticação, RBAC, CSRF, upload, auditoria, menus,
  notificações e testes existentes.
- Commit inicial com a mensagem "Instalação inicial do Framework Bebel".

## Etapa 1 — Análise e documentação inicial

Status: **Concluída**

- Analisar estrutura, composer, rotas, controllers, models, banco e testes.
- Criar `AGENTS.md` e a documentação base em `docs/`:
  `arquitetura.md`, `regras-de-negocio.md`, `banco-de-dados.md`, `roadmap.md`,
  `progresso.md` e `decisoes-tecnicas.md`.
- Registrar componentes reutilizáveis, componentes a adaptar e pendências.
- Não alterar banco nem apagar módulos do blog.

## Etapa 2 — Requisitos funcionais comerciais

Status: **Pendente**

- Levantar e priorizar requisitos com o cliente: clientes, fornecedores,
  produtos, estoque, vendas/orçamentos, financeiro, relatórios.
- Definir escopo do MVP comercial e regras de negócio iniciais.
- Atualizar `docs/regras-de-negocio.md` e `docs/roadmap.md`.

## Etapa 3 — Modelagem e migrations do banco comercial

Status: **Em andamento** (Fase 3 — cadastros básicos concluída em 27/12/2026;
modelagem completa e migrations `0019`–`0029` criadas em 27/12/2026; `0019` e
`0030` aplicadas em 28/12/2026; `0020`–`0029` aguardando execução)

- ~~Cadastros básicos (Fase 3): migration `0018_cadastros_basicos.sql` com
  `produto_categorias`, `unidades`, `formas_pagamento`, `condicoes_pagamento`
  e `bancos`, além de 25 permissões vinculadas a `super_administrador` e
  `administrador`.~~
- ~~Modelagem completa de clientes, fornecedores, produtos, estoque, compras,
  orçamentos, vendas, caixa e financeiro em `docs/DER.md`, com regras em
  `docs/regras-de-negocio.md` e sequência de migrations `0019`–`0029` em
  `docs/banco-de-dados.md`.~~
- Pendente: aprovação e execução das migrations `0019`–`0029` criadas em
  `migrations/arquivos/`.
- Pendente: aplicar os novos níveis comerciais (RBAC reutilizado) da `0029`.

## Etapa 4 — Adaptação da base visual, identidade e RBAC

Status: **Em andamento** (Fases 1, 2 e 3 concluídas em 27/12/2026)

- ~~Ocultar módulos editoriais por feature flag sem remover o blog.~~
- ~~Ajustar identidade padrão (nome, descrição, `.env.example`, seeder,
  configurações e composer) para "Gestão Comercial".~~
- ~~Adaptar sidebar e dashboard base para o contexto comercial.~~
- ~~Permitir papéis comerciais no painel via permissão, preservando o RBAC.~~
- ~~Fase 3 — Cadastros básicos: CRUDs de categorias de produtos, unidades,
  formas e condições de pagamento e bancos, com permissões, lixeira, auditoria,
  sidebar e testes (DT-024).~~
- ~~Definir papéis comerciais no banco (gerente, vendedor, estoquista,
  financeiro) em migration autorizada (`0030`).~~
- Pendente: revisar instalador, README e documentação herdada.
- Garantir Bootstrap/Font Awesome/Chart.js disponíveis no admin.

## Etapa 05 — Usuários e Permissões

Status: **Concluída** (28/12/2026)

- Permissões individuais (`conceder`/`negar`) sobre o RBAC existente.
- Associação de usuários a empresas/filiais e contexto de sessão.
- Ativação/desativação de usuários e invalidação de sessão de inativos.
- Papéis comerciais (`gerente`, `vendedor`, `estoquista`, `financeiro`) e
  catálogo de permissões comerciais.
- Rotas/views protegidas, auditoria e testes de isolamento.

## Etapa 6 — Módulo de clientes

Status: **Pendente**

- CRUD de clientes (PF/PJ), endereços, contatos, documentos e histórico.
- Permissões, validações, soft delete, auditoria e testes.
- Conformidade com LGPD (finalidade, acesso mínimo, auditoria).

## Etapa 7 — Módulo de fornecedores

Status: **Pendente**

- CRUD de fornecedores, contatos e dados comerciais.
- Permissões, validações, auditoria e testes.

## Etapa 8 — Módulo de produtos e estoque

Status: **Em implementação parcial**

- ~~CRUD de produtos/serviços, categorias, marcas, subcategorias, preços,
  imagens múltiplas e histórico de preços (Etapa 06).~~
- Movimentações de estoque, saldo, estoque mínimo e alertas (notificações).
- Permissões, auditoria e testes.

## Etapa 9 — Módulo de vendas, orçamentos e pedidos

Status: **Pendente**

- Orçamentos com itens, descontos e conversão em venda.
- Vendas com itens, pagamentos, status e baixa de estoque.
- Permissões, auditoria, regras de cancelamento/estorno e testes.

## Etapa 10 — Módulo financeiro

Status: **Pendente**

- Contas a receber e a pagar, parcelas, baixas e formas de pagamento.
- Fluxo de caixa e conciliação; precisão decimal em valores monetários.
- Permissões, auditoria e testes.

## Etapa 11 — Relatórios e dashboard comercial

Status: **Pendente**

- Adaptar `DashboardController` e views para KPIs comerciais.
- Relatórios de vendas, estoque, inadimplência e fluxo de caixa com Chart.js.
- Exportações (CSV) seguindo padrão existente de auditoria/logs.
- Testes das consultas e indicadores.

## Etapa 12 — Integrações internas (agenda, notificações, contatos)

Status: **Pendente**

- Avaliar/adaptar agenda para compromissos comerciais e visitas.
- Gerar notificações de estoque baixo, contas a vencer e novas vendas.
- Avaliar contatos como atendimento/CRM.

## Etapa 13 — Limpeza/desativação dos módulos de blog

Status: **Pendente**

- Documentar finalidade e impacto de cada módulo de blog (posts, comentários,
  newsletter, carrosséis/banners, tags, mídias de posts, SEO).
- Só remover ou desativar com autorização expressa, ajustando rotas, menus,
  permissões, views, testes e banco via migration.

## Etapa 14 — Qualidade, segurança e desempenho

Status: **Pendente**

- Ampliar cobertura de testes (unitários e de fluxo comercial).
- Revisar RBAC em todas as rotas administrativas, CSRF, validação e uploads.
- Revisar logs/auditoria, LGPD, índices e consultas.
- Validar backup/restauração e ambiente de produção.

## Etapa 15 — Documentação final e deploy

Status: **Pendente**

- Atualizar README e manuais de instalação/uso para o sistema comercial.
- Checklist de produção (HTTPS, SMTP real, `APP_ENV=production`, assets).
- Definir processo de deploy e versionamento do projeto.
