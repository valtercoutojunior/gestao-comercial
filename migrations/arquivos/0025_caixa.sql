-- =============================================================================
-- 0025 - Caixa
--
-- Cria sessoes de caixa por filial e o ledger imutavel de movimentos em
-- dinheiro, com permissoes do modulo.
-- =============================================================================

CREATE TABLE IF NOT EXISTS caixas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    filial_id INT UNSIGNED NOT NULL,
    identificacao VARCHAR(60) NOT NULL,
    usuario_abertura_id INT UNSIGNED NULL,
    usuario_fechamento_id INT UNSIGNED NULL,
    data_abertura DATETIME NOT NULL,
    data_fechamento DATETIME NULL,
    valor_abertura DECIMAL(15,2) NOT NULL DEFAULT 0,
    valor_fechamento_sistema DECIMAL(15,2) NULL,
    valor_fechamento_informado DECIMAL(15,2) NULL,
    diferenca DECIMAL(15,2) NULL,
    status ENUM('aberto', 'fechado', 'cancelado') NOT NULL DEFAULT 'aberto',
    observacao TEXT NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_caixas_filial FOREIGN KEY (filial_id, empresa_id) REFERENCES filiais (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_caixas_usuario_abertura FOREIGN KEY (usuario_abertura_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT fk_caixas_usuario_fechamento FOREIGN KEY (usuario_fechamento_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_caixas_id_empresa UNIQUE (id, empresa_id),
    CONSTRAINT chk_caixas_valor_abertura CHECK (valor_abertura >= 0),
    INDEX idx_caixa_empresa_filial_status (empresa_id, filial_id, status),
    INDEX idx_caixa_empresa_status (empresa_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS caixa_movimentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    caixa_id INT UNSIGNED NOT NULL,
    tipo ENUM('venda', 'recebimento', 'pagamento', 'devolucao', 'suprimento', 'sangria', 'despesa', 'estorno', 'ajuste') NOT NULL,
    valor DECIMAL(15,2) NOT NULL,
    descricao VARCHAR(255) NULL,
    origem_tipo ENUM('venda_pagamento', 'financeiro_baixa', 'venda_devolucao', 'venda_cancelamento', 'manual') NOT NULL,
    origem_id INT UNSIGNED NULL,
    estorno_de_id INT UNSIGNED NULL,
    usuario_id INT UNSIGNED NULL,
    data_movimento DATETIME NOT NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_caixa_mov_caixa FOREIGN KEY (caixa_id, empresa_id) REFERENCES caixas (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_caixa_mov_estorno FOREIGN KEY (estorno_de_id, empresa_id) REFERENCES caixa_movimentos (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_caixa_mov_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_caixa_mov_id_empresa UNIQUE (id, empresa_id),
    CONSTRAINT chk_caixa_mov_valor CHECK (valor <> 0),
    INDEX idx_caixa_mov_caixa_data (caixa_id, data_movimento),
    INDEX idx_caixa_mov_empresa_data (empresa_id, data_movimento),
    INDEX idx_caixa_mov_origem (origem_tipo, origem_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissoes (nome, slug, label_slug, modulo, descricao) VALUES
    ('Listagem de Caixas', 'caixas_index', 'Caixas Index', 'caixas',
     'Permite acessar a listagem de sessoes de caixa'),
    ('Abrir Caixa', 'caixas_abrir', 'Caixas Abrir', 'caixas',
     'Permite abrir uma sessao de caixa'),
    ('Fechar Caixa', 'caixas_fechar', 'Caixas Fechar', 'caixas',
     'Permite fechar uma sessao de caixa'),
    ('Movimentar Caixa', 'caixas_movimentar', 'Caixas Movimentar', 'caixas',
     'Permite registrar suprimentos, sangrias, despesas e ajustes de caixa'),
    ('Estornar Caixa', 'caixas_estornar', 'Caixas Estornar', 'caixas',
     'Permite estornar movimentos de caixa')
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
      'caixas_index', 'caixas_abrir', 'caixas_fechar', 'caixas_movimentar', 'caixas_estornar'
  );
