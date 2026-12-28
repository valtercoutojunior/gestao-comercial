-- =============================================================================
-- 0018 - Cadastros basicos comerciais
--
-- Cria as tabelas auxiliares de categorias de produtos, unidades, formas de
-- pagamento, condicoes de pagamento e bancos, alem das permissoes do modulo.
-- A migration e idempotente e nao altera dados existentes.
-- =============================================================================

CREATE TABLE IF NOT EXISTS produto_categorias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    descricao TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_produto_categoria_nome (nome),
    INDEX idx_produto_categoria_status (status),
    INDEX idx_produto_categoria_deletado (deletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS unidades (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    sigla VARCHAR(10) NOT NULL,
    descricao TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_unidade_nome (nome),
    INDEX idx_unidade_sigla (sigla),
    INDEX idx_unidade_status (status),
    INDEX idx_unidade_deletado (deletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS formas_pagamento (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    descricao TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_forma_pagamento_nome (nome),
    INDEX idx_forma_pagamento_status (status),
    INDEX idx_forma_pagamento_deletado (deletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS condicoes_pagamento (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    descricao TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_condicao_pagamento_nome (nome),
    INDEX idx_condicao_pagamento_status (status),
    INDEX idx_condicao_pagamento_deletado (deletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bancos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) NULL DEFAULT NULL,
    nome VARCHAR(150) NOT NULL,
    descricao TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_banco_codigo (codigo),
    INDEX idx_banco_nome (nome),
    INDEX idx_banco_status (status),
    INDEX idx_banco_deletado (deletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissoes (nome, slug, label_slug, modulo, descricao) VALUES
    ('Listagem de Categorias de Produtos', 'produto_categorias_index', 'Produto Categorias Index', 'produto_categorias',
     'Permite acessar a listagem de categorias de produtos'),
    ('Cadastrar Categoria de Produto', 'produto_categorias_cadastrar', 'Produto Categorias Cadastrar', 'produto_categorias',
     'Permite cadastrar uma nova categoria de produto'),
    ('Editar Categoria de Produto', 'produto_categorias_editar', 'Produto Categorias Editar', 'produto_categorias',
     'Permite editar uma categoria de produto existente'),
    ('Detalhes da Categoria de Produto', 'produto_categorias_detalhes', 'Produto Categorias Detalhes', 'produto_categorias',
     'Permite visualizar os detalhes de uma categoria de produto'),
    ('Excluir Categoria de Produto', 'produto_categorias_deletar', 'Produto Categorias Deletar', 'produto_categorias',
     'Permite mover, restaurar e excluir categorias de produtos'),

    ('Listagem de Unidades', 'unidades_index', 'Unidades Index', 'unidades',
     'Permite acessar a listagem de unidades de medida'),
    ('Cadastrar Unidade', 'unidades_cadastrar', 'Unidades Cadastrar', 'unidades',
     'Permite cadastrar uma nova unidade de medida'),
    ('Editar Unidade', 'unidades_editar', 'Unidades Editar', 'unidades',
     'Permite editar uma unidade de medida existente'),
    ('Detalhes da Unidade', 'unidades_detalhes', 'Unidades Detalhes', 'unidades',
     'Permite visualizar os detalhes de uma unidade de medida'),
    ('Excluir Unidade', 'unidades_deletar', 'Unidades Deletar', 'unidades',
     'Permite mover, restaurar e excluir unidades de medida'),

    ('Listagem de Formas de Pagamento', 'formas_pagamento_index', 'Formas Pagamento Index', 'formas_pagamento',
     'Permite acessar a listagem de formas de pagamento'),
    ('Cadastrar Forma de Pagamento', 'formas_pagamento_cadastrar', 'Formas Pagamento Cadastrar', 'formas_pagamento',
     'Permite cadastrar uma nova forma de pagamento'),
    ('Editar Forma de Pagamento', 'formas_pagamento_editar', 'Formas Pagamento Editar', 'formas_pagamento',
     'Permite editar uma forma de pagamento existente'),
    ('Detalhes da Forma de Pagamento', 'formas_pagamento_detalhes', 'Formas Pagamento Detalhes', 'formas_pagamento',
     'Permite visualizar os detalhes de uma forma de pagamento'),
    ('Excluir Forma de Pagamento', 'formas_pagamento_deletar', 'Formas Pagamento Deletar', 'formas_pagamento',
     'Permite mover, restaurar e excluir formas de pagamento'),

    ('Listagem de Condicoes de Pagamento', 'condicoes_pagamento_index', 'Condicoes Pagamento Index', 'condicoes_pagamento',
     'Permite acessar a listagem de condicoes de pagamento'),
    ('Cadastrar Condicao de Pagamento', 'condicoes_pagamento_cadastrar', 'Condicoes Pagamento Cadastrar', 'condicoes_pagamento',
     'Permite cadastrar uma nova condicao de pagamento'),
    ('Editar Condicao de Pagamento', 'condicoes_pagamento_editar', 'Condicoes Pagamento Editar', 'condicoes_pagamento',
     'Permite editar uma condicao de pagamento existente'),
    ('Detalhes da Condicao de Pagamento', 'condicoes_pagamento_detalhes', 'Condicoes Pagamento Detalhes', 'condicoes_pagamento',
     'Permite visualizar os detalhes de uma condicao de pagamento'),
    ('Excluir Condicao de Pagamento', 'condicoes_pagamento_deletar', 'Condicoes Pagamento Deletar', 'condicoes_pagamento',
     'Permite mover, restaurar e excluir condicoes de pagamento'),

    ('Listagem de Bancos', 'bancos_index', 'Bancos Index', 'bancos',
     'Permite acessar a listagem de bancos'),
    ('Cadastrar Banco', 'bancos_cadastrar', 'Bancos Cadastrar', 'bancos',
     'Permite cadastrar um novo banco'),
    ('Editar Banco', 'bancos_editar', 'Bancos Editar', 'bancos',
     'Permite editar um banco existente'),
    ('Detalhes do Banco', 'bancos_detalhes', 'Bancos Detalhes', 'bancos',
     'Permite visualizar os detalhes de um banco'),
    ('Excluir Banco', 'bancos_deletar', 'Bancos Deletar', 'bancos',
     'Permite mover, restaurar e excluir bancos')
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
      'produto_categorias_index',
      'produto_categorias_cadastrar',
      'produto_categorias_editar',
      'produto_categorias_detalhes',
      'produto_categorias_deletar',
      'unidades_index',
      'unidades_cadastrar',
      'unidades_editar',
      'unidades_detalhes',
      'unidades_deletar',
      'formas_pagamento_index',
      'formas_pagamento_cadastrar',
      'formas_pagamento_editar',
      'formas_pagamento_detalhes',
      'formas_pagamento_deletar',
      'condicoes_pagamento_index',
      'condicoes_pagamento_cadastrar',
      'condicoes_pagamento_editar',
      'condicoes_pagamento_detalhes',
      'condicoes_pagamento_deletar',
      'bancos_index',
      'bancos_cadastrar',
      'bancos_editar',
      'bancos_detalhes',
      'bancos_deletar'
  );
