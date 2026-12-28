-- =============================================================================
-- 0023 - Estoque
--
-- Cria saldos por deposito/produto, ledger imutavel de movimentacoes,
-- transferencias entre depositos e itens, com permissoes do modulo.
-- =============================================================================

CREATE TABLE IF NOT EXISTS estoque_saldos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    deposito_id INT UNSIGNED NOT NULL,
    produto_id INT UNSIGNED NOT NULL,
    quantidade DECIMAL(15,4) NOT NULL DEFAULT 0,
    custo_medio DECIMAL(15,4) NOT NULL DEFAULT 0,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_estoque_saldos_deposito FOREIGN KEY (deposito_id, empresa_id) REFERENCES depositos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_estoque_saldos_produto FOREIGN KEY (produto_id, empresa_id) REFERENCES produtos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT uk_estoque_saldos_deposito_produto UNIQUE (empresa_id, deposito_id, produto_id),
    CONSTRAINT chk_estoque_saldos_quantidade CHECK (quantidade >= 0),
    CONSTRAINT chk_estoque_saldos_custo CHECK (custo_medio >= 0),
    INDEX idx_estoque_saldo_empresa_produto (empresa_id, produto_id),
    INDEX idx_estoque_saldo_empresa_deposito (empresa_id, deposito_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS estoque_movimentacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    deposito_id INT UNSIGNED NOT NULL,
    produto_id INT UNSIGNED NOT NULL,
    tipo ENUM('entrada', 'saida', 'ajuste', 'transferencia', 'devolucao', 'estorno') NOT NULL,
    quantidade DECIMAL(15,4) NOT NULL,
    custo_unitario DECIMAL(15,4) NULL,
    saldo_anterior DECIMAL(15,4) NOT NULL,
    saldo_posterior DECIMAL(15,4) NOT NULL,
    origem_tipo ENUM('compra_recebimento', 'venda', 'venda_devolucao', 'transferencia', 'ajuste', 'inventario', 'manual') NOT NULL,
    origem_id INT UNSIGNED NULL,
    estorno_de_id INT UNSIGNED NULL,
    usuario_id INT UNSIGNED NULL,
    observacao VARCHAR(255) NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_estoque_mov_deposito FOREIGN KEY (deposito_id, empresa_id) REFERENCES depositos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_estoque_mov_produto FOREIGN KEY (produto_id, empresa_id) REFERENCES produtos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_estoque_mov_estorno FOREIGN KEY (estorno_de_id, empresa_id) REFERENCES estoque_movimentacoes (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_estoque_mov_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_estoque_mov_id_empresa UNIQUE (id, empresa_id),
    CONSTRAINT chk_estoque_mov_quantidade CHECK (quantidade <> 0),
    INDEX idx_estoque_mov_empresa_produto_data (empresa_id, produto_id, cadastrado_em),
    INDEX idx_estoque_mov_empresa_deposito_data (empresa_id, deposito_id, cadastrado_em),
    INDEX idx_estoque_mov_origem (origem_tipo, origem_id),
    INDEX idx_estoque_mov_estorno (estorno_de_id, empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS estoque_transferencias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    numero INT UNSIGNED NOT NULL,
    deposito_origem_id INT UNSIGNED NOT NULL,
    deposito_destino_id INT UNSIGNED NOT NULL,
    status ENUM('rascunho', 'pendente', 'concluida', 'cancelada') NOT NULL DEFAULT 'rascunho',
    data_transferencia DATETIME NULL,
    usuario_solicitante_id INT UNSIGNED NULL,
    usuario_conclusao_id INT UNSIGNED NULL,
    observacao TEXT NULL,
    cancelada_em DATETIME NULL,
    cancelada_por_usuario_id INT UNSIGNED NULL,
    motivo_cancelamento VARCHAR(255) NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_estoque_transf_origem FOREIGN KEY (deposito_origem_id, empresa_id) REFERENCES depositos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_estoque_transf_destino FOREIGN KEY (deposito_destino_id, empresa_id) REFERENCES depositos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_estoque_transf_solicitante FOREIGN KEY (usuario_solicitante_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT fk_estoque_transf_conclusao FOREIGN KEY (usuario_conclusao_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT fk_estoque_transf_cancelada_por FOREIGN KEY (cancelada_por_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_estoque_transf_numero UNIQUE (empresa_id, numero),
    CONSTRAINT uk_estoque_transf_id_empresa UNIQUE (id, empresa_id),
    CONSTRAINT chk_estoque_transf_depositos CHECK (deposito_origem_id <> deposito_destino_id),
    INDEX idx_estoque_transf_empresa_status (empresa_id, status),
    INDEX idx_estoque_transf_empresa_origem (empresa_id, deposito_origem_id),
    INDEX idx_estoque_transf_empresa_destino (empresa_id, deposito_destino_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS estoque_transferencia_itens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    transferencia_id INT UNSIGNED NOT NULL,
    produto_id INT UNSIGNED NOT NULL,
    quantidade DECIMAL(15,4) NOT NULL,
    custo_unitario DECIMAL(15,4) NULL,
    observacao VARCHAR(255) NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_estoque_transf_item_transferencia FOREIGN KEY (transferencia_id, empresa_id) REFERENCES estoque_transferencias (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_estoque_transf_item_produto FOREIGN KEY (produto_id, empresa_id) REFERENCES produtos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT uk_estoque_transf_item_produto UNIQUE (transferencia_id, produto_id),
    CONSTRAINT chk_estoque_transf_item_quantidade CHECK (quantidade > 0),
    INDEX idx_estoque_transf_item_empresa_produto (empresa_id, produto_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissoes (nome, slug, label_slug, modulo, descricao) VALUES
    ('Listagem de Estoque', 'estoque_index', 'Estoque Index', 'estoque',
     'Permite acessar a listagem de saldos de estoque'),
    ('Movimentar Estoque', 'estoque_movimentar', 'Estoque Movimentar', 'estoque',
     'Permite registrar entradas, saidas e ajustes de estoque'),
    ('Transferir Estoque', 'estoque_transferir', 'Estoque Transferir', 'estoque',
     'Permite criar e concluir transferencias entre depositos'),
    ('Ajustar Estoque', 'estoque_ajustar', 'Estoque Ajustar', 'estoque',
     'Permite realizar ajustes e inventarios de estoque')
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
      'estoque_index', 'estoque_movimentar', 'estoque_transferir', 'estoque_ajustar'
  );
