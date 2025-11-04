
CREATE DATABASE zooperations CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE zooperations;

-- 1. Usuários
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  senha VARCHAR(255) NOT NULL,
  foto VARCHAR(255),
  nivel_acesso ENUM('admin', 'operador', 'visitante') DEFAULT 'visitante',
  data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 2. Rotas
CREATE TABLE rotas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  distancia_total FLOAT,
  observacoes TEXT,
  mapa_imagem VARCHAR(255),
  usuario_id INT,
  data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON DELETE SET NULL
    ON UPDATE CASCADE
);

-- 3. Pontos
CREATE TABLE pontos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  rota_id INT,
  nome_ponto VARCHAR(100) NOT NULL,
  tipo ENUM('inicio', 'parada', 'fim') DEFAULT 'parada',
  posicao_x FLOAT,
  posicao_y FLOAT,
  observacoes TEXT,
  FOREIGN KEY (rota_id) REFERENCES rotas(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

-- 4. Animais
CREATE TABLE animais (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  tipo_alimento ENUM('carnivoro', 'herbivoro', 'onivoro', 'insetivoro'),
  alimentacao TEXT,
  peso_medio FLOAT,
  posicao_x FLOAT,
  posicao_y FLOAT
);

-- 5. Alimentos
CREATE TABLE alimentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  quantidade_disponivel FLOAT DEFAULT 0,
  unidade VARCHAR(10) DEFAULT 'kg',
  observacoes TEXT
);

-- 6. Veículos
CREATE TABLE veiculos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  capacidade FLOAT,
  tipo VARCHAR(50),
  observacoes TEXT
);

-- 7. Rota_Animal_Alimento (tabela de associação)
CREATE TABLE rota_animal_alimento (
  id INT AUTO_INCREMENT PRIMARY KEY,
  rota_id INT,
  animal_id INT,
  alimento_id INT,
  quantidade FLOAT,
  FOREIGN KEY (rota_id) REFERENCES rotas(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  FOREIGN KEY (animal_id) REFERENCES animais(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  FOREIGN KEY (alimento_id) REFERENCES alimentos(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

-- 8. Histórico de Rotas
CREATE TABLE historico_rotas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  rota_id INT,
  data_execucao DATETIME DEFAULT CURRENT_TIMESTAMP,
  veiculo_id INT,
  tempo_gasto FLOAT,
  observacoes TEXT,
  FOREIGN KEY (rota_id) REFERENCES rotas(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  FOREIGN KEY (veiculo_id) REFERENCES veiculos(id)
    ON DELETE SET NULL
    ON UPDATE CASCADE
);