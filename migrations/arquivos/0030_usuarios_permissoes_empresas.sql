-- =============================================================================
-- 0030 - Usuarios, permissoes individuais e papeis comerciais
--
-- Cria a tabela de permissoes individuais (conceder/negar), as permissoes da
-- etapa de usuarios e o catalogo comercial necessario para os papeis. Tambem
-- garante os papeis comerciais e seus vinculos de permissao.
-- =============================================================================

CREATE TABLE IF NOT EXISTS usuario_permissoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    permissao_id INT UNSIGNED NOT NULL,
    tipo ENUM('conceder', 'negar') NOT NULL DEFAULT 'conceder',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuario_permissoes_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_usuario_permissoes_permissao FOREIGN KEY (permissao_id) REFERENCES permissoes (id) ON DELETE CASCADE,
    CONSTRAINT uk_usuario_permissoes UNIQUE (usuario_id, permissao_id),
    INDEX idx_usuario_permissoes_permissao (permissao_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissoes (nome, slug, label_slug, modulo, descricao) VALUES
    ('Alterar Status do Usuario', 'usuarios_status', 'Usuarios Status', 'usuarios',
     'Permite ativar, desativar ou bloquear usuarios'),
    ('Gerenciar Permissoes Individuais', 'usuarios_permissoes', 'Usuarios Permissoes', 'usuarios',
     'Permite conceder ou negar permissoes individuais a usuarios'),
    ('Gerenciar Empresas e Filiais do Usuario', 'usuarios_empresas', 'Usuarios Empresas', 'usuarios',
     'Permite associar usuarios a empresas e filiais'),
    ('Visualizar Permissoes do Nivel', 'niveis_acesso_permissoes_index', 'Niveis Acesso Permissoes Index', 'niveis_acesso',
     'Permite visualizar as permissoes de um nivel de acesso'),
    ('Atualizar Permissoes do Nivel', 'niveis_acesso_atualizar_permissoes', 'Niveis Acesso Atualizar Permissoes', 'niveis_acesso',
     'Permite atualizar as permissoes de um nivel de acesso'),

    ('Listagem de Clientes', 'clientes_index', 'Clientes Index', 'clientes',
     'Permite acessar a listagem de clientes'),
    ('Cadastrar Cliente', 'clientes_cadastrar', 'Clientes Cadastrar', 'clientes',
     'Permite cadastrar um novo cliente'),
    ('Editar Cliente', 'clientes_editar', 'Clientes Editar', 'clientes',
     'Permite editar um cliente existente'),
    ('Detalhes do Cliente', 'clientes_detalhes', 'Clientes Detalhes', 'clientes',
     'Permite visualizar os detalhes de um cliente'),
    ('Excluir Cliente', 'clientes_deletar', 'Clientes Deletar', 'clientes',
     'Permite mover, restaurar e excluir clientes'),

    ('Listagem de Fornecedores', 'fornecedores_index', 'Fornecedores Index', 'fornecedores',
     'Permite acessar a listagem de fornecedores'),
    ('Cadastrar Fornecedor', 'fornecedores_cadastrar', 'Fornecedores Cadastrar', 'fornecedores',
     'Permite cadastrar um novo fornecedor'),
    ('Editar Fornecedor', 'fornecedores_editar', 'Fornecedores Editar', 'fornecedores',
     'Permite editar um fornecedor existente'),
    ('Detalhes do Fornecedor', 'fornecedores_detalhes', 'Fornecedores Detalhes', 'fornecedores',
     'Permite visualizar os detalhes de um fornecedor'),
    ('Excluir Fornecedor', 'fornecedores_deletar', 'Fornecedores Deletar', 'fornecedores',
     'Permite mover, restaurar e excluir fornecedores'),

    ('Listagem de Produtos', 'produtos_index', 'Produtos Index', 'produtos',
     'Permite acessar a listagem de produtos'),
    ('Cadastrar Produto', 'produtos_cadastrar', 'Produtos Cadastrar', 'produtos',
     'Permite cadastrar um novo produto'),
    ('Editar Produto', 'produtos_editar', 'Produtos Editar', 'produtos',
     'Permite editar um produto existente'),
    ('Detalhes do Produto', 'produtos_detalhes', 'Produtos Detalhes', 'produtos',
     'Permite visualizar os detalhes de um produto'),
    ('Excluir Produto', 'produtos_deletar', 'Produtos Deletar', 'produtos',
     'Permite mover, restaurar e excluir produtos'),

    ('Listagem de Estoque', 'estoque_index', 'Estoque Index', 'estoque',
     'Permite acessar a listagem de estoque'),
    ('Movimentar Estoque', 'estoque_movimentar', 'Estoque Movimentar', 'estoque',
     'Permite registrar movimentacoes de estoque'),
    ('Transferir Estoque', 'estoque_transferir', 'Estoque Transferir', 'estoque',
     'Permite transferir estoque entre depositos'),
    ('Ajustar Estoque', 'estoque_ajustar', 'Estoque Ajustar', 'estoque',
     'Permite ajustar saldos de estoque'),

    ('Painel Financeiro', 'financeiro_index', 'Financeiro Index', 'financeiro',
     'Permite acessar o painel financeiro'),
    ('Categorias Financeiras', 'financeiro_categorias', 'Financeiro Categorias', 'financeiro',
     'Permite gerenciar categorias financeiras'),
    ('Contas Bancarias', 'financeiro_contas_bancarias', 'Financeiro Contas Bancarias', 'financeiro',
     'Permite gerenciar contas bancarias'),
    ('Movimentar Contas Bancarias', 'financeiro_movimentar', 'Financeiro Movimentar', 'financeiro',
     'Permite movimentar contas bancarias'),

    ('Listagem de Caixas', 'caixas_index', 'Caixas Index', 'caixas',
     'Permite acessar a listagem de caixas'),
    ('Abrir Caixa', 'caixas_abrir', 'Caixas Abrir', 'caixas',
     'Permite abrir um caixa'),
    ('Fechar Caixa', 'caixas_fechar', 'Caixas Fechar', 'caixas',
     'Permite fechar um caixa'),
    ('Movimentar Caixa', 'caixas_movimentar', 'Caixas Movimentar', 'caixas',
     'Permite registrar movimentacoes de caixa'),
    ('Estornar Caixa', 'caixas_estornar', 'Caixas Estornar', 'caixas',
     'Permite estornar movimentacoes de caixa'),

    ('Listagem de Compras', 'compras_index', 'Compras Index', 'compras',
     'Permite acessar a listagem de compras'),
    ('Cadastrar Compra', 'compras_cadastrar', 'Compras Cadastrar', 'compras',
     'Permite cadastrar uma nova compra'),
    ('Editar Compra', 'compras_editar', 'Compras Editar', 'compras',
     'Permite editar uma compra existente'),
    ('Receber Compra', 'compras_receber', 'Compras Receber', 'compras',
     'Permite receber uma compra'),
    ('Cancelar Compra', 'compras_cancelar', 'Compras Cancelar', 'compras',
     'Permite cancelar uma compra'),
    ('Detalhes da Compra', 'compras_detalhes', 'Compras Detalhes', 'compras',
     'Permite visualizar os detalhes de uma compra'),

    ('Listagem de Orcamentos', 'orcamentos_index', 'Orcamentos Index', 'orcamentos',
     'Permite acessar a listagem de orcamentos'),
    ('Cadastrar Orcamento', 'orcamentos_cadastrar', 'Orcamentos Cadastrar', 'orcamentos',
     'Permite cadastrar um novo orcamento'),
    ('Editar Orcamento', 'orcamentos_editar', 'Orcamentos Editar', 'orcamentos',
     'Permite editar um orcamento existente'),
    ('Converter Orcamento', 'orcamentos_converter', 'Orcamentos Converter', 'orcamentos',
     'Permite converter orcamento em venda'),
    ('Cancelar Orcamento', 'orcamentos_cancelar', 'Orcamentos Cancelar', 'orcamentos',
     'Permite cancelar um orcamento'),
    ('Detalhes do Orcamento', 'orcamentos_detalhes', 'Orcamentos Detalhes', 'orcamentos',
     'Permite visualizar os detalhes de um orcamento'),

    ('Listagem de Vendas', 'vendas_index', 'Vendas Index', 'vendas',
     'Permite acessar a listagem de vendas'),
    ('Cadastrar Venda', 'vendas_cadastrar', 'Vendas Cadastrar', 'vendas',
     'Permite cadastrar uma nova venda'),
    ('Cancelar Venda', 'vendas_cancelar', 'Vendas Cancelar', 'vendas',
     'Permite cancelar uma venda'),
    ('Devolver Venda', 'vendas_devolver', 'Vendas Devolver', 'vendas',
     'Permite registrar devolucao de venda'),
    ('Detalhes da Venda', 'vendas_detalhes', 'Vendas Detalhes', 'vendas',
     'Permite visualizar os detalhes de uma venda'),

    ('Painel de Relatorios', 'relatorios_index', 'Relatorios Index', 'relatorios',
     'Permite acessar o painel de relatorios'),
    ('Relatorio de Vendas', 'relatorios_vendas', 'Relatorios Vendas', 'relatorios',
     'Permite acessar relatorios de vendas'),
    ('Relatorio de Estoque', 'relatorios_estoque', 'Relatorios Estoque', 'relatorios',
     'Permite acessar relatorios de estoque'),
    ('Relatorio Financeiro', 'relatorios_financeiro', 'Relatorios Financeiro', 'relatorios',
     'Permite acessar relatorios financeiros'),

    ('Contas a Receber', 'financeiro_contas_receber', 'Financeiro Contas Receber', 'financeiro',
     'Permite gerenciar contas a receber'),
    ('Contas a Pagar', 'financeiro_contas_pagar', 'Financeiro Contas Pagar', 'financeiro',
     'Permite gerenciar contas a pagar'),
    ('Baixar Titulos', 'financeiro_baixar', 'Financeiro Baixar', 'financeiro',
     'Permite baixar titulos financeiros'),
    ('Estornar Baixas', 'financeiro_estornar', 'Financeiro Estornar', 'financeiro',
     'Permite estornar baixas financeiras')
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    label_slug = VALUES(label_slug),
    modulo = VALUES(modulo),
    descricao = VALUES(descricao);

INSERT INTO niveis_acesso (nome, slug, descricao, cadastrado_em, atualizado_em) VALUES
    ('Gerente', 'gerente', 'Supervisao comercial', NOW(), NOW()),
    ('Vendedor', 'vendedor', 'Vendas, orcamentos, PDV e clientes', NOW(), NOW()),
    ('Estoquista', 'estoquista', 'Produtos, estoque e compras', NOW(), NOW()),
    ('Financeiro', 'financeiro', 'Caixa, financeiro e relatorios', NOW(), NOW())
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    descricao = VALUES(descricao),
    deletado_em = NULL;

INSERT IGNORE INTO nivel_permissoes (nivel_id, permissao_id)
SELECT n.id, p.id
FROM niveis_acesso n
CROSS JOIN permissoes p
WHERE n.slug IN ('super_administrador', 'administrador')
  AND (
      p.modulo IN ('clientes', 'fornecedores', 'produtos', 'estoque', 'compras', 'orcamentos', 'vendas', 'caixas', 'financeiro', 'relatorios')
      OR p.slug IN (
          'usuarios_status', 'usuarios_permissoes', 'usuarios_empresas',
          'niveis_acesso_permissoes_index', 'niveis_acesso_atualizar_permissoes',
          'empresas_index', 'empresas_detalhes', 'filiais_index', 'filiais_detalhes',
          'depositos_index', 'depositos_detalhes'
      )
  );

INSERT IGNORE INTO nivel_permissoes (nivel_id, permissao_id)
SELECT n.id, p.id
FROM niveis_acesso n
CROSS JOIN permissoes p
WHERE n.slug = 'gerente'
  AND (
      p.modulo IN ('clientes', 'fornecedores', 'produtos', 'estoque', 'compras', 'orcamentos', 'vendas', 'caixas', 'financeiro', 'relatorios')
      OR p.slug IN (
          'empresas_index', 'empresas_detalhes',
          'filiais_index', 'filiais_detalhes',
          'depositos_index', 'depositos_detalhes',
          'usuarios_index', 'usuarios_detalhes', 'usuarios_status',
          'usuarios_permissoes', 'usuarios_empresas'
      )
  );

INSERT IGNORE INTO nivel_permissoes (nivel_id, permissao_id)
SELECT n.id, p.id
FROM niveis_acesso n
CROSS JOIN permissoes p
WHERE n.slug = 'vendedor'
  AND (
      p.modulo IN ('clientes', 'orcamentos', 'vendas')
      OR p.slug IN (
          'produtos_index', 'produtos_detalhes',
          'estoque_index',
          'caixas_index', 'caixas_abrir', 'caixas_fechar', 'caixas_movimentar',
          'financeiro_index'
      )
  );

INSERT IGNORE INTO nivel_permissoes (nivel_id, permissao_id)
SELECT n.id, p.id
FROM niveis_acesso n
CROSS JOIN permissoes p
WHERE n.slug = 'estoquista'
  AND p.modulo IN ('produtos', 'estoque', 'compras', 'fornecedores');

INSERT IGNORE INTO nivel_permissoes (nivel_id, permissao_id)
SELECT n.id, p.id
FROM niveis_acesso n
CROSS JOIN permissoes p
WHERE n.slug = 'financeiro'
  AND (
      p.modulo IN ('caixas', 'financeiro', 'relatorios')
      OR p.slug IN (
          'vendas_index', 'vendas_detalhes',
          'compras_index', 'compras_detalhes',
          'clientes_index', 'clientes_detalhes',
          'fornecedores_index', 'fornecedores_detalhes'
      )
  );
