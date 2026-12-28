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

Status: **Pendente**

- Definir entidades, atributos, índices e relacionamentos.
- Criar migrations numeradas em `migrations/arquivos/` (somente nesta etapa).
- Registrar novas permissões e níveis comerciais (RBAC reutilizado).
- Documentar em `docs/banco-de-dados.md`.

## Etapa 4 — Adaptação da base visual, identidade e RBAC

Status: **Pendente**

- Ajustar identidade padrão (nome, descrição, `.env.example`, instalador e
  seeder) para "Gestão Comercial".
- Atualizar menus/sidebar e dashboard base para o contexto comercial.
- Definir papéis comerciais (ex.: gerente, vendedor, estoquista, financeiro).
- Garantir Bootstrap/Font Awesome/Chart.js disponíveis no admin.

## Etapa 5 — Módulo de clientes

Status: **Pendente**

- CRUD de clientes (PF/PJ), endereços, contatos, documentos e histórico.
- Permissões, validações, soft delete, auditoria e testes.
- Conformidade com LGPD (finalidade, acesso mínimo, auditoria).

## Etapa 6 — Módulo de fornecedores

Status: **Pendente**

- CRUD de fornecedores, contatos e dados comerciais.
- Permissões, validações, auditoria e testes.

## Etapa 7 — Módulo de produtos e estoque

Status: **Pendente**

- CRUD de produtos/serviços, categorias, preços, imagens (Upload existente).
- Movimentações de estoque, saldo, estoque mínimo e alertas (notificações).
- Permissões, auditoria e testes.

## Etapa 8 — Módulo de vendas, orçamentos e pedidos

Status: **Pendente**

- Orçamentos com itens, descontos e conversão em venda.
- Vendas com itens, pagamentos, status e baixa de estoque.
- Permissões, auditoria, regras de cancelamento/estorno e testes.

## Etapa 9 — Módulo financeiro

Status: **Pendente**

- Contas a receber e a pagar, parcelas, baixas e formas de pagamento.
- Fluxo de caixa e conciliação; precisão decimal em valores monetários.
- Permissões, auditoria e testes.

## Etapa 10 — Relatórios e dashboard comercial

Status: **Pendente**

- Adaptar `DashboardController` e views para KPIs comerciais.
- Relatórios de vendas, estoque, inadimplência e fluxo de caixa com Chart.js.
- Exportações (CSV) seguindo padrão existente de auditoria/logs.
- Testes das consultas e indicadores.

## Etapa 11 — Integrações internas (agenda, notificações, contatos)

Status: **Pendente**

- Avaliar/adaptar agenda para compromissos comerciais e visitas.
- Gerar notificações de estoque baixo, contas a vencer e novas vendas.
- Avaliar contatos como atendimento/CRM.

## Etapa 12 — Limpeza/desativação dos módulos de blog

Status: **Pendente**

- Documentar finalidade e impacto de cada módulo de blog (posts, comentários,
  newsletter, carrosséis/banners, tags, mídias de posts, SEO).
- Só remover ou desativar com autorização expressa, ajustando rotas, menus,
  permissões, views, testes e banco via migration.

## Etapa 13 — Qualidade, segurança e desempenho

Status: **Pendente**

- Ampliar cobertura de testes (unitários e de fluxo comercial).
- Revisar RBAC em todas as rotas administrativas, CSRF, validação e uploads.
- Revisar logs/auditoria, LGPD, índices e consultas.
- Validar backup/restauração e ambiente de produção.

## Etapa 14 — Documentação final e deploy

Status: **Pendente**

- Atualizar README e manuais de instalação/uso para o sistema comercial.
- Checklist de produção (HTTPS, SMTP real, `APP_ENV=production`, assets).
- Definir processo de deploy e versionamento do projeto.
