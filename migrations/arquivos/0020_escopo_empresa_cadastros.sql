-- =============================================================================
-- 0020 - Escopo por empresa nos cadastros basicos e contexto em auditoria/logs
--
-- Adiciona empresa_id aos cadastros da Fase 3, faz backfill com a empresa
-- padrao, aplica NOT NULL/FKs/indices e acrescenta os novos campos de formas e
-- condicoes de pagamento.
-- =============================================================================

SET @empresa_padrao_id = (SELECT id FROM empresas ORDER BY id LIMIT 1);

ALTER TABLE produto_categorias
    ADD COLUMN empresa_id INT UNSIGNED NULL AFTER id;

UPDATE produto_categorias
SET empresa_id = @empresa_padrao_id
WHERE empresa_id IS NULL;

ALTER TABLE produto_categorias
    MODIFY COLUMN empresa_id INT UNSIGNED NOT NULL,
    ADD CONSTRAINT fk_produto_categorias_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE RESTRICT,
    ADD UNIQUE KEY uk_produto_categorias_id_empresa (id, empresa_id),
    ADD INDEX idx_produto_categoria_empresa_nome (empresa_id, nome),
    ADD INDEX idx_produto_categoria_empresa_status (empresa_id, status),
    ADD INDEX idx_produto_categoria_empresa_deletado (empresa_id, deletado_em);

ALTER TABLE formas_pagamento
    ADD COLUMN empresa_id INT UNSIGNED NULL AFTER id,
    ADD COLUMN tipo ENUM('dinheiro', 'pix', 'cartao_credito', 'cartao_debito', 'boleto', 'transferencia', 'cheque', 'outro') NOT NULL DEFAULT 'outro' AFTER descricao;

UPDATE formas_pagamento
SET empresa_id = @empresa_padrao_id
WHERE empresa_id IS NULL;

ALTER TABLE formas_pagamento
    MODIFY COLUMN empresa_id INT UNSIGNED NOT NULL,
    ADD CONSTRAINT fk_formas_pagamento_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE RESTRICT,
    ADD UNIQUE KEY uk_formas_pagamento_id_empresa (id, empresa_id),
    ADD INDEX idx_forma_pagamento_empresa_nome (empresa_id, nome),
    ADD INDEX idx_forma_pagamento_empresa_tipo (empresa_id, tipo),
    ADD INDEX idx_forma_pagamento_empresa_status (empresa_id, status),
    ADD INDEX idx_forma_pagamento_empresa_deletado (empresa_id, deletado_em);

ALTER TABLE condicoes_pagamento
    ADD COLUMN empresa_id INT UNSIGNED NULL AFTER id,
    ADD COLUMN quantidade_parcelas SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER descricao,
    ADD COLUMN dias_primeira_parcela SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER quantidade_parcelas,
    ADD COLUMN intervalo_dias SMALLINT UNSIGNED NOT NULL DEFAULT 30 AFTER dias_primeira_parcela;

UPDATE condicoes_pagamento
SET empresa_id = @empresa_padrao_id
WHERE empresa_id IS NULL;

ALTER TABLE condicoes_pagamento
    MODIFY COLUMN empresa_id INT UNSIGNED NOT NULL,
    ADD CONSTRAINT fk_condicoes_pagamento_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE RESTRICT,
    ADD UNIQUE KEY uk_condicoes_pagamento_id_empresa (id, empresa_id),
    ADD INDEX idx_condicao_pagamento_empresa_nome (empresa_id, nome),
    ADD INDEX idx_condicao_pagamento_empresa_status (empresa_id, status),
    ADD INDEX idx_condicao_pagamento_empresa_deletado (empresa_id, deletado_em);

