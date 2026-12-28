-- =============================================================================
-- 0022 - Produtos
--
-- Cria produtos e imagens por empresa, com categoria por empresa, unidade
-- global e permissoes do modulo.
-- =============================================================================

CREATE TABLE IF NOT EXISTS produtos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    produto_categoria_id INT UNSIGNED NULL,
    unidade_id INT UNSIGNED NOT NULL,
    codigo VARCHAR(60) NOT NULL,
    codigo_barras VARCHAR(60) NULL,
    nome VARCHAR(200) NOT NULL,
    descricao TEXT NULL,
    tipo ENUM('produto', 'servico') NOT NULL DEFAULT 'produto',
    controla_estoque TINYINT(1) NOT NULL DEFAULT 1,
    preco_custo DECIMAL(15,4) NOT NULL DEFAULT 0,
    preco_venda DECIMAL(15,2) NOT NULL DEFAULT 0,
    estoque_minimo DECIMAL(15,4) NOT NULL DEFAULT 0,
    estoque_maximo DECIMAL(15,4) NULL,
    localizacao VARCHAR(150) NULL,
    observacoes TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL DEFAULT NULL,
    CONSTRAINT fk_produtos_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE RESTRICT,
    CONSTRAINT fk_produtos_categoria FOREIGN KEY (produto_categoria_id, empresa_id) REFERENCES produto_categorias (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_produtos_unidade FOREIGN KEY (unidade_id) REFERENCES unidades (id) ON DELETE RESTRICT,
    CONSTRAINT uk_produtos_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_produto_empresa_codigo (empresa_id, codigo),
    INDEX idx_produto_empresa_codigo_barras (empresa_id, codigo_barras),
    INDEX idx_produto_empresa_nome (empresa_id, nome),
    INDEX idx_produto_empresa_categoria (empresa_id, produto_categoria_id),
    INDEX idx_produto_empresa_status (empresa_id, status),
    INDEX idx_produto_empresa_deletado (empresa_id, deletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produto_imagens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    produto_id INT UNSIGNED NOT NULL,
    arquivo VARCHAR(255) NOT NULL,
    nome_original VARCHAR(255) NULL,
    mime VARCHAR(100) NULL,
    tamanho INT UNSIGNED NULL,
    ordem SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    principal TINYINT(1) NOT NULL DEFAULT 0,
    texto_alternativo VARCHAR(200) NULL,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_produto_imagens_produto FOREIGN KEY (produto_id, empresa_id) REFERENCES produtos (id, empresa_id) ON DELETE RESTRICT,
    INDEX idx_produto_imagem_empresa_produto_ordem (empresa_id, produto_id, ordem)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissoes (nome, slug, label_slug, modulo, descricao) VALUES
    ('Listagem de Produtos', 'produtos_index', 'Produtos Index', 'produtos',
     'Permite acessar a listagem de produtos'),
    ('Cadastrar Produto', 'produtos_cadastrar', 'Produtos Cadastrar', 'produtos',
     'Permite cadastrar um novo produto'),
    ('Editar Produto', 'produtos_editar', 'Produtos Editar', 'produtos',
     'Permite editar um produto existente'),
    ('Detalhes do Produto', 'produtos_detalhes', 'Produtos Detalhes', 'produtos',
     'Permite visualizar os detalhes de um produto'),
    ('Excluir Produto', 'produtos_deletar', 'Produtos Deletar', 'produtos',
     'Permite mover, restaurar e excluir produtos')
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
      'produtos_index', 'produtos_cadastrar', 'produtos_editar', 'produtos_detalhes', 'produtos_deletar'
  );
