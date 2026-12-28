-- =============================================================================
-- 0019 - Nucleo multiempresa
--
-- Cria empresas, filiais, depositos, vinculos de acesso, configuracoes,
-- sequencias, contexto em auditoria/logs e permissoes basicas. Tambem cria a
-- empresa/filial/deposito padrao e vincula administradores existentes.
-- =============================================================================

CREATE TABLE IF NOT EXISTS empresas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    razao_social VARCHAR(200) NOT NULL,
    nome_fantasia VARCHAR(200) NULL,
    cnpj VARCHAR(14) NULL,
    inscricao_estadual VARCHAR(30) NULL,
    inscricao_municipal VARCHAR(30) NULL,
    regime_tributario ENUM('mei', 'simples_nacional', 'lucro_presumido', 'lucro_real', 'outro') NULL,
    email VARCHAR(150) NULL,
    telefone VARCHAR(20) NULL,
    cep VARCHAR(9) NULL,
    logradouro VARCHAR(150) NULL,
    numero VARCHAR(10) NULL,
    complemento VARCHAR(150) NULL,
    bairro VARCHAR(100) NULL,
    cidade VARCHAR(100) NULL,
    uf CHAR(2) NULL,
    observacoes TEXT NULL,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL DEFAULT NULL,
    INDEX idx_empresa_cnpj (cnpj),
    INDEX idx_empresa_status (status),
    INDEX idx_empresa_deletado (deletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS filiais (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    codigo VARCHAR(20) NOT NULL,
    nome VARCHAR(150) NOT NULL,
    cnpj VARCHAR(14) NULL,
    inscricao_estadual VARCHAR(30) NULL,
    telefone VARCHAR(20) NULL,
    email VARCHAR(150) NULL,
    cep VARCHAR(9) NULL,
    logradouro VARCHAR(150) NULL,
    numero VARCHAR(10) NULL,
    complemento VARCHAR(150) NULL,
    bairro VARCHAR(100) NULL,
    cidade VARCHAR(100) NULL,
    uf CHAR(2) NULL,
    responsavel_usuario_id INT UNSIGNED NULL,
    matriz TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL DEFAULT NULL,
    CONSTRAINT fk_filiais_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE RESTRICT,
    CONSTRAINT fk_filiais_responsavel FOREIGN KEY (responsavel_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_filiais_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_filial_empresa_status (empresa_id, status),
    INDEX idx_filial_empresa_deletado (empresa_id, deletado_em),
    INDEX idx_filial_responsavel (responsavel_usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS depositos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    filial_id INT UNSIGNED NOT NULL,
    codigo VARCHAR(20) NOT NULL,
    nome VARCHAR(150) NOT NULL,
    tipo ENUM('estoque', 'loja', 'avaria', 'devolucao', 'outro') NOT NULL DEFAULT 'estoque',
    localizacao VARCHAR(200) NULL,
    responsavel_usuario_id INT UNSIGNED NULL,
    padrao TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL DEFAULT NULL,
    CONSTRAINT fk_depositos_filial FOREIGN KEY (filial_id, empresa_id) REFERENCES filiais (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT fk_depositos_responsavel FOREIGN KEY (responsavel_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT uk_depositos_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_deposito_empresa_filial (empresa_id, filial_id),
    INDEX idx_deposito_empresa_status (empresa_id, status),
    INDEX idx_deposito_empresa_deletado (empresa_id, deletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuario_empresas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    empresa_id INT UNSIGNED NOT NULL,
    acesso_todas_filiais TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuario_empresas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_usuario_empresas_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE RESTRICT,
    CONSTRAINT uk_usuario_empresas_usuario_empresa UNIQUE (usuario_id, empresa_id),
    CONSTRAINT uk_usuario_empresas_id_empresa UNIQUE (id, empresa_id),
    INDEX idx_usuario_empresa_status (empresa_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuario_filiais (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_empresa_id INT UNSIGNED NOT NULL,
    empresa_id INT UNSIGNED NOT NULL,
    filial_id INT UNSIGNED NOT NULL,
    status ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo',
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuario_filiais_vinculo FOREIGN KEY (usuario_empresa_id, empresa_id) REFERENCES usuario_empresas (id, empresa_id) ON DELETE CASCADE,
    CONSTRAINT fk_usuario_filiais_filial FOREIGN KEY (filial_id, empresa_id) REFERENCES filiais (id, empresa_id) ON DELETE RESTRICT,
    CONSTRAINT uk_usuario_filiais_vinculo_filial UNIQUE (usuario_empresa_id, filial_id),
    INDEX idx_usuario_filial_empresa_filial (empresa_id, filial_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS empresa_configuracoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    chave VARCHAR(100) NOT NULL,
    valor TEXT NULL,
    tipo ENUM('texto', 'numero', 'decimal', 'booleano', 'json') NOT NULL DEFAULT 'texto',
    descricao VARCHAR(255) NULL,
    autoload TINYINT(1) NOT NULL DEFAULT 0,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_empresa_configuracoes_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE RESTRICT,
    CONSTRAINT uk_empresa_configuracoes_chave UNIQUE (empresa_id, chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS empresa_sequencias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    tipo_documento VARCHAR(40) NOT NULL,
    ultimo_numero INT UNSIGNED NOT NULL DEFAULT 0,
    cadastrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_empresa_sequencias_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE RESTRICT,
    CONSTRAINT uk_empresa_sequencias_tipo UNIQUE (empresa_id, tipo_documento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE auditoria
    ADD COLUMN empresa_id INT UNSIGNED NULL AFTER usuario_id,
    ADD COLUMN filial_id INT UNSIGNED NULL AFTER empresa_id,
    ADD CONSTRAINT fk_auditoria_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_auditoria_filial FOREIGN KEY (filial_id) REFERENCES filiais (id) ON DELETE SET NULL,
    ADD INDEX idx_auditoria_empresa_data (empresa_id, cadastrado_em),
    ADD INDEX idx_auditoria_filial (filial_id);

ALTER TABLE logs_atividade
    ADD COLUMN empresa_id INT UNSIGNED NULL AFTER usuario_id,
    ADD COLUMN filial_id INT UNSIGNED NULL AFTER empresa_id,
    ADD CONSTRAINT fk_logs_atividade_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_logs_atividade_filial FOREIGN KEY (filial_id) REFERENCES filiais (id) ON DELETE SET NULL,
    ADD INDEX idx_logs_atividade_empresa_data (empresa_id, cadastrado_em),
    ADD INDEX idx_logs_atividade_filial (filial_id);

INSERT INTO empresas (razao_social, nome_fantasia, status, cadastrado_em, atualizado_em)
SELECT 'Empresa Principal', 'Empresa Principal', 'ativa', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM empresas);

SET @empresa_padrao_id = (SELECT id FROM empresas ORDER BY id LIMIT 1);

INSERT INTO filiais (empresa_id, codigo, nome, matriz, status, cadastrado_em, atualizado_em)
SELECT @empresa_padrao_id, 'MATRIZ', 'Matriz', 1, 'ativa', NOW(), NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM filiais WHERE empresa_id = @empresa_padrao_id
);

SET @filial_padrao_id = (
    SELECT id FROM filiais WHERE empresa_id = @empresa_padrao_id ORDER BY id LIMIT 1
);

INSERT INTO depositos (empresa_id, filial_id, codigo, nome, tipo, padrao, status, cadastrado_em, atualizado_em)
SELECT @empresa_padrao_id, @filial_padrao_id, 'PADRAO', 'Deposito Padrao', 'estoque', 1, 'ativa', NOW(), NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM depositos
    WHERE empresa_id = @empresa_padrao_id AND filial_id = @filial_padrao_id
);

INSERT IGNORE INTO empresa_sequencias (empresa_id, tipo_documento, ultimo_numero, cadastrado_em, atualizado_em) VALUES
    (@empresa_padrao_id, 'compra', 0, NOW(), NOW()),
    (@empresa_padrao_id, 'compra_recebimento', 0, NOW(), NOW()),
    (@empresa_padrao_id, 'orcamento', 0, NOW(), NOW()),
    (@empresa_padrao_id, 'venda', 0, NOW(), NOW()),
    (@empresa_padrao_id, 'venda_devolucao', 0, NOW(), NOW()),
    (@empresa_padrao_id, 'transferencia', 0, NOW(), NOW()),
    (@empresa_padrao_id, 'baixa', 0, NOW(), NOW());

INSERT IGNORE INTO usuario_empresas (usuario_id, empresa_id, acesso_todas_filiais, status, cadastrado_em, atualizado_em)
SELECT DISTINCT u.id, @empresa_padrao_id, 1, 'ativo', NOW(), NOW()
FROM usuarios u
INNER JOIN usuario_niveis un ON un.usuario_id = u.id
INNER JOIN niveis_acesso n ON n.id = un.nivel_id
WHERE n.slug IN ('super_administrador', 'administrador')
  AND u.deletado_em IS NULL;

INSERT INTO permissoes (nome, slug, label_slug, modulo, descricao) VALUES
    ('Listagem de Empresas', 'empresas_index', 'Empresas Index', 'empresas',
     'Permite acessar a listagem de empresas'),
    ('Cadastrar Empresa', 'empresas_cadastrar', 'Empresas Cadastrar', 'empresas',
     'Permite cadastrar uma nova empresa'),
    ('Editar Empresa', 'empresas_editar', 'Empresas Editar', 'empresas',
     'Permite editar uma empresa existente'),
    ('Detalhes da Empresa', 'empresas_detalhes', 'Empresas Detalhes', 'empresas',
     'Permite visualizar os detalhes de uma empresa'),
    ('Excluir Empresa', 'empresas_deletar', 'Empresas Deletar', 'empresas',
     'Permite mover, restaurar e excluir empresas'),

    ('Listagem de Filiais', 'filiais_index', 'Filiais Index', 'filiais',
     'Permite acessar a listagem de filiais'),
    ('Cadastrar Filial', 'filiais_cadastrar', 'Filiais Cadastrar', 'filiais',
     'Permite cadastrar uma nova filial'),
    ('Editar Filial', 'filiais_editar', 'Filiais Editar', 'filiais',
     'Permite editar uma filial existente'),
    ('Detalhes da Filial', 'filiais_detalhes', 'Filiais Detalhes', 'filiais',
     'Permite visualizar os detalhes de uma filial'),
    ('Excluir Filial', 'filiais_deletar', 'Filiais Deletar', 'filiais',
     'Permite mover, restaurar e excluir filiais'),

    ('Listagem de Depositos', 'depositos_index', 'Depositos Index', 'depositos',
     'Permite acessar a listagem de depositos'),
    ('Cadastrar Deposito', 'depositos_cadastrar', 'Depositos Cadastrar', 'depositos',
     'Permite cadastrar um novo deposito'),
    ('Editar Deposito', 'depositos_editar', 'Depositos Editar', 'depositos',
     'Permite editar um deposito existente'),
    ('Detalhes do Deposito', 'depositos_detalhes', 'Depositos Detalhes', 'depositos',
     'Permite visualizar os detalhes de um deposito'),
    ('Excluir Deposito', 'depositos_deletar', 'Depositos Deletar', 'depositos',
     'Permite mover, restaurar e excluir depositos')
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
      'empresas_index', 'empresas_cadastrar', 'empresas_editar', 'empresas_detalhes', 'empresas_deletar',
      'filiais_index', 'filiais_cadastrar', 'filiais_editar', 'filiais_detalhes', 'filiais_deletar',
      'depositos_index', 'depositos_cadastrar', 'depositos_editar', 'depositos_detalhes', 'depositos_deletar'
  );
