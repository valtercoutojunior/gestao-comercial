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

## DT-015 — Separação entre núcleo técnico e funcionalidades editoriais

- **Decisão:** classificar os componentes em **núcleo técnico**
  (reaproveitável), **compartilhado/adaptável** e **editorial/blog** (a
  remover somente em etapa futura autorizada), conforme
  `docs/arquitetura.md` (seção 8).
- **Motivo:** reduzir risco de quebrar autenticação, RBAC, auditoria, upload e
  demais recursos do Bebel ao adaptar o sistema para o domínio comercial.
- **Consequência:** nenhum módulo editorial é excluído nesta etapa. A remoção
  de rotas, controllers, models, views, testes e tabelas do blog exigirá
  inventário de dependências, backup e autorização expressa.

## DT-016 — Nova organização funcional em 13 áreas

- **Decisão:** adotar a organização funcional: Administrativo, Cadastros,
  Produtos, Clientes, Fornecedores, Estoque, Compras, PDV, Vendas, Caixa,
  Financeiro, Relatórios e Configurações.
- **Motivo:** alinhar navegação, permissões e responsabilidades de negócio.
- **Consequência:** novas permissões seguirão o padrão `<modulo>_<acao>` com
  `permissoes.modulo` correspondente à área/módulo; views em
  `templates/admin/views/<modulo>/`; rotas administrativas novas sob
  `/admin/<modulo>`; URLs dos módulos reutilizados permanecem para evitar
  quebra de links.

## DT-017 — Adaptar a autorização do painel sem remover o RBAC

- **Decisão:** manter o RBAC existente (níveis/permissões por slug) e adaptar
  `AdminController` para permitir papéis comerciais (ex.: vendedor, estoquista,
  financeiro) além de `administrador`/`super_administrador`.
- **Motivo:** hoje `AdminController::autorizado()` usa
  `Permissoes::ehEquipeEditorial()`, que bloqueia usuários sem níveis
  `administrador`, `super_administrador` ou `editor`.
- **Consequência:** implementado na Fase 2 via
  `Permissoes::podeAcessarAdmin()` e `AdminController`, preservando
  `super_administrador` com acesso irrestrito, as verificações por permissão
  nos controllers e `temPermissao()` nas views. Nenhum nível/permissão foi
  alterado no banco.

## DT-023 — Isolamento do blog por feature flag e acesso por permissão

- **Decisão:** ocultar os módulos editoriais na sidebar por padrão usando
  `MODULOS_BLOG_ATIVOS=false` em `app/configuracoes.php`/`.env.example` e global
  Twig, sem remover rotas, controllers, models, views, testes ou tabelas.
  Centralizar a entrada no painel em `Permissoes::podeAcessarAdmin()`, que aceita
  os níveis administrativo/editorial e papéis com ao menos uma permissão de
  módulo não editorial, mantendo as permissões específicas por controller.
- **Motivo:** permitir a transição para o domínio comercial sem quebrar o blog
  nem bloquear futuros papéis comerciais; autores/colaboradores com permissões
  apenas editoriais continuam fora do painel.
- **Consequência:** a Fase 2 também adaptou identidade padrão, configurações,
  sidebar e dashboard base (`dashboard/comercial.html`); o dashboard editorial
  permanece disponível quando a flag é ativada. Nenhum nível, permissão ou
  tabela foi alterado no banco.

## DT-018 — Migração incremental por módulo comercial

- **Decisão:** implementar cada módulo comercial como uma etapa independente,
  na ordem de dependência: Cadastros → Clientes/Fornecedores/Produtos →
  Estoque → Compras → Vendas/Orçamentos → Caixa → PDV → Financeiro →
  Relatórios → Configurações/Dashboard; cada etapa com migrations próprias,
  Models, Requests, Services, controllers, views, permissões, auditoria e
  testes.
- **Motivo:** minimizar risco, permitir validação parcial e manter a suíte
  verde.
- **Consequência:** regras complexas (estoque, vendas, caixa, financeiro)
  ficam em `app/Services` com transações PDO; nenhuma migration comercial é
  criada sem autorização da etapa correspondente.

## DT-019 — Tabelas de blog preservadas e isoladas

- **Decisão:** considerar exclusivas do blog: `categorias`, `posts_status`,
  `posts`, `tags`, `post_categoria`, `post_tags`, `midias`, `post_midias`,
  `seo`, `comentarios`, `favoritos`, `anexos`, `historico_posts`,
  `historico_posts_eventos`, `post_revisoes`, `carousels` e `newsletter`;
  `paginas`/`redes_sociais` serão avaliadas para uso institucional.
- **Motivo:** não reutilizar tabelas editoriais para entidades comerciais e
  evitar acoplamento.
- **Consequência:** módulos comerciais criarão tabelas próprias via migration.
  Tabelas de blog só serão removidas na Fase 7 do plano, após confirmação de
  dependências e backup.

## DT-020 — Módulos/arquivos órfãos identificados

- **Decisão:** registrar como candidatos a remoção futura (sem apagar agora):
  `app/Models/NivelAcessoModelOld.php`, `templates/setup/instalador copy.html`,
  `app/Services/PostService.php` e `app/Services/CarouselService.php` (sem
  referências no código atual), além de tabelas sem model/controller próprio
  (`comentarios`, `midias`, `newsletter`, `anexos`, `seo`, `favoritos`).
- **Motivo:** limpeza segura depende de confirmação de uso externo/scripts e
  autorização.
- **Consequência:** permanecem intactos até etapa de limpeza.

## DT-021 — Dependências editoriais críticas a substituir antes da limpeza

- **Decisão:** antes de remover qualquer componente de blog, substituir
  obrigatoriamente: `DashboardController` (depende de `PostModel`,
  `CategoriaModel`, `TagModel`), `SiteController` (depende de models de blog e
  conteúdo do site), `PainelController` (posts/fluxo editorial),
  `AdminController` (restrição editorial) e o seeder de produção (semeia
  `posts_status`, menus de blog, páginas e redes sociais).
- **Motivo:** são dependências diretas que causariam erro fatal ou regressão
  se o blog fosse removido antes.
- **Consequência:** a Fase 7 do plano só pode iniciar depois das fases de
  adaptação da base, dashboard e novos módulos.

## DT-022 — Decisões em aberto (aguardando definição)

- Portal público: manter landing institucional, login apenas interno ou área
  do cliente? `SiteController`/`PainelController` dependem dessa decisão.
- Páginas institucionais e redes sociais permanecem ou saem com o blog?
- Cadastro público de usuários (`/admin/cadastrar`) permanece ou será
  desativado em favor de usuários criados por administradores?
- Assets CDN (Font Awesome, Bootstrap Icons, Chart.js) serão localizados?
- Escopo fiscal/emissão e impressão do PDV (a definir na Etapa de requisitos).
- Precisão monetária/estoque: definição de tipos decimais e arredondamento.

## DT-024 — Base compartilhada dos cadastros básicos e unicidade com soft delete

- **Decisão:** implementar os cinco cadastros da Fase 3 sobre classes abstratas
  compartilhadas (`CadastroBasicoModel`, `CadastroBasicoRequest`,
  `CadastroBasicoService` e `CadastroBasicoController`), especializadas por
  Models, Requests, controllers, rotas e views próprias. A unicidade de
  nome/sigla/código é validada na aplicação (`existeValorAtivo`) ignorando
  `deletado_em` e o próprio id na edição, sem índice `UNIQUE` no banco. O mapa
  `Auditoria::TABELAS` foi estendido com os novos controllers, sem alterar a
  lógica do núcleo.
- **Motivo:** evitar duplicação de cinco CRUDs equivalentes, manter o padrão de
  Models/Requests/Services/controllers do Bebel e permitir recadastrar um nome
  que esteja apenas na lixeira (o `validateUnique` do Core não ignora
  `deletado_em`). O mapa de auditoria é necessário para o hook global nomear
  corretamente as novas tabelas.
- **Consequência:** novos cadastros com o mesmo formato podem reutilizar a base;
  a ausência de `UNIQUE` no banco exige que toda criação/edição passe pelos
  Form Requests (ou pela validação equivalente do Service). A migration
  `0018_cadastros_basicos.sql` cria as cinco tabelas e 25 permissões.

## DT-025 — Modelagem multiempresa, precisão decimal e ciclo de documentos

- **Decisão:** modelar o domínio comercial em esquema compartilhado com
  `empresa_id` em todas as tabelas de negócio e FKs compostas
  `(entidade_id, empresa_id)` → `(id, empresa_id)` para garantir isolamento
  entre empresas. `empresas` é a raiz; `filiais` e `depositos` pertencem à
  empresa; `usuarios` e o RBAC permanecem globais, com acesso comercial via
  `usuario_empresas`/`usuario_filiais` (e `acesso_todas_filiais`).
  `unidades` e `bancos` permanecem globais; `produto_categorias`,
  `formas_pagamento`, `condicoes_pagamento`, `financeiro_categorias` e
  `contas_bancarias` passam a ser por empresa.
- **Decisão:** usar `DECIMAL(15,2)` para dinheiro, `DECIMAL(15,4)` para
  quantidades e custos unitários, e `DATETIME` nos timestamps das tabelas
  novas (evitando o limite de 2038 do `TIMESTAMP`); as tabelas existentes
  permanecem como estão. Cadastros usam lixeira (`deletado_em`); documentos
  transacionais e ledgers não têm exclusão física e usam status, cancelamento
  e estorno. A numeração sequencial por empresa é controlada por
  `empresa_sequencias`.
- **Decisão:** manter ledgers imutáveis para estoque (`estoque_movimentacoes`),
  caixa (`caixa_movimentos`) e banco (`conta_bancaria_movimentos`), com
  saldos/resumos atualizados em transação, e resumos financeiros
  (`valor_recebido`/`valor_pago`) sincronizados com
  `financeiro_baixas`/`financeiro_baixa_itens`. Transferências entre depósitos
  só movimentam estoque na conclusão; não há depósito de trânsito nesta
  versão.
- **Motivo:** atender multiempresa/multifilial/multidepósito com integridade
  referencial forte, preservar histórico de vendas e movimentações e evitar
  erros de arredondamento em dinheiro/estoque.
- **Consequência:** a modelagem completa está em `docs/DER.md` e a sequência
  proposta é `0019`–`0029` (núcleo, backfill dos cadastros, parceiros,
  produtos, estoque, financeiro base, caixa, compras, orçamentos/vendas,
  contas/baixas e papéis comerciais). As migrations `0019` e `0030` foram
  aplicadas seletivamente para a Etapa 05; `0020`–`0029` permanecem pendentes
  de aprovação explícita. A integração
  financeira de vendas à vista, devoluções e compras usa os ledgers de caixa e
  banco, com redução/cancelamento de parcelas em aberto e estornos/refunds
  detalhados nos Services das etapas correspondentes.

## DT-026 — Permissões individuais e contexto de empresa/filial na Etapa 05

- **Contexto:** o RBAC existente já possuía papéis e permissões por nível, mas
  não permissões individuais nem vínculo de usuário a empresas/filiais.
- **Decisão:** criar `usuario_permissoes` com `tipo` `conceder`/`negar`;
  permissões individuais prevalecem sobre os papéis, exceto para
  `super_administrador`, que mantém acesso irrestrito. Criar
  `EmpresaContextoService` para validar acesso por empresa/filial, aplicar
  `acesso_todas_filiais` e manter `empresaId`/`filialId` na sessão. O
  `AdminController` inicializa o contexto após autenticar.
- **Motivo:** atender isolamento multiempresa/multifilial e ajustes finos de
  acesso sem duplicar o RBAC existente.
- **Consequência:** `0019` e `0030` foram aplicadas seletivamente; módulos
  comerciais futuros devem validar o contexto antes de consultar dados e
  respeitar as permissões individuais agregadas por `UsuarioModel`.

## DT-027 — Contexto multiempresa na auditoria e proteção de acesso negado

- **Contexto:** as colunas `empresa_id` e `filial_id` já existiam em
  `auditoria` e `logs_atividade` (migration `0019`), mas não eram gravadas
  por `app/Core/Auditoria.php`, `AuditoriaModel`, `LogAtividadeModel` e
  `AuditoriaService`. Além disso, tentativas de acesso negado não geravam
  registro dedicado.
- **Decisão:** estender minimamente `app/Core/Auditoria.php` (lendo
  `$_SESSION['empresaId']` e `$_SESSION['filialId']` sem abrir sessão nova e
  mapeando `ContextoController`), `AuditoriaModel`, `LogAtividadeModel` e
  `AuditoriaService` para persistir e filtrar por empresa/filial. Centralizar
  o registro de `access_denied` em `AdminController::registrarAcessoNegado()`.
- **Motivo:** garantir trilha de auditoria completa e isolada por empresa sem
  alterar o esquema do banco nem recriar o mecanismo de auditoria existente.
- **Consequência:** novas ações e negações de acesso passam a carregar
  `empresa_id`/`filial_id` automaticamente; `AuditoriaController` e
  `AtividadeController` isolam consultas por empresa para não-superadmins.

## DT-028 — Catálogo de produtos e imagens na Etapa 06

- **Contexto:** a migration `0022_produtos.sql` criou o núcleo básico, mas o
  catálogo completo exige subcategorias, marcas, promoção, miniaturas e
  histórico de preços.
- **Decisão:** complementar o esquema pela migration `0031_produtos_completo.sql`;
  usar `produto_marcas` por empresa, `parent_id` em `produto_categorias`,
  `preco_promocional` com período opcional, `miniatura` em `produto_imagens`
  e `produto_preco_historico` para alterações de preço.
- **Decisão:** processar imagens exclusivamente por `App\Bibliotecas\Upload`,
  aceitar JPG/JPEG/PNG/WebP, validar MIME real e tamanho antes do upload,
  limitar a 5 MB por arquivo e armazenar em
  `uploads/produtos/empresa_{id}/produto_{id}`. Gerar WebP e miniaturas com GD
  quando disponível; caso contrário, preservar o formato original enviado.
- **Motivo:** completar o catálogo sem introduzir dependências externas e
  manter segurança, isolamento por empresa e rastreabilidade dos preços.
- **Consequência:** a Etapa 06 inclui CRUD, filtros/paginação, CSV,
  histórico, galeria, placeholder e testes; estoque, compras, vendas e PDV
  continuam fora desta etapa.
