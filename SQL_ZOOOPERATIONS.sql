-- 1. Criar o banco de dados
CREATE DATABASE IF NOT EXISTS sql_zoooperations CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

-- 2. Selecionar o banco de dados
USE sql_zoooperations;

-- 3. Criar tabela de usuários
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    endereco VARCHAR(255),
    senha VARCHAR(255) NOT NULL,
    nivel_acesso ENUM('visitante','admin') DEFAULT 'visitante',
    data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 4. Criar tabela de mapas
CREATE TABLE IF NOT EXISTS mapas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nome_mapa VARCHAR(100) NOT NULL,
    imagem_mapa VARCHAR(255),
    data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- 5. Criar tabela de animais
CREATE TABLE IF NOT EXISTS animais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mapa_id INT NOT NULL,
    nome_animal VARCHAR(100) NOT NULL,
    alimento VARCHAR(100),
    pos_x FLOAT NOT NULL,
    pos_y FLOAT NOT NULL,
    data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mapa_id) REFERENCES mapas(id) ON DELETE CASCADE
);

-- 6. Criar tabela de rotas
CREATE TABLE IF NOT EXISTS rotas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mapa_id INT NOT NULL,
    animal_origem_id INT NOT NULL,
    animal_destino_id INT NOT NULL,
    caminho_svg TEXT NOT NULL,
    data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mapa_id) REFERENCES mapas(id) ON DELETE CASCADE,
    FOREIGN KEY (animal_origem_id) REFERENCES animais(id) ON DELETE CASCADE,
    FOREIGN KEY (animal_destino_id) REFERENCES animais(id) ON DELETE CASCADE
);

-- 7. Inserir usuário de teste (senha: 123456)
INSERT INTO usuarios (nome, endereco, senha, nivel_acesso)
VALUES ('Admin', 'Rua Exemplo, 123', '$2y$10$7WjQgXjczHore29xRw3awe.322iG4YY6db5oej/yEzeVBcQQ4ZSWy', 'admin');
