# Regras de negócio

Este documento separa:

- **Regras já implementadas** no framework Bebel (estado atual do código);
- **Regras e domínios comerciais** que serão definidos e implementados nas
  próximas etapas (ainda **não implementados**).

> Situação atual: a adaptação comercial começou pela Fase 3 (cadastros básicos,
> seção 1.10). A seção 3 contém as regras comerciais **modeladas** em
> `docs/DER.md` (proposta de 27/12/2026), ainda **não implementadas** e sem
> migrations aplicadas.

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
- Acesso ao painel administrativo: `super_administrador` é irrestrito;
  `administrador` e `editor` continuam liberados; papéis com ao menos uma
  permissão de módulo não editorial também acessam, via
  `Permissoes::podeAcessarAdmin()`. Ações específicas continuam condicionadas
  às permissões de cada controller.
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

### 1.10 Cadastros básicos comerciais (Fase 3)

- Entidades: categorias de produtos, unidades, formas de pagamento, condições de
  pagamento e bancos.
- Cada cadastro possui `nome`, `descricao` opcional e `status`
  `ativa`/`inativa` (padrão `ativa`); `unidades` tem `sigla` obrigatória e
  `bancos` tem `codigo` opcional.
- Textos são normalizados (trim; vazios viram `null`); `sigla` e `codigo` são
  convertidos para maiúsculas.
- Nome (e `sigla`/`codigo`, quando aplicável) deve ser único entre registros
  ativos, ignorando a lixeira e o próprio registro na edição. A regra é
  aplicacional (sem `UNIQUE` no banco — DT-024).
- Exclusão comum move o registro para a lixeira (`deletado_em`); restauração e
  exclusão permanente exigem permissão de exclusão do módulo e geram auditoria.
- Permissões por módulo: `<modulo>_index`, `<modulo>_cadastrar`,
  `<modulo>_editar`, `<modulo>_detalhes` e `<modulo>_deletar`, concedidas a
  `super_administrador` e `administrador` na migration 0018.
- Criação, atualização, exclusão, restauração e exclusão permanente são
  registradas na auditoria pelo `CadastroBasicoService`.

### 1.11 Usuários, permissões e contexto de empresa (Etapa 05)

- Usuários continuam globais no RBAC; papéis são atribuídos por
  `usuario_niveis` e permissões por `nivel_permissoes`.
- Permissões individuais em `usuario_permissoes` têm tipo `conceder` ou
  `negar` e prevalecem sobre as permissões dos papéis; `super_administrador`
  mantém acesso irrestrito.
- O acesso comercial é concedido por `usuario_empresas`; com
  `acesso_todas_filiais=1` o usuário acessa todas as filiais ativas da empresa,
  caso contrário apenas as filiais ativas em `usuario_filiais`.
- Usuários inativos, bloqueados ou excluídos não podem autenticar nem manter
  sessão ativa; a validação ocorre no login e em `UsuarioController::usuario()`.
- Toda ação administrativa de usuários, status, permissões individuais e
  vínculos de empresa/filial exige permissão específica e gera auditoria.
- O contexto de empresa/filial é resolvido por `EmpresaContextoService` e
  armazenado na sessão; consultas comerciais devem validar esse contexto.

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

## 3. Domínios comerciais modelados (implementação parcial)

As regras abaixo foram modeladas em `docs/DER.md`. O núcleo multiempresa e as
permissões/papéis comerciais já foram aplicados por `0019` e `0030`; os demais
módulos (parceiros, produtos, estoque, compras, vendas, caixa e financeiro)
ainda não têm código/tabelas e dependem das migrations `0020`–`0029`.

### 3.1 Multiempresa, filiais, depósitos e acesso

- `empresas` é a raiz do tenant; `filiais` e `depositos` pertencem a uma
  empresa. `depositos` pertencem a uma filial e podem ser de estoque, loja,
  avaria, devolução ou outro.
- Todo dado comercial é isolado por `empresa_id`; referências entre entidades
  usam FKs compostas `(id, empresa_id)`, impedindo vínculo entre empresas.
- `usuarios` continua global (identidade/RBAC). O acesso comercial é concedido
  por `usuario_empresas`; `acesso_todas_filiais=1` libera todas as filiais da
  empresa, caso contrário o usuário só acessa as filiais ativas em
  `usuario_filiais`. O `super_administrador` mantém acesso irrestrito.
- `empresa_configuracoes` guarda parâmetros por empresa; `configuracoes`
  permanece global. `unidades` e `bancos` são catálogos globais;
  `produto_categorias`, `formas_pagamento`, `condicoes_pagamento`,
  `financeiro_categorias` e `contas_bancarias` são por empresa.
- Toda consulta e ação administrativa deve validar permissão RBAC e o contexto
  de empresa/filial do usuário.

### 3.2 Cadastros e parceiros

- Cadastros básicos da Fase 3 continuam com normalização de texto, status
  `ativa`/`inativa`, lixeira e unicidade aplicacional; passam a ser únicos por
  empresa quando o cadastro for por empresa.
- `formas_pagamento` recebe `tipo` (`dinheiro`, `pix`, `cartao_credito`,
  `cartao_debito`, `boleto`, `transferencia`, `cheque`, `outro`). Apenas
  `dinheiro` movimenta o saldo em espécie do caixa.
- `condicoes_pagamento` recebe `quantidade_parcelas`, `dias_primeira_parcela` e
  `intervalo_dias` para gerar parcelas de contas a receber/pagar.
- **Cliente** e **fornecedor** são entidades comerciais distintas de
  `usuarios` do RBAC. Ambos podem ser pessoa física ou jurídica, com CPF/CNPJ
  normalizados (somente dígitos), endereços e contatos próprios.
- CPF/CNPJ, código e demais chaves de negócio são únicos por empresa na
  aplicação, ignorando registros na lixeira. Endereços/contatos podem ter um
  principal por tipo/cliente (regra de serviço).
- Dados pessoais seguem a LGPD: acesso mínimo, finalidade explícita, registro
  de auditoria e exclusão lógica; exclusão permanente deve respeitar histórico
  e obrigações legais.

### 3.3 Produtos

- Categoria pode ser principal ou subcategoria por empresa; marcas são exclusivas
  da empresa; unidades são globais.
- Produto possui código interno único por empresa, código de barras opcional,
  nome, descrição, tipo produto/serviço, custo, venda, promoção com período,
  estoque mínimo/máximo e múltiplas imagens.
- Alterações de custo, venda ou promoção registram histórico com usuário e
  motivo. Exclusões e restaurações seguem soft delete.
- Upload aceita somente JPG, PNG e WebP, valida extensão e MIME real, limita a
  5 MB por arquivo, gera miniatura quando GD estiver disponível e organiza
  arquivos por empresa/produto.

- Produto tem SKU (`codigo`), código de barras opcional, nome, categoria
  (opcional, da empresa), unidade (global), tipo `produto`/`servico`, preços de
  custo e venda, estoque mínimo/máximo e imagens.
- `controla_estoque=0` para serviços: não gera saldo nem movimentação de
  estoque.
- Imagens são armazenadas via `App\Bibliotecas\Upload`; a remoção de imagem
  apaga registro e arquivo com auditoria (não é documento histórico).
- Preços de venda usam `DECIMAL(15,2)`; custos unitários e quantidades usam
  `DECIMAL(15,4)`.

### 3.4 Estoque

- O saldo é mantido por empresa, depósito e produto (`estoque_saldos`), com
  quantidade e custo médio ponderado. Não é permitido saldo negativo por
  padrão.
- Toda alteração de saldo gera linha imutável em `estoque_movimentacoes` com
  tipo, quantidade assinada, custo unitário, saldo anterior/posterior, origem
  e usuário. Correções geram estorno vinculado (`estorno_de_id`), nunca edição
  ou exclusão.
- Entradas recalculam o custo médio ponderado; saídas usam o custo médio
  corrente. Devoluções de venda usam o custo snapshot de `venda_itens`.
- Transferências entre depósitos da mesma empresa só movimentam estoque na
  conclusão (saída na origem e entrada no destino, com o mesmo custo médio);
  não há depósito de trânsito nesta versão. Cancelamento só antes da conclusão.
- Ajustes/inventários são movimentos do tipo `ajuste`, com motivo e permissão
  específica. Estoque mínimo pode gerar notificação em etapa futura.

### 3.5 Compras

- Compra tem fornecedor, filial, número sequencial por empresa, condição de
  pagamento, itens com snapshots de produto/unidade, totais e status
  (`rascunho`, `aberta`, `recebida_parcial`, `recebida`, `cancelada`).
- Só é editável em `rascunho`; depois de aberta/recebida não é apagada. O
  cancelamento é registrado com motivo e usuário.
- Recebimentos podem ser parciais, em um ou mais depósitos, com documento e
  data; cada item referencia o item da compra e não pode exceder a quantidade
  comprada. A confirmação gera entradas de estoque e atualiza o custo médio; o
  cancelamento gera estornos.
- A conta a pagar correspondente é gerada uma única vez por compra (com
  parcelas conforme a condição) e vinculada por `compra_id`; a etapa Financeiro
  detalhará o momento exato da geração e o tratamento de cancelamento.

### 3.6 Orçamentos

- Orçamento tem cliente opcional, filial, número sequencial, validade,
  vendedor, condição de pagamento, itens com snapshots e totais; status
  `rascunho`, `enviado`, `aprovado`, `recusado`, `expirado`, `convertido` ou
  `cancelado`.
- A conversão em venda copia os itens para `venda_itens`, marca o orçamento
  como `convertido` e cria a venda vinculada. No máximo uma venda por
  orçamento (`UNIQUE (empresa_id, orcamento_id)`).
- Orçamento não é apagado; descarte via status `cancelado`. Expiração pode ser
  atualizada por serviço/rotina quando a validade passar sem conversão.

### 3.7 Vendas e pagamentos

- Venda tem filial, depósito de saída, cliente opcional, orçamento opcional,
  número sequencial, data, origem (`venda`, `pdv`, `orcamento`), vendedor,
  caixa opcional, condição de pagamento, itens com snapshots, custo snapshot,
  totais e status (`rascunho`, `concluida`, `cancelada`).
- Após concluída, a venda é imutável e preservada; não há exclusão física.
  Correções usam cancelamento/devolução com estornos e auditoria.
- `venda_pagamentos` registra cada forma/valor. Pagamento imediato
  (`a_prazo=0`) exige `data_pagamento`; em dinheiro gera movimento de caixa
  (`tipo='venda'`); forma eletrônica com `conta_bancaria_id` gera movimento em
  `conta_bancaria_movimentos` (`tipo='venda'`). Pagamento a prazo (`a_prazo=1`)
  exige condição, cliente identificado e gera parcelas em `contas_receber`.
- Formas eletrônicas podem indicar `conta_bancaria_id`; a conciliação
  bancária detalhada será implementada na etapa Financeiro.
- Venda com produtos que controlam estoque gera saída no depósito informado na
  conclusão; serviços não movimentam estoque.

### 3.8 Devoluções e cancelamentos

- Devolução de venda é documento próprio, parcial ou total, com número
  sequencial, venda, filial, depósito de retorno, motivo, itens e status
  (`rascunho`, `concluida`, `cancelada`). Concluída é imutável; cancelamento só
  em rascunho.
- Cada item referencia o item vendido e não pode exceder a quantidade vendida
  menos devoluções anteriores. `reintegrar_estoque=1` gera entrada de estoque
  pelo custo snapshot; `0` (ex.: avaria) não gera entrada.
- Cancelamento de venda e devolução geram estornos compensatórios sem apagar
  documentos: estoque é revertido; parcelas em aberto são reduzidas/canceladas;
  valores já baixados geram movimento de saída em `caixa_movimentos` ou
  `conta_bancaria_movimentos` com origem `venda_cancelamento`/`venda_devolucao`.
  O detalhamento operacional fica nos Services de Vendas/Financeiro.
- O histórico de vendas, pagamentos, devoluções e baixas é preservado para
  auditoria e relatórios.

### 3.9 Caixa

- `caixas` representa uma sessão de abertura/fechamento de caixa por filial e
  terminal/identificação; no máximo uma sessão aberta por filial/identificação.
- Abertura registra `valor_abertura` em dinheiro; fechamento registra valor
  esperado pelo sistema, valor informado/contado e diferença.
- `caixa_movimentos` é o ledger imutável do dinheiro em espécie: venda em
  dinheiro, recebimento, pagamento, devolução, suprimento, sangria, despesa,
  estorno e ajuste. Valores são assinados (positivo entra, negativo sai);
  correções por estorno vinculado. Origens incluem `venda_pagamento`,
  `financeiro_baixa`, `venda_devolucao`, `venda_cancelamento` e `manual`.
- O saldo esperado é `valor_abertura + SUM(caixa_movimentos.valor)`. Formas
  diferentes de dinheiro não alteram esse saldo; ficam vinculadas à sessão por
  `venda_pagamentos.caixa_id` para conferência.
- Abertura e fechamento ficam no cabeçalho `caixas` e não geram movimento.

### 3.10 Financeiro

- `financeiro_categorias` classifica receitas/despesas por empresa.
  `contas_bancarias` pertence à empresa (e opcionalmente a uma filial), tem
  banco global, saldo inicial e data-base; o saldo corrente é
  `saldo_inicial + SUM(conta_bancaria_movimentos.valor)`.
- `conta_bancaria_movimentos` é o ledger imutável bancário: venda, recebimento,
  pagamento, devolução, transferência, taxa, estorno e ajuste, com valores
  assinados e origens `venda_pagamento`, `financeiro_baixa`,
  `venda_devolucao`, `venda_cancelamento`, `transferencia` e `manual`.
- `contas_receber` e `contas_pagar` têm cliente/fornecedor, filial, categoria
  opcional, descrição, data de emissão, valor total, valor recebido/pago
  resumido e status (`aberta`, parcial, recebida/paga, `cancelada`). Podem ser
  geradas por venda/compra (no máximo uma por documento) ou lançamento manual;
  em conta a pagar manual, `fornecedor_id` pode ser nulo e a descrição
  identifica o favorecido.
- Parcelas têm número, vencimento, valor, valor recebido/pago resumido e status
  próprio; são geradas pela condição de pagamento ou informadas manualmente.
- `financeiro_baixas` é o cabeçalho de recebimento/pagamento, com número
  sequencial, tipo, data, valor total, forma de pagamento, conta bancária ou
  caixa, usuário e status (`confirmada`, `estornada`). Uma baixa confirmada tem
  exatamente um destino: `caixa_id` para dinheiro ou `conta_bancaria_id` para
  banco. `financeiro_baixa_itens` aloca a baixa em uma parcela, separando
  principal, juros, multa e desconto.
- Exatamente uma parcela (receber ou pagar) é preenchida por item, coerente com
  o tipo da baixa. Principal não pode exceder o saldo da parcela; juros, multa
  e desconto não alteram o valor original da parcela.
- Resumos (`valor_recebido`, `valor_pago`, status de contas/parcelas) são
  atualizados exclusivamente em transação com as baixas; estornos são
  compensatórios e preservam o histórico. Baixa em dinheiro gera movimento em
  `caixa_movimentos`; baixa bancária gera movimento em
  `conta_bancaria_movimentos`; o estorno gera movimento inverso no ledger
  correspondente.
- Valores monetários usam `DECIMAL(15,2)`; nunca `FLOAT` em cálculos críticos.

### 3.11 Numeração e ciclo de documentos

- Compras, recebimentos, orçamentos, vendas, devoluções, transferências e
  baixas têm `numero` sequencial por empresa, gerado em `empresa_sequencias`
  com bloqueio de linha na mesma transação do documento; números não são
  reutilizados.
- Documentos transacionais não usam lixeira nem exclusão física: rascunhos são
  editáveis/canceláveis; concluídos são imutáveis e corrigidos por
  cancelamento/estorno/devolução com auditoria.
- Cadastros usam lixeira (`deletado_em`), restauração e exclusão permanente
  explícita; unicidade de negócio é aplicacional, ignorando a lixeira.

### 3.12 Auditoria, LGPD e papéis comerciais

- Ações relevantes registram auditoria com `antes`/`depois`, usuário, IP,
  empresa/filial (quando disponível), sem expor dados sensíveis
  desnecessários. `auditoria` e `logs_atividade` recebem `empresa_id` e
  `filial_id` anuláveis; registros legados permanecem nulos.
- O RBAC existente é reutilizado com permissões `<modulo>_<acao>`. Papéis
  comerciais propostos para a `0029`: `gerente`, `vendedor`, `estoquista` e
  `financeiro`; `super_administrador` permanece irrestrito e `administrador`
  recebe os novos módulos por padrão.
- Toda rota administrativa nova deve validar permissão no controller e refletir
  na UI via `temPermissao()`; CSRF global, PDO/prepared statements e uploads
  seguros continuam obrigatórios.

### 3.13 Relatórios e dashboard

- Indicadores previstos: vendas por período, ticket médio, produtos mais
  vendidos, estoque baixo, inadimplência e fluxo de caixa.
- O dashboard comercial será adaptado em etapa própria, após a implementação
  dos módulos de dados; o dashboard editorial permanece atrás da feature flag
  do blog.

## 4. Regras de processo do projeto

- Desenvolver apenas a etapa solicitada e autorizada.
- Não alterar o banco de dados sem etapa específica e autorizada.
- Toda regra comercial implementada deve ser documentada aqui e coberta por
  testes.
- Toda decisão técnica relevante deve ser registrada em
  `docs/decisoes-tecnicas.md`.
