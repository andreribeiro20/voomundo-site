-- ============================================
--  VooMundo - Base de Dados
--  Importar no phpMyAdmin
-- ============================================

CREATE DATABASE IF NOT EXISTS voomundo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE voomundo;

-- Tabela: utilizadores (login)
CREATE TABLE IF NOT EXISTS utilizadores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('admin','cliente') DEFAULT 'cliente',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela: pacotes de viagem
CREATE TABLE IF NOT EXISTS pacotes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    descricao TEXT,
    preco DECIMAL(10,2) NOT NULL,
    duracao VARCHAR(50),
    destino VARCHAR(100),
    imagem VARCHAR(255),
    ativo TINYINT(1) DEFAULT 1,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela: reservas
CREATE TABLE IF NOT EXISTS reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome_cliente VARCHAR(100) NOT NULL,
    email_cliente VARCHAR(150) NOT NULL,
    pacote_id INT,
    pacote_nome VARCHAR(150),
    data_viagem DATE NOT NULL,
    estado ENUM('pendente','confirmada','cancelada') DEFAULT 'pendente',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pacote_id) REFERENCES pacotes(id) ON DELETE SET NULL
);

-- Tabela: contactos
CREATE TABLE IF NOT EXISTS contactos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    mensagem TEXT NOT NULL,
    lido TINYINT(1) DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- Dados iniciais: Admin
-- senha: admin123 (hash bcrypt)
-- ============================================
INSERT INTO utilizadores (nome, email, senha, tipo) VALUES
('Administrador', 'admin@voomundo.pt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- ============================================
-- Dados iniciais: Pacotes
-- ============================================
INSERT INTO pacotes (nome, descricao, preco, duracao, destino) VALUES
('Europa 7 dias',       'Visita Paris, Roma e Madrid com conforto garantido.',           1200.00, '7 dias',  'Europa'),
('Caribe All Inclusive','Resort 5★ com tudo incluído.',                                  1500.00, '10 dias', 'Caribe'),
('Japão Cultural',      'Tradição, modernidade e aventuras únicas.',                     2000.00, '12 dias', 'Japão'),
('Nova Iorque',         'Arranha-céus, cultura vibrante e experiências inesquecíveis.',  2100.00, '8 dias',  'EUA'),
('Santorini',           'Praias deslumbrantes e vilas brancas de sonho.',                1500.00, '7 dias',  'Grécia'),
('Rio de Janeiro',      'Sinta a emoção do Rio: sol, praia e diversão sem fim.',         1320.00, '9 dias',  'Brasil'),
('Paris',               'Paris espera por si: romance, arte e experiências únicas.',     1000.00, '5 dias',  'França');