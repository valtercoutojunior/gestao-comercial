-- =============================================================================
-- 0028 - Financeiro: contas a receber/pagar, parcelas e baixas
--
-- Cria titulos, parcelas, cabecalhos de baixa e itens de baixa, com resumos
-- mantidos em transacao e permissoes complementares do modulo financeiro.
-- =============================================================================

CREATE TABLE IF NOT EXISTS contas_receber (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    filial_id INT UNSIGNED NOT NULL,
    cliente_id INT UNSIGNED NOT NULL,
    venda_id INT UNSIGNED NULL,
    financeiro_categoria_id INT UNSIGNED NULL,
    descricao VARCHAR(255) NOT NULL,
    data_emissao DATE NOT NULL,
    valor_total DECIMAL(15,2) NOT NULL,
    valor_recebido DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('aberta', 'parcialmente_recebida', 'recebida', 'cancelada') NOT NULL DEFAULT 'aberta',
    observacoes TEXT NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_contas_receber_filial FOREIGN KEY (filial_id, empresa_id) REFERENCES filiais (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_contas_receber_cliente FOREIGN KEY (cliente_id, empresa_id) REFERENCES clientes (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_contas_receber_venda FOREIGN KEY (venda_id, empresa_id) REFERENCES vendas (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_contas_receber_categoria FOREIGN KEY (financeiro_categoria_id, empresa_id) REFERENCES financeiro_categorias (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT uk_contas_receber_venda UNIQUE (empresa_id, venda_id),
    CONSTRAINT uk_contas_receber_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_conta_receber_empresa_cliente_status (empresa_id, cliente_id, status),
    INDEX idx_conta_receber_empresa_data (empresa_id, data_emissao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contas_receber_parcelas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    conta_receber_id INT UNSIGNED NOT NULL,
    numero_parcela SMALLINT UNSIGNED NOT NULL,
    data_vencimento DATE NOT NULL,
    valor DECIMAL(15,2) NOT NULL,
    valor_recebido DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('aberta', 'parcialmente_recebida', 'recebida', 'cancelada') NOT NULL DEFAULT 'aberta',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_contas_receber_parcelas_conta FOREIGN KEY (conta_receber_id, empresa_id) REFERENCES contas_receber (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT uk_contas_receber_parcela_numero UNIQUE (conta_receber_id, numero_parcela),
    CONSTRAINT uk_contas_receber_parcela_id_empresa UNIQUE (id, empresa_id),
    CONSTRAINT chk_contas_receber_parcela_valor CHECK (valor > 0),
    INDEX idx_conta_receber_parcela_empresa_vencimento (empresa_id, data_vencimento, status),
    INDEX idx_conta_receber_parcela_empresa_status (empresa_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contas_pagar (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    filial_id INT UNSIGNED NOT NULL,
    fornecedor_id INT UNSIGNED NULL,
    compra_id INT UNSIGNED NULL,
    financeiro_categoria_id INT UNSIGNED NULL,
    descricao VARCHAR(255) NOT NULL,
    data_emissao DATE NOT NULL,
    valor_total DECIMAL(15,2) NOT NULL,
    valor_pago DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('aberta', 'parcialmente_paga', 'paga', 'cancelada') NOT NULL DEFAULT 'aberta',
    observacoes TEXT NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_contas_pagar_filial FOREIGN KEY (filial_id, empresa_id) REFERENCES filiais (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_contas_pagar_fornecedor FOREIGN KEY (fornecedor_id, empresa_id) REFERENCES fornecedores (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_contas_pagar_compra FOREIGN KEY (compra_id, empresa_id) REFERENCES compras (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_contas_pagar_categoria FOREIGN KEY (financeiro_categoria_id, empresa_id) REFERENCES financeiro_categorias (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT uk_contas_pagar_compra UNIQUE (empresa_id, compra_id),
    CONSTRAINT uk_contas_pagar_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_conta_pagar_empresa_fornecedor_status (empresa_id, fornecedor_id, status),
    INDEX idx_conta_pagar_empresa_data (empresa_id, data_emissao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contas_pagar_parcelas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    conta_pagar_id INT UNSIGNED NOT NULL,
    numero_parcela SMALLINT UNSIGNED NOT NULL,
    data_vencimento DATE NOT NULL,
    valor DECIMAL(15,2) NOT NULL,
    valor_pago DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('aberta', 'parcialmente_paga', 'paga', 'cancelada') NOT NULL DEFAULT 'aberta',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_contas_pagar_parcelas_conta FOREIGN KEY (conta_pagar_id, empresa_id) REFERENCES contas_pagar (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT uk_contas_pagar_parcela_numero UNIQUE (conta_pagar_id, numero_parcela),
    CONSTRAINT uk_contas_pagar_parcela_id_empresa UNIQUE (id, empresa_id),
    CONSTRAINT chk_contas_pagar_parcela_valor CHECK (valor > 0),
    INDEX idx_conta_pagar_parcela_empresa_vencimento (empresa_id, data_vencimento, status),
    INDEX idx_conta_pagar_parcela_empresa_status (empresa_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS financeiro_baixas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    filial_id INT UNSIGNED NOT NULL,
    numero INT UNSIGNED NOT NULL,
    tipo ENUM('recebimento', 'pagamento') NOT NULL,
    data_baixa DATETIME NOT NULL,
    valor_total DECIMAL(15,2) NOT NULL,
    forma_pagamento_id INT UNSIGNED NOT NULL,
    conta_bancaria_id INT UNSIGNED NULL,
    caixa_id INT UNSIGNED NULL,
    observacao TEXT NULL,
    usuario_id INT UNSIGNED NULL,
    status ENUM('confirmada', 'estornada') NOT NULL DEFAULT 'confirmada',
    estornada_em DATETIME NULL,
    estornada_por_usuario_id INT UNSIGNED NULL,
    motivo_estorno VARCHAR(255) NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_financeiro_baixas_filial FOREIGN KEY (filial_id, empresa_id) REFERENCES filiais (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_financeiro_baixas_forma FOREIGN KEY (forma_pagamento_id, empresa_id) REFERENCES formas_pagamento (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_financeiro_baixas_conta FOREIGN KEY (conta_bancaria_id, empresa_id) REFERENCES contas_bancarias (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_financeiro_baixas_caixa FOREIGN KEY (caixa_id, empresa_id) REFERENCES caixas (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_financeiro_baixas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT fk_financeiro_baixas_estornada_por FOREIGN KEY (estornada_por_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_financeiro_baixas_numero UNIQUE (empresa_id, numero),
    CONSTRAINT uk_financeiro_baixas_id_empresa UNIQUE (id, empresa_id),
    CONSTRAINT chk_financeiro_baixas_valor CHECK (valor_total > 0),
    CONSTRAINT chk_financeiro_baixas_destino CHECK ((conta_bancaria_id IS NOT NULL) + (caixa_id IS NOT NULL) = 1),
    INDEX idx_financeiro_baixa_empresa_data_tipo (empresa_id, data_baixa, tipo),
    INDEX idx_financeiro_baixa_empresa_status (empresa_id, status),
    INDEX idx_financeiro_baixa_empresa_conta (empresa_id, conta_bancaria_id),
    INDEX idx_financeiro_baixa_empresa_caixa (empresa_id, caixa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS financeiro_baixa_itens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    baixa_id INT UNSIGNED NOT NULL,
    conta_receber_parcela_id INT UNSIGNED NULL,
    conta_pagar_parcela_id INT UNSIGNED NULL,
    valor_principal DECIMAL(15,2) NOT NULL,
    valor_juros DECIMAL(15,2) NOT NULL DEFAULT 0,
    valor_multa DECIMAL(15,2) NOT NULL DEFAULT 0,
    valor_desconto DECIMAL(15,2) NOT NULL DEFAULT 0,
    valor_total DECIMAL(15,2) NOT NULL,
    observacao VARCHAR(255) NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_financeiro_baixa_itens_baixa FOREIGN KEY (baixa_id, empresa_id) REFERENCES financeiro_baixas (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_financeiro_baixa_itens_receber FOREIGN KEY (conta_receber_parcela_id, empresa_id) REFERENCES contas_receber_parcelas (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_financeiro_baixa_itens_pagar FOREIGN KEY (conta_pagar_parcela_id, empresa_id) REFERENCES contas_pagar_parcelas (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT chk_financeiro_baixa_item_principal CHECK (valor_principal > 0),
    CONSTRAINT chk_financeiro_baixa_item_parcela CHECK ((conta_receber_parcela_id IS NOT NULL) + (conta_pagar_parcela_id IS NOT NULL) = 1),
    INDEX idx_financeiro_baixa_item_empresa_baixa (empresa_id, baixa_id),
    INDEX idx_financeiro_baixa_item_empresa_receber (empresa_id, conta_receber_parcela_id),
    INDEX idx_financeiro_baixa_item_empresa_pagar (empresa_id, conta_pagar_parcela_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissoes (nome, slug, label_slug, modulo, descricao) VALUES
    ('Contas a Receber', 'financeiro_contas_receber', 'Financeiro Contas Receber', 'financeiro',
     'Permite gerenciar contas a receber'),
    ('Contas a Pagar', 'financeiro_contas_pagar', 'Financeiro Contas Pagar', 'financeiro',
     'Permite gerenciar contas a pagar'),
    ('Baixar Titulos', 'financeiro_baixar', 'Financeiro Baixar', 'financeiro',
     'Permite registrar recebimentos e pagamentos de parcelas'),
    ('Estornar Baixas', 'financeiro_estornar', 'Financeiro Estornar', 'financeiro',
     'Permite estornar baixas financeiras')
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
      'financeiro_contas_receber', 'financeiro_contas_pagar', 'financeiro_baixar', 'financeiro_estornar'
  );
