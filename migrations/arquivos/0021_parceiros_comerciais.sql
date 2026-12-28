-- =============================================================================
-- 0021 - Parceiros comerciais
--
-- Cria clientes, fornecedores, enderecos e contatos por empresa, com
-- isolamento por FKs compostas e permissoes dos modulos.
-- =============================================================================

CREATE TABLE IF NOT EXISTS clientes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    codigo VARCHAR(30) NULL,
    tipo_pessoa ENUM('fisica', 'juridica') NOT NULL,
    nome VARCHAR(200) NOT NULL,
    nome_fantasia VARCHAR(200) NULL,
    cpf VARCHAR(11) NULL,
    cnpj VARCHAR(14) NULL,
    rg VARCHAR(20) NULL,
    inscricao_estadual VARCHAR(30) NULL,
    inscricao_municipal VARCHAR(30) NULL,
    data_nascimento DATE NULL,
    email VARCHAR(150) NULL,
    telefone VARCHAR(20) NULL,
    celular VARCHAR(20) NULL,
    whatsapp VARCHAR(20) NULL,
    site VARCHAR(200) NULL,
    responsavel_usuario_id INT UNSIGNED NULL,
    observacoes TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL DEFAULT NULL,
    CONSTRAINT fk_clientes_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE RESTRICT,
    CONSTRAINT fk_clientes_responsavel FOREIGN KEY (responsavel_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_clientes_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_cliente_empresa_nome (empresa_id, nome),
    INDEX idx_cliente_empresa_cpf (empresa_id, cpf),
    INDEX idx_cliente_empresa_cnpj (empresa_id, cnpj),
    INDEX idx_cliente_empresa_status (empresa_id, status),
    INDEX idx_cliente_empresa_deletado (empresa_id, deletado_em),
    INDEX idx_cliente_responsavel (responsavel_usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cliente_enderecos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    cliente_id INT UNSIGNED NOT NULL,
    tipo ENUM('principal', 'cobranca', 'entrega', 'outro') NOT NULL DEFAULT 'principal',
    cep VARCHAR(9) NULL,
    logradouro VARCHAR(150) NOT NULL,
    numero VARCHAR(10) NOT NULL,
    complemento VARCHAR(150) NULL,
    bairro VARCHAR(100) NOT NULL,
    cidade VARCHAR(100) NOT NULL,
    uf CHAR(2) NOT NULL,
    pais VARCHAR(100) NOT NULL DEFAULT 'Brasil',
    referencia VARCHAR(150) NULL,
    principal TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL DEFAULT NULL,
    CONSTRAINT fk_cliente_enderecos_cliente FOREIGN KEY (cliente_id, empresa_id) REFERENCES clientes (id, empresa_id) ON DELETE RESTRICT,
    INDEX idx_cliente_endereco_empresa_cliente (empresa_id, cliente_id),
    INDEX idx_cliente_endereco_cliente_principal (cliente_id, principal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cliente_contatos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    cliente_id INT UNSIGNED NOT NULL,
    nome VARCHAR(150) NOT NULL,
    cargo VARCHAR(100) NULL,
    departamento VARCHAR(100) NULL,
    email VARCHAR(150) NULL,
    telefone VARCHAR(20) NULL,
    celular VARCHAR(20) NULL,
    principal TINYINT(1) NOT NULL DEFAULT 0,
    observacoes TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL DEFAULT NULL,
    CONSTRAINT fk_cliente_contatos_cliente FOREIGN KEY (cliente_id, empresa_id) REFERENCES clientes (id, empresa_id) ON DELETE RESTRICT,
    INDEX idx_cliente_contato_empresa_cliente (empresa_id, cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fornecedores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    codigo VARCHAR(30) NULL,
    tipo_pessoa ENUM('fisica', 'juridica') NOT NULL,
    nome VARCHAR(200) NOT NULL,
    nome_fantasia VARCHAR(200) NULL,
    cpf VARCHAR(11) NULL,
    cnpj VARCHAR(14) NULL,
    rg VARCHAR(20) NULL,
    inscricao_estadual VARCHAR(30) NULL,
    inscricao_municipal VARCHAR(30) NULL,
    email VARCHAR(150) NULL,
    telefone VARCHAR(20) NULL,
    celular VARCHAR(20) NULL,
    whatsapp VARCHAR(20) NULL,
    site VARCHAR(200) NULL,
    responsavel_usuario_id INT UNSIGNED NULL,
    prazo_entrega_dias SMALLINT UNSIGNED NULL,
    observacoes TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL DEFAULT NULL,
    CONSTRAINT fk_fornecedores_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE RESTRICT,
    CONSTRAINT fk_fornecedores_responsavel FOREIGN KEY (responsavel_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_fornecedores_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_fornecedor_empresa_nome (empresa_id, nome),
    INDEX idx_fornecedor_empresa_cpf (empresa_id, cpf),
    INDEX idx_fornecedor_empresa_cnpj (empresa_id, cnpj),
    INDEX idx_fornecedor_empresa_status (empresa_id, status),
    INDEX idx_fornecedor_empresa_deletado (empresa_id, deletado_em),
    INDEX idx_fornecedor_responsavel (responsavel_usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fornecedor_enderecos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    fornecedor_id INT UNSIGNED NOT NULL,
    tipo ENUM('principal', 'cobranca', 'entrega', 'outro') NOT NULL DEFAULT 'principal',
    cep VARCHAR(9) NULL,
    logradouro VARCHAR(150) NOT NULL,
    numero VARCHAR(10) NOT NULL,
    complemento VARCHAR(150) NULL,
    bairro VARCHAR(100) NOT NULL,
    cidade VARCHAR(100) NOT NULL,
    uf CHAR(2) NOT NULL,
    pais VARCHAR(100) NOT NULL DEFAULT 'Brasil',
    referencia VARCHAR(150) NULL,
    principal TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL DEFAULT NULL,
    CONSTRAINT fk_fornecedor_enderecos_fornecedor FOREIGN KEY (fornecedor_id, empresa_id) REFERENCES fornecedores (id, empresa_id) ON DELETE RESTRICT,
    INDEX idx_fornecedor_endereco_empresa_fornecedor (empresa_id, fornecedor_id),
    INDEX idx_fornecedor_endereco_fornecedor_principal (fornecedor_id, principal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fornecedor_contatos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    fornecedor_id INT UNSIGNED NOT NULL,
    nome VARCHAR(150) NOT NULL,
    cargo VARCHAR(100) NULL,
    departamento VARCHAR(100) NULL,
    email VARCHAR(150) NULL,
    telefone VARCHAR(20) NULL,
    celular VARCHAR(20) NULL,
    principal TINYINT(1) NOT NULL DEFAULT 0,
    observacoes TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL DEFAULT NULL,
    CONSTRAINT fk_fornecedor_contatos_fornecedor FOREIGN KEY (fornecedor_id, empresa_id) REFERENCES fornecedores (id, empresa_id) ON DELETE RESTRICT,
    INDEX idx_fornecedor_contato_empresa_fornecedor (empresa_id, fornecedor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissoes (nome, slug, label_slug, modulo, descricao) VALUES
    ('Listagem de Clientes', 'clientes_index', 'Clientes Index', 'clientes',
     'Permite acessar a listagem de clientes'),
    ('Cadastrar Cliente', 'clientes_cadastrar', 'Clientes Cadastrar', 'clientes',
     'Permite cadastrar um novo cliente'),
    ('Editar Cliente', 'clientes_editar', 'Clientes Editar', 'clientes',
     'Permite editar um cliente existente'),
    ('Detalhes do Cliente', 'clientes_detalhes', 'Clientes Detalhes', 'clientes',
     'Permite visualizar os detalhes de um cliente'),
    ('Excluir Cliente', 'clientes_deletar', 'Clientes Deletar', 'clientes',
     'Permite mover, restaurar e excluir clientes'),

    ('Listagem de Fornecedores', 'fornecedores_index', 'Fornecedores Index', 'fornecedores',
     'Permite acessar a listagem de fornecedores'),
    ('Cadastrar Fornecedor', 'fornecedores_cadastrar', 'Fornecedores Cadastrar', 'fornecedores',
     'Permite cadastrar um novo fornecedor'),
    ('Editar Fornecedor', 'fornecedores_editar', 'Fornecedores Editar', 'fornecedores',
     'Permite editar um fornecedor existente'),
    ('Detalhes do Fornecedor', 'fornecedores_detalhes', 'Fornecedores Detalhes', 'fornecedores',
     'Permite visualizar os detalhes de um fornecedor'),
    ('Excluir Fornecedor', 'fornecedores_deletar', 'Fornecedores Deletar', 'fornecedores',
     'Permite mover, restaurar e excluir fornecedores')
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
      'clientes_index', 'clientes_cadastrar', 'clientes_editar', 'clientes_detalhes', 'clientes_deletar',
      'fornecedores_index', 'fornecedores_cadastrar', 'fornecedores_editar', 'fornecedores_detalhes', 'fornecedores_deletar'
  );
