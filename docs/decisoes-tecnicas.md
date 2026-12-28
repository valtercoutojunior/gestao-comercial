# Decisões técnicas

Registro das decisões arquiteturais relevantes do projeto. Novas decisões
devem ser adicionadas aqui com data e justificativa.

## DT-001 — Manter o micro framework Bebel

- **Decisão:** o projeto continua sobre o Bebel (`bebel/router`, core MVC
  próprio, Twig 4, PDO/MySQL, PHPMailer, PHPUnit).
- **Motivo:** reaproveitar autenticação, RBAC, CSRF, sessão, upload, e-mail,
  auditoria, menus, notificações e testes já existentes.
- **Consequência:** proibido introduzir Laravel, Eloquent, Blade, Artisan,
  Spatie ou bibliotecas não autorizadas.

## DT-002 — Persistência com PDO e Model próprio

- **Decisão:** manter `App\Database\Conexao`, `Model`, `Relacao`, `Attribute` e
  traits existentes; usar somente prepared statements.
- **Motivo:** consistência com o framework e segurança contra SQL injection.
- **Consequência:** novos módulos devem criar Models que estendem
  `App\Database\Model`; não concatenar entrada do usuário em SQL.

## DT-003 — Validação em Requests e regras em Services

- **Decisão:** validar entrada em `app/Requests/*Request.php` (estendendo
  `BaseRequest`) e concentrar regras de negócio em `app/Services`.
- **Motivo:** separar responsabilidades e reutilizar validações/fluxos.
- **Consequência:** controllers permanecem finos; regras complexas testáveis.

## DT-004 — RBAC por pertinência de slug

- **Decisão:** manter permissões por slug (`permissoes.slug`), níveis
  (`niveis_acesso`) e vínculos (`nivel_permissoes`/`usuario_niveis`), com bypass
  para `super_administrador`.
- **Motivo:** já implementado e verificado nos controllers/views.
- **Consequência:** toda rota administrativa deve verificar
  `Permissoes::temPermissao()` (ou `temNivel`/`ehSuperAdmin`) e refletir na UI.
  Novos papéis comerciais serão criados por migration/seeder em etapa própria.

## DT-005 — CSRF global para métodos mutantes

- **Decisão:** manter a validação CSRF global em `rotas/web.php` para POST,
  PUT, PATCH e DELETE.
- **Motivo:** proteção uniforme sem depender de cada controller.
- **Consequência:** formulários usam `{{ csrf_field() }}`; AJAX envia
  `X-CSRF-TOKEN`.

## DT-006 — Exclusão lógica e lixeira

- **Decisão:** manter soft delete via `deletado_em` nas entidades
  administrativas, com restauração e exclusão permanente explícitas.
- **Motivo:** padrão existente no Bebel, com suporte a lixeira nas telas.
- **Consequência:** novas entidades comerciais relevantes devem seguir o mesmo
  padrão (salvo justificativa em contrário).

## DT-007 — Auditoria centralizada

- **Decisão:** usar `App\Core\Auditoria` (com hook automático das rotas do
  admin), `App\Services\AuditoriaService` e as tabelas `auditoria`/
  `logs_atividade`.
- **Motivo:** rastreabilidade já implementada e integrada às rotas.
- **Consequência:** ações relevantes dos módulos comerciais devem registrar
  antes/depois e resultado, respeitando LGPD (sem expor dados sensíveis).

## DT-008 — Uploads centralizados

- **Decisão:** todo upload passa por `App\Bibliotecas\Upload`, com validação de
  extensão, MIME e tamanho, redimensionamento/WebP e proteção por `.htaccess`.
- **Motivo:** segurança e reutilização.
- **Consequência:** novos módulos (produtos, clientes, anexos) devem reutilizar
  essa biblioteca e criar diretórios próprios em `uploads/`.

## DT-009 — Migrations SQL numeradas e baseline em PHP

- **Decisão:** manter `DatabaseSetup` como baseline (`0000`) e alterações
  incrementais em `migrations/arquivos/NNNN_*.sql` idempotentes, executadas por
  `php migrations/executar.php`.
- **Motivo:** controle de versão do banco já existente.
- **Consequência:** nunca editar migration já aplicada; qualquer alteração de
  banco exige etapa específica e autorizada.

## DT-010 — Módulos de blog preservados por enquanto

- **Decisão:** posts, categorias, tags, comentários, newsletter,
  carrosséis/banners, SEO e fluxo editorial não são módulos comerciais e não
  serão removidos nesta fase.
- **Motivo:** regra do projeto de documentar finalidade e obter autorização
  antes de apagar funcionalidades.
- **Consequência:** a limpeza/desativação ocorrerá em etapa própria do roadmap,
  com ajuste de rotas, menus, permissões, views, testes e banco.

## DT-011 — Assets front-end

- **Decisão:** manter Bootstrap 5.3.8 local; Font Awesome 6.5, Bootstrap Icons
  1.11.3 e Chart.js 4.4.1 são carregados via CDN nos layouts atuais.
- **Motivo:** configuração existente do Bebel.
- **Consequência:** há dependência de internet no admin. Disponibilizar esses
  assets localmente é uma decisão em aberto para etapa de identidade/UI.

## DT-012 — Sem alterações de banco na etapa de documentação

- **Decisão:** a Etapa 1 (análise e documentação) não altera o banco nem executa
  migrations/seeders.
- **Motivo:** escopo da solicitação.
- **Consequência:** a modelagem comercial será proposta e implementada somente
  na Etapa 3, após definição de requisitos na Etapa 2.

## DT-013 — Testes contra banco do `.env` com limpeza

- **Decisão:** manter a suíte PHPUnit atual, que usa o banco configurado no
  `.env` e remove no `tearDown` os registros criados (prefixo `PHPUNIT`).
- **Motivo:** padrão já existente em `tests/TestCase.php`.
- **Consequência:** novos testes devem seguir esse padrão de limpeza; nunca
  executar seeder demo em banco real.

## DT-014 — Documentação viva

- **Decisão:** atualizar `docs/progresso.md` (mínimo) e os documentos afetados
  ao final de cada etapa.
- **Motivo:** manter o estado real do projeto rastreável entre sessões.
- **Consequência:** etapas só são consideradas concluídas com documentação
  atualizada e testes verdes.
