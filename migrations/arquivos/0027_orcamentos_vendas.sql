-- =============================================================================
-- 0027 - Orcamentos, vendas, pagamentos e devolucoes
--
-- Cria orcamentos, vendas, itens, pagamentos e devolucoes por empresa, com
-- isolamento por FKs compostas e permissoes dos modulos.
-- =============================================================================

CREATE TABLE IF NOT EXISTS orcamentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    filial_id INT UNSIGNED NOT NULL,
    cliente_id INT UNSIGNED NULL,
    numero INT UNSIGNED NOT NULL,
    data_orcamento DATETIME NOT NULL,
    data_validade DATE NULL,
    vendedor_usuario_id INT UNSIGNED NULL,
    condicao_pagamento_id INT UNSIGNED NULL,
    status ENUM('rascunho', 'enviado', 'aprovado', 'recusado', 'expirado', 'convertido', 'cancelado') NOT NULL DEFAULT 'rascunho',
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0,
    valor_desconto DECIMAL(15,2) NOT NULL DEFAULT 0,
    valor_frete DECIMAL(15,2) NOT NULL DEFAULT 0,
    outras_despesas DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    observacoes TEXT NULL,
    convertido_em DATETIME NULL,
    usuario_id INT UNSIGNED NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orcamentos_filial FOREIGN KEY (filial_id, empresa_id) REFERENCES filiais (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_orcamentos_cliente FOREIGN KEY (cliente_id, empresa_id) REFERENCES clientes (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_orcamentos_condicao FOREIGN KEY (condicao_pagamento_id, empresa_id) REFERENCES condicoes_pagamento (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_orcamentos_vendedor FOREIGN KEY (vendedor_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT fk_orcamentos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_orcamentos_numero UNIQUE (empresa_id, numero),
    CONSTRAINT uk_orcamentos_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_orcamento_empresa_cliente_data (empresa_id, cliente_id, data_orcamento),
    INDEX idx_orcamento_empresa_status (empresa_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orcamento_itens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    orcamento_id INT UNSIGNED NOT NULL,
    produto_id INT UNSIGNED NOT NULL,
    produto_codigo VARCHAR(60) NOT NULL,
    produto_nome VARCHAR(200) NOT NULL,
    unidade_sigla VARCHAR(10) NOT NULL,
    quantidade DECIMAL(15,4) NOT NULL,
    preco_unitario DECIMAL(15,2) NOT NULL,
    valor_desconto DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orcamento_itens_orcamento FOREIGN KEY (orcamento_id, empresa_id) REFERENCES orcamentos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_orcamento_itens_produto FOREIGN KEY (produto_id, empresa_id) REFERENCES produtos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT chk_orcamento_item_quantidade CHECK (quantidade > 0),
    CONSTRAINT chk_orcamento_item_preco CHECK (preco_unitario > 0),
    INDEX idx_orcamento_item_empresa_produto (empresa_id, produto_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vendas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    filial_id INT UNSIGNED NOT NULL,
    deposito_id INT UNSIGNED NOT NULL,
    cliente_id INT UNSIGNED NULL,
    orcamento_id INT UNSIGNED NULL,
    numero INT UNSIGNED NOT NULL,
    data_venda DATETIME NOT NULL,
    origem ENUM('venda', 'pdv', 'orcamento') NOT NULL DEFAULT 'venda',
    vendedor_usuario_id INT UNSIGNED NULL,
    caixa_id INT UNSIGNED NULL,
    condicao_pagamento_id INT UNSIGNED NULL,
    status ENUM('rascunho', 'concluida', 'cancelada') NOT NULL DEFAULT 'rascunho',
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0,
    valor_desconto DECIMAL(15,2) NOT NULL DEFAULT 0,
    valor_frete DECIMAL(15,2) NOT NULL DEFAULT 0,
    outras_despesas DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    observacoes TEXT NULL,
    usuario_id INT UNSIGNED NULL,
    cancelada_em DATETIME NULL,
    cancelada_por_usuario_id INT UNSIGNED NULL,
    motivo_cancelamento VARCHAR(255) NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_vendas_filial FOREIGN KEY (filial_id, empresa_id) REFERENCES filiais (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_vendas_deposito FOREIGN KEY (deposito_id, empresa_id) REFERENCES depositos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_vendas_cliente FOREIGN KEY (cliente_id, empresa_id) REFERENCES clientes (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_vendas_orcamento FOREIGN KEY (orcamento_id, empresa_id) REFERENCES orcamentos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_vendas_caixa FOREIGN KEY (caixa_id, empresa_id) REFERENCES caixas (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_vendas_condicao FOREIGN KEY (condicao_pagamento_id, empresa_id) REFERENCES condicoes_pagamento (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_vendas_vendedor FOREIGN KEY (vendedor_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT fk_vendas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT fk_vendas_cancelada_por FOREIGN KEY (cancelada_por_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_vendas_numero UNIQUE (empresa_id, numero),
    CONSTRAINT uk_vendas_id_empresa UNIQUE (id, empresa_id),
    CONSTRAINT uk_vendas_orcamento UNIQUE (empresa_id, orcamento_id),
    INDEX idx_venda_empresa_cliente_data (empresa_id, cliente_id, data_venda),
    INDEX idx_venda_empresa_status (empresa_id, status),
    INDEX idx_venda_empresa_filial (empresa_id, filial_id),
    INDEX idx_venda_empresa_caixa (empresa_id, caixa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS venda_itens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    venda_id INT UNSIGNED NOT NULL,
    produto_id INT UNSIGNED NOT NULL,
    produto_codigo VARCHAR(60) NOT NULL,
    produto_nome VARCHAR(200) NOT NULL,
    unidade_sigla VARCHAR(10) NOT NULL,
    quantidade DECIMAL(15,4) NOT NULL,
    preco_unitario DECIMAL(15,2) NOT NULL,
    valor_desconto DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL,
    custo_unitario DECIMAL(15,4) NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_venda_itens_venda FOREIGN KEY (venda_id, empresa_id) REFERENCES vendas (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_venda_itens_produto FOREIGN KEY (produto_id, empresa_id) REFERENCES produtos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT uk_venda_itens_id_empresa UNIQUE (id, empresa_id),
    CONSTRAINT chk_venda_item_quantidade CHECK (quantidade > 0),
    CONSTRAINT chk_venda_item_preco CHECK (preco_unitario > 0),
    INDEX idx_venda_item_empresa_produto (empresa_id, produto_id),
    INDEX idx_venda_item_venda (venda_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS venda_pagamentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    venda_id INT UNSIGNED NOT NULL,
    forma_pagamento_id INT UNSIGNED NOT NULL,
    condicao_pagamento_id INT UNSIGNED NULL,
    caixa_id INT UNSIGNED NULL,
    conta_bancaria_id INT UNSIGNED NULL,
    valor DECIMAL(15,2) NOT NULL,
    a_prazo TINYINT(1) NOT NULL DEFAULT 0,
    data_pagamento DATETIME NULL,
    status ENUM('ativo', 'estornado') NOT NULL DEFAULT 'ativo',
    estornado_em DATETIME NULL,
    estornado_por_usuario_id INT UNSIGNED NULL,
    observacao VARCHAR(255) NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_venda_pagamentos_venda FOREIGN KEY (venda_id, empresa_id) REFERENCES vendas (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_venda_pagamentos_forma FOREIGN KEY (forma_pagamento_id, empresa_id) REFERENCES formas_pagamento (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_venda_pagamentos_condicao FOREIGN KEY (condicao_pagamento_id, empresa_id) REFERENCES condicoes_pagamento (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_venda_pagamentos_caixa FOREIGN KEY (caixa_id, empresa_id) REFERENCES caixas (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_venda_pagamentos_conta FOREIGN KEY (conta_bancaria_id, empresa_id) REFERENCES contas_bancarias (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_venda_pagamentos_estornado_por FOREIGN KEY (estornado_por_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT chk_venda_pagamento_valor CHECK (valor > 0),
    INDEX idx_venda_pagamento_empresa_venda (empresa_id, venda_id),
    INDEX idx_venda_pagamento_empresa_forma (empresa_id, forma_pagamento_id),
    INDEX idx_venda_pagamento_empresa_status (empresa_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS venda_devolucoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    venda_id INT UNSIGNED NOT NULL,
    filial_id INT UNSIGNED NOT NULL,
    deposito_id INT UNSIGNED NOT NULL,
    numero INT UNSIGNED NOT NULL,
    data_devolucao DATETIME NOT NULL,
    motivo VARCHAR(255) NULL,
    valor_total DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('rascunho', 'concluida', 'cancelada') NOT NULL DEFAULT 'rascunho',
    usuario_id INT UNSIGNED NULL,
    observacoes TEXT NULL,
    cancelada_em DATETIME NULL,
    cancelada_por_usuario_id INT UNSIGNED NULL,
    motivo_cancelamento VARCHAR(255) NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_venda_devolucoes_venda FOREIGN KEY (venda_id, empresa_id) REFERENCES vendas (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_venda_devolucoes_filial FOREIGN KEY (filial_id, empresa_id) REFERENCES filiais (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_venda_devolucoes_deposito FOREIGN KEY (deposito_id, empresa_id) REFERENCES depositos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_venda_devolucoes_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT fk_venda_devolucoes_cancelada_por FOREIGN KEY (cancelada_por_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_venda_devolucoes_numero UNIQUE (empresa_id, numero),
    CONSTRAINT uk_venda_devolucoes_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_venda_devolucao_empresa_venda (empresa_id, venda_id),
    INDEX idx_venda_devolucao_empresa_status (empresa_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS venda_devolucao_itens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    devolucao_id INT UNSIGNED NOT NULL,
    venda_item_id INT UNSIGNED NOT NULL,
    produto_id INT UNSIGNED NOT NULL,
    quantidade DECIMAL(15,4) NOT NULL,
    valor_unitario DECIMAL(15,2) NOT NULL,
    valor_total DECIMAL(15,2) NOT NULL,
    reintegrar_estoque TINYINT(1) NOT NULL DEFAULT 1,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_venda_devolucao_itens_devolucao FOREIGN KEY (devolucao_id, empresa_id) REFERENCES venda_devolucoes (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_venda_devolucao_itens_venda_item FOREIGN KEY (venda_item_id, empresa_id) REFERENCES venda_itens (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_venda_devolucao_itens_produto FOREIGN KEY (produto_id, empresa_id) REFERENCES produtos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT chk_venda_devolucao_item_quantidade CHECK (quantidade > 0),
    CONSTRAINT chk_venda_devolucao_item_valor CHECK (valor_unitario >= 0),
    INDEX idx_venda_devolucao_item_empresa_devolucao (empresa_id, devolucao_id),
    INDEX idx_venda_devolucao_item_empresa_venda_item (empresa_id, venda_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissoes (nome, slug, label_slug, modulo, descricao) VALUES
    ('Listagem de Orcamentos', 'orcamentos_index', 'Orcamentos Index', 'orcamentos',
     'Permite acessar a listagem de orcamentos'),
    ('Cadastrar Orcamento', 'orcamentos_cadastrar', 'Orcamentos Cadastrar', 'orcamentos',
     'Permite cadastrar um novo orcamento'),
    ('Editar Orcamento', 'orcamentos_editar', 'Orcamentos Editar', 'orcamentos',
     'Permite editar um orcamento existente'),
    ('Converter Orcamento', 'orcamentos_converter', 'Orcamentos Converter', 'orcamentos',
     'Permite converter um orcamento em venda'),
    ('Cancelar Orcamento', 'orcamentos_cancelar', 'Orcamentos Cancelar', 'orcamentos',
     'Permite cancelar um orcamento'),
    ('Detalhes do Orcamento', 'orcamentos_detalhes', 'Orcamentos Detalhes', 'orcamentos',
     'Permite visualizar os detalhes de um orcamento'),

    ('Listagem de Vendas', 'vendas_index', 'Vendas Index', 'vendas',
     'Permite acessar a listagem de vendas'),
    ('Cadastrar Venda', 'vendas_cadastrar', 'Vendas Cadastrar', 'vendas',
     'Permite cadastrar uma nova venda'),
    ('Cancelar Venda', 'vendas_cancelar', 'Vendas Cancelar', 'vendas',
     'Permite cancelar vendas'),
    ('Devolver Venda', 'vendas_devolver', 'Vendas Devolver', 'vendas',
     'Permite registrar devolucoes de vendas'),
    ('Detalhes da Venda', 'vendas_detalhes', 'Vendas Detalhes', 'vendas',
     'Permite visualizar os detalhes de uma venda')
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
      'orcamentos_index', 'orcamentos_cadastrar', 'orcamentos_editar', 'orcamentos_converter', 'orcamentos_cancelar', 'orcamentos_detalhes',
      'vendas_index', 'vendas_cadastrar', 'vendas_cancelar', 'vendas_devolver', 'vendas_detalhes'
  );
