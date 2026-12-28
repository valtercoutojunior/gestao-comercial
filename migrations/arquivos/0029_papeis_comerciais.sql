-- =============================================================================
-- 0029 - Papeis comerciais e permissoes de relatorios
--
-- Cria as permissoes basicas de relatorios e os niveis comerciais propostos
-- (gerente, vendedor, estoquista e financeiro), vinculando permissoes por
-- modulo. O super_administrador e o administrador recebem todas as permissoes
-- novas.
-- =============================================================================

INSERT INTO permissoes (nome, slug, label_slug, modulo, descricao) VALUES
    ('Painel de Relatorios', 'relatorios_index', 'Relatorios Index', 'relatorios',
     'Permite acessar o painel de relatorios'),
    ('Relatorio de Vendas', 'relatorios_vendas', 'Relatorios Vendas', 'relatorios',
     'Permite acessar relatorios de vendas'),
    ('Relatorio de Estoque', 'relatorios_estoque', 'Relatorios Estoque', 'relatorios',
     'Permite acessar relatorios de estoque'),
    ('Relatorio Financeiro', 'relatorios_financeiro', 'Relatorios Financeiro', 'relatorios',
     'Permite acessar relatorios financeiros')
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    label_slug = VALUES(label_slug),
    modulo = VALUES(modulo),
    descricao = VALUES(descricao);

INSERT IGNORE INTO nivel_permissoes (nivel_id, permissao_id)
SELECT n.id, p.id
FROM niveis_acesso n
CROSS JOIN permissoes p
WHERE n.slug IN ('super_administrador', 'administrador')
  AND p.slug IN (
      'relatorios_index', 'relatorios_vendas', 'relatorios_estoque', 'relatorios_financeiro'
  );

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
WHERE n.slug = 'gerente'
  AND (
      p.modulo IN ('clientes', 'fornecedores', 'produtos', 'estoque', 'compras', 'orcamentos', 'vendas', 'caixas', 'financeiro', 'relatorios')
      OR p.slug IN (
          'empresas_index', 'empresas_detalhes',
          'filiais_index', 'filiais_detalhes',
          'depositos_index', 'depositos_detalhes'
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
