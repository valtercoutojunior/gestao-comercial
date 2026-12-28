-- =============================================================================
-- 0024 - Financeiro base
--
-- Cria categorias financeiras, contas bancarias e o ledger imutavel de
-- movimentacoes bancarias, com permissoes do modulo.
-- =============================================================================

CREATE TABLE IF NOT EXISTS financeiro_categorias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    nome VARCHAR(150) NOT NULL,
    tipo ENUM('receita', 'despesa') NOT NULL,
    descricao TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL DEFAULT NULL,
    CONSTRAINT fk_financeiro_categorias_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE RESTRICT,
    CONSTRAINT uk_financeiro_categorias_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_financeiro_categoria_empresa_tipo_nome (empresa_id, tipo, nome),
    INDEX idx_financeiro_categoria_empresa_status (empresa_id, status),
    INDEX idx_financeiro_categoria_empresa_deletado (empresa_id, deletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contas_bancarias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    filial_id INT UNSIGNED NULL,
    banco_id INT UNSIGNED NOT NULL,
    agencia VARCHAR(20) NULL,
    numero_conta VARCHAR(30) NULL,
    digito VARCHAR(5) NULL,
    tipo ENUM('corrente', 'poupanca', 'caixa', 'outro') NOT NULL DEFAULT 'corrente',
    titular VARCHAR(200) NULL,
    documento_titular VARCHAR(14) NULL,
    saldo_inicial DECIMAL(15,2) NOT NULL DEFAULT 0,
    data_saldo_inicial DATE NULL,
    observacoes TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL DEFAULT NULL,
    CONSTRAINT fk_contas_bancarias_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE RESTRICT,
    CONSTRAINT fk_contas_bancarias_filial FOREIGN KEY (filial_id, empresa_id) REFERENCES filiais (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_contas_bancarias_banco FOREIGN KEY (banco_id) REFERENCES bancos (id) ON DELETE RESTRICT,
    CONSTRAINT uk_contas_bancarias_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_conta_bancaria_empresa_banco (empresa_id, banco_id),
    INDEX idx_conta_bancaria_empresa_filial (empresa_id, filial_id),
    INDEX idx_conta_bancaria_empresa_status (empresa_id, status),
    INDEX idx_conta_bancaria_empresa_deletado (empresa_id, deletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conta_bancaria_movimentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    conta_bancaria_id INT UNSIGNED NOT NULL,
    tipo ENUM('venda', 'recebimento', 'pagamento', 'devolucao', 'transferencia', 'taxa', 'estorno', 'ajuste') NOT NULL,
    valor DECIMAL(15,2) NOT NULL,
    descricao VARCHAR(255) NULL,
    origem_tipo ENUM('venda_pagamento', 'financeiro_baixa', 'venda_devolucao', 'venda_cancelamento', 'transferencia', 'manual') NOT NULL,
    origem_id INT UNSIGNED NULL,
    estorno_de_id INT UNSIGNED NULL,
    usuario_id INT UNSIGNED NULL,
    data_movimento DATETIME NOT NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_conta_bancaria_mov_conta FOREIGN KEY (conta_bancaria_id, empresa_id) REFERENCES contas_bancarias (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_conta_bancaria_mov_estorno FOREIGN KEY (estorno_de_id, empresa_id) REFERENCES conta_bancaria_movimentos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_conta_bancaria_mov_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_conta_bancaria_mov_id_empresa UNIQUE (id, empresa_id),
    CONSTRAINT chk_conta_bancaria_mov_valor CHECK (valor <> 0),
    INDEX idx_conta_bancaria_mov_conta_data (conta_bancaria_id, data_movimento),
    INDEX idx_conta_bancaria_mov_empresa_data (empresa_id, data_movimento),
    INDEX idx_conta_bancaria_mov_origem (origem_tipo, origem_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissoes (nome, slug, label_slug, modulo, descricao) VALUES
    ('Painel Financeiro', 'financeiro_index', 'Financeiro Index', 'financeiro',
     'Permite acessar o painel financeiro'),
    ('Categorias Financeiras', 'financeiro_categorias', 'Financeiro Categorias', 'financeiro',
     'Permite gerenciar categorias financeiras'),
    ('Contas Bancarias', 'financeiro_contas_bancarias', 'Financeiro Contas Bancarias', 'financeiro',
     'Permite gerenciar contas bancarias'),
    ('Movimentar Contas Bancarias', 'financeiro_movimentar', 'Financeiro Movimentar', 'financeiro',
     'Permite registrar ajustes e transferencias bancarias')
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
      'financeiro_index', 'financeiro_categorias', 'financeiro_contas_bancarias', 'financeiro_movimentar'
  );
