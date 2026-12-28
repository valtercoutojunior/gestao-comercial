-- =============================================================================
-- 0031 - Produtos completo: subcategorias, marcas, preco promocional,
--        miniaturas e historico de precos
-- =============================================================================

ALTER TABLE produto_categorias
    ADD COLUMN parent_id INT UNSIGNED NULL AFTER empresa_id,
    ADD CONSTRAINT fk_produto_categorias_parent
        FOREIGN KEY (parent_id, empresa_id) REFERENCES produto_categorias (id, empresa_id)
        ON DELETE RESTRICT,
    ADD INDEX idx_produto_categoria_empresa_parent (empresa_id, parent_id);

CREATE TABLE IF NOT EXISTS produto_marcas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    nome VARCHAR(150) NOT NULL,
    descricao TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL DEFAULT NULL,
    CONSTRAINT fk_produto_marcas_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE RESTRICT,
    CONSTRAINT uk_produto_marcas_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_produto_marca_empresa_nome (empresa_id, nome),
    INDEX idx_produto_marca_empresa_status (empresa_id, status),
    INDEX idx_produto_marca_empresa_deletado (empresa_id, deletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE produtos
    ADD COLUMN produto_marca_id INT UNSIGNED NULL AFTER produto_categoria_id,
    ADD COLUMN preco_promocional DECIMAL(15,2) NULL DEFAULT NULL AFTER preco_venda,
    ADD COLUMN promocao_inicio DATETIME NULL DEFAULT NULL AFTER preco_promocional,
    ADD COLUMN promocao_fim DATETIME NULL DEFAULT NULL AFTER promocao_inicio,
    ADD CONSTRAINT fk_produtos_marca
        FOREIGN KEY (produto_marca_id, empresa_id) REFERENCES produto_marcas (id, empresa_id)
        ON DELETE RESTRICT,
    ADD INDEX idx_produto_empresa_marca (empresa_id, produto_marca_id),
    ADD INDEX idx_produto_empresa_promocao (empresa_id, preco_promocional, promocao_inicio, promocao_fim);

ALTER TABLE produto_imagens
    ADD COLUMN miniatura VARCHAR(255) NULL DEFAULT NULL AFTER arquivo;

CREATE TABLE IF NOT EXISTS produto_preco_historico (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    produto_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NULL,
    preco_custo_anterior DECIMAL(15,4) NULL DEFAULT NULL,
    preco_custo_novo DECIMAL(15,4) NOT NULL DEFAULT 0,
    preco_venda_anterior DECIMAL(15,2) NULL DEFAULT NULL,
    preco_venda_novo DECIMAL(15,2) NOT NULL DEFAULT 0,
    preco_promocional_anterior DECIMAL(15,2) NULL DEFAULT NULL,
    preco_promocional_novo DECIMAL(15,2) NULL DEFAULT NULL,
    motivo VARCHAR(255) NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_produto_preco_hist_produto
        FOREIGN KEY (produto_id, empresa_id) REFERENCES produtos (id, empresa_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_produto_preco_hist_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE SET NULL,
    INDEX idx_produto_preco_hist_produto_data (empresa_id, produto_id, cadastrado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissoes (nome, slug, label_slug, modulo, descricao) VALUES
    ('Listagem de Marcas', 'produto_marcas_index', 'Produto Marcas Index', 'produto_marcas',
     'Permite acessar a listagem de marcas de produtos'),
    ('Cadastrar Marca', 'produto_marcas_cadastrar', 'Produto Marcas Cadastrar', 'produto_marcas',
     'Permite cadastrar uma nova marca de produto'),
    ('Editar Marca', 'produto_marcas_editar', 'Produto Marcas Editar', 'produto_marcas',
     'Permite editar uma marca de produto existente'),
    ('Detalhes da Marca', 'produto_marcas_detalhes', 'Produto Marcas Detalhes', 'produto_marcas',
     'Permite visualizar os detalhes de uma marca de produto'),
    ('Excluir Marca', 'produto_marcas_deletar', 'Produto Marcas Deletar', 'produto_marcas',
     'Permite mover, restaurar e excluir marcas de produtos'),
    ('Importar Produtos CSV', 'produtos_importar', 'Produtos Importar', 'produtos',
     'Permite importar produtos via arquivo CSV'),
    ('Exportar Produtos CSV', 'produtos_exportar', 'Produtos Exportar', 'produtos',
     'Permite exportar produtos em arquivo CSV')
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    label_slug = VALUES(label_slug),
    modulo = VALUES(modulo),
    descricao = VALUES(descricao);

INSERT IGNORE INTO nivel_permissoes (nivel_id, permissao_id)
SELECT n.id, p.id
FROM niveis_acesso n
CROSS JOIN permissoes p
WHERE n.slug IN ('super_administrador', 'administrador', 'gerente', 'estoquista')
  AND p.slug IN (
      'produto_marcas_index', 'produto_marcas_cadastrar', 'produto_marcas_editar',
      'produto_marcas_detalhes', 'produto_marcas_deletar',
      'produtos_importar', 'produtos_exportar'
  );
