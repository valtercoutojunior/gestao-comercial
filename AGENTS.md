# AGENTS.md — Instruções permanentes do projeto

Projeto: **Gestão Comercial** (adaptação do framework **Bebel**).
Local: `C:\wamp64\www\gestao-comercial`.
Fundação: <https://github.com/valtercoutojunior/bebel>.
Repositório atual: <https://github.com/valtercoutojunior/gestao-comercial>.

## 1. Leitura obrigatória antes de qualquer tarefa

1. Ler este `AGENTS.md`.
2. Consultar `docs/arquitetura.md`.
3. Consultar `docs/regras-de-negocio.md`.
4. Consultar `docs/banco-de-dados.md` quando a tarefa envolver banco de dados.
5. Consultar `docs/progresso.md` para identificar o estado atual.
6. Consultar `docs/roadmap.md` e `docs/decisoes-tecnicas.md`.
7. Inspecionar o código existente antes de criar qualquer componente.

## 2. Stack obrigatória

- PHP 8.5+ (ambiente atual: PHP 8.6, PDO, MySQL/MariaDB)
- PDO com prepared statements
- Twig 4
- `bebel/router`
- PHPMailer
- PHPUnit 11.5
- Bootstrap 5.3 (arquivo local `5.3.8`)
- JavaScript ES6 (vanilla, sem framework de front-end)
- Font Awesome (via CDN no layout admin)
- Chart.js 4.x (via CDN no layout admin)

**Proibido:** Laravel, Eloquent, Blade, Artisan, Spatie ou qualquer substituição
do micro framework Bebel. Não usar bibliotecas novas sem autorização.

## 3. Regras de escopo e arquitetura

- Utilizar e preservar o framework Bebel existente.
- Não recriar funcionalidades já existentes (autenticação, RBAC, CSRF, sessão,
  throttle, upload, e-mail, auditoria, paginação, menus, notificações).
- Não modificar `vendor/`.
- Não modificar o núcleo do Bebel (`app/Core`, `app/Database`) sem necessidade
  comprovada; qualquer alteração deve ser justificada em
  `docs/decisoes-tecnicas.md`.
- Desenvolver **somente a etapa solicitada**; não iniciar outra etapa sem
  autorização.
- Não apagar funcionalidades antes de documentar sua finalidade e obter
  autorização. Em especial, não remover ainda os módulos de blog.
- Não alterar o banco de dados sem uma etapa específica e autorizada.
- Ao concluir cada etapa: atualizar `docs/progresso.md` (e demais docs afetados)
  e executar os testes.
- Responder de forma concisa e não imprimir arquivos completos no terminal.

## 4. Padrões de código

- Namespace PSR-4: `App\` → `app/`; testes em `Tests\` → `tests/`.
- Controllers: `app/Controllers` (site/painel do usuário) e
  `app/Controllers/Admin` (painel administrativo).
- Models: estender `App\Database\Model`, definir `$tabela`, `casts()` e
  relacionamentos via `Relacao`.
- Validação: `app/Requests/*Request.php` estendendo `BaseRequest`.
- Regras de negócio: `app/Services`.
- Views: Twig em `templates/` (`templates/admin/views`, `templates/site/views`).
- Rotas: centralizadas em `rotas/web.php`, usando `Rota::get/post/match/group`.
- Formulários que alteram estado: token CSRF (`{{ csrf_field() }}` ou header
  `X-CSRF-TOKEN`).
- Banco: apenas PDO com prepared statements; nunca concatenar entrada do
  usuário em SQL.
- Textos da interface, mensagens e documentação em português do Brasil.
- Seguir o estilo e a organização dos arquivos vizinhos; evitar comentários
  desnecessários no código.
- Assets do admin em `templates/admin/assets`; do site em
  `templates/site/assets`; compartilhados em `templates/assets`.

## 5. Comandos

```powershell
# Testes (Windows)
vendor\bin\phpunit

# Suítes específicas
vendor\bin\phpunit --testsuite Unidade
vendor\bin\phpunit --testsuite "Fluxo Editorial"

# Instalação de dependências (somente se necessário)
composer install

# Migrations (NÃO executar sem autorização; alteram banco)
php migrations/executar.php --criar
php migrations/executar.php

# Seeder (NUNCA no banco real: modo demo faz TRUNCATE)
php scripts/seeder.php --producao
```

Os testes usam o banco configurado no `.env` e removem os registros que criam.
Não há comando de lint/typecheck configurado; validar sintaxe com
`php -l <arquivo>` quando necessário.

## 6. Regras de segurança

- Nunca versionar `.env`, `storage/instalacao.json`, `storage/instalacao.token`,
  backups, logs ou uploads de usuários.
- Nunca expor credenciais, tokens ou dados sensíveis em respostas, logs ou
  documentação.
- RBAC obrigatório em rotas/ações administrativas: verificar permissão por slug
  com `Permissoes::temPermissao()` (ou `temNivel`/`ehSuperAdmin`) no controller
  e refletir na UI com `temPermissao()` do Twig.
- CSRF global já ativo em `rotas/web.php` para POST/PUT/PATCH/DELETE; manter.
- Validar e sanitizar toda entrada; escapar saída (Twig autoescape).
- Uploads somente via `App\Bibliotecas\Upload`, com extensões/MIME/tamanho
  permitidos; manter `.htaccess` de `uploads/` e `storage/`.
- Em produção: `APP_ENV=production`, HTTPS, SMTP real, erros fora do navegador.
- Registrar ações relevantes na auditoria (`Auditoria`/`AuditoriaService`).
- Dados pessoais de clientes (futuro módulo comercial) devem seguir a LGPD:
  acesso mínimo necessário, finalidade explícita, registro de auditoria.

## 7. Economia de tokens

- Ler apenas os arquivos necessários à etapa; preferir `glob`/`grep` para
  localizar antes de abrir arquivos.
- Não repetir conteúdo já documentado nem colar arquivos completos no terminal.
- Reutilizar componentes e padrões existentes em vez de reescrever.
- Respostas curtas: listar o que foi feito e pendências, sem resumo extenso.
- Uma etapa por solicitação; não antecipar módulos futuros.
- Em tarefas de documentação, atualizar apenas os documentos exigidos.

## 8. Definição de concluído

- Escopo da etapa atendido sem alterar código fora do necessário.
- Documentação atualizada (`docs/progresso.md` no mínimo).
- Testes executados e verdes (`vendor\bin\phpunit`).
- Nenhuma alteração no banco sem autorização explícita.
- Pendências registradas em `docs/progresso.md`.
