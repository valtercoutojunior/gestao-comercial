-- =============================================================================
-- 0026 - Compras
--
-- Cria compras, itens, recebimentos e itens de recebimento por empresa, com
-- isolamento por FKs compostas e permissoes do modulo.
-- =============================================================================

CREATE TABLE IF NOT EXISTS compras (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    filial_id INT UNSIGNED NOT NULL,
    fornecedor_id INT UNSIGNED NOT NULL,
    numero INT UNSIGNED NOT NULL,
    data_compra DATE NOT NULL,
    data_previsao_entrega DATE NULL,
    condicao_pagamento_id INT UNSIGNED NULL,
    status ENUM('rascunho', 'aberta', 'recebida_parcial', 'recebida', 'cancelada') NOT NULL DEFAULT 'rascunho',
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
    CONSTRAINT fk_compras_filial FOREIGN KEY (filial_id, empresa_id) REFERENCES filiais (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_compras_fornecedor FOREIGN KEY (fornecedor_id, empresa_id) REFERENCES fornecedores (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_compras_condicao FOREIGN KEY (condicao_pagamento_id, empresa_id) REFERENCES condicoes_pagamento (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_compras_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT fk_compras_cancelada_por FOREIGN KEY (cancelada_por_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_compras_numero UNIQUE (empresa_id, numero),
    CONSTRAINT uk_compras_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_compra_empresa_fornecedor_data (empresa_id, fornecedor_id, data_compra),
    INDEX idx_compra_empresa_status (empresa_id, status),
    INDEX idx_compra_empresa_filial (empresa_id, filial_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS compra_itens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    compra_id INT UNSIGNED NOT NULL,
    produto_id INT UNSIGNED NOT NULL,
    produto_codigo VARCHAR(60) NOT NULL,
    produto_nome VARCHAR(200) NOT NULL,
    unidade_sigla VARCHAR(10) NOT NULL,
    quantidade DECIMAL(15,4) NOT NULL,
    preco_unitario DECIMAL(15,4) NOT NULL,
    valor_desconto DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_compra_itens_compra FOREIGN KEY (compra_id, empresa_id) REFERENCES compras (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_compra_itens_produto FOREIGN KEY (produto_id, empresa_id) REFERENCES produtos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT uk_compra_itens_id_empresa UNIQUE (id, empresa_id),
    CONSTRAINT chk_compra_itens_quantidade CHECK (quantidade > 0),
    CONSTRAINT chk_compra_itens_preco CHECK (preco_unitario > 0),
    INDEX idx_compra_item_empresa_produto (empresa_id, produto_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS compra_recebimentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    compra_id INT UNSIGNED NOT NULL,
    numero INT UNSIGNED NOT NULL,
    deposito_id INT UNSIGNED NOT NULL,
    data_recebimento DATETIME NOT NULL,
    documento VARCHAR(60) NULL,
    data_documento DATE NULL,
    valor_total DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('confirmado', 'cancelado') NOT NULL DEFAULT 'confirmado',
    cancelado_em DATETIME NULL,
    cancelado_por_usuario_id INT UNSIGNED NULL,
    motivo_cancelamento VARCHAR(255) NULL,
    usuario_id INT UNSIGNED NULL,
    observacao TEXT NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_compra_recebimentos_compra FOREIGN KEY (compra_id, empresa_id) REFERENCES compras (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_compra_recebimentos_deposito FOREIGN KEY (deposito_id, empresa_id) REFERENCES depositos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_compra_recebimentos_cancelado_por FOREIGN KEY (cancelado_por_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT fk_compra_recebimentos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_compra_recebimentos_numero UNIQUE (empresa_id, numero),
    CONSTRAINT uk_compra_recebimentos_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_compra_recebimento_empresa_compra_data (empresa_id, compra_id, data_recebimento),
    INDEX idx_compra_recebimento_empresa_status (empresa_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS compra_recebimento_itens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    recebimento_id INT UNSIGNED NOT NULL,
    compra_item_id INT UNSIGNED NOT NULL,
    produto_id INT UNSIGNED NOT NULL,
    quantidade DECIMAL(15,4) NOT NULL,
    custo_unitario DECIMAL(15,4) NOT NULL,
    total DECIMAL(15,2) NOT NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_compra_recebimento_itens_recebimento FOREIGN KEY (recebimento_id, empresa_id) REFERENCES compra_recebimentos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_compra_recebimento_itens_compra_item FOREIGN KEY (compra_item_id, empresa_id) REFERENCES compra_itens (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_compra_recebimento_itens_produto FOREIGN KEY (produto_id, empresa_id) REFERENCES produtos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT uk_compra_recebimento_item UNIQUE (recebimento_id, compra_item_id),
    CONSTRAINT chk_compra_recebimento_item_quantidade CHECK (quantidade > 0),
    CONSTRAINT chk_compra_recebimento_item_custo CHECK (custo_unitario >= 0),
    INDEX idx_compra_recebimento_item_empresa_produto (empresa_id, produto_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissoes (nome, slug, label_slug, modulo, descricao) VALUES
    ('Listagem de Compras', 'compras_index', 'Compras Index', 'compras',
     'Permite acessar a listagem de compras'),
    ('Cadastrar Compra', 'compras_cadastrar', 'Compras Cadastrar', 'compras',
     'Permite cadastrar uma nova compra'),
    ('Editar Compra', 'compras_editar', 'Compras Editar', 'compras',
     'Permite editar uma compra em rascunho'),
    ('Receber Compra', 'compras_receber', 'Compras Receber', 'compras',
     'Permite registrar recebimentos de compras'),
    ('Cancelar Compra', 'compras_cancelar', 'Compras Cancelar', 'compras',
     'Permite cancelar compras e recebimentos'),
    ('Detalhes da Compra', 'compras_detalhes', 'Compras Detalhes', 'compras',
     'Permite visualizar os detalhes de uma compra')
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
      'compras_index', 'compras_cadastrar', 'compras_editar', 'compras_receber', 'compras_cancelar', 'compras_detalhes'
  );
