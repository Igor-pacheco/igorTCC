
USE pache094_igor_tcc;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    perfil ENUM('cidadao', 'gestor') DEFAULT 'cidadao',
    cidade VARCHAR(100) NOT NULL,
    pontuacao_total INT DEFAULT 0,
    bloqueado TINYINT(1) NOT NULL DEFAULT 0,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ativo TINYINT DEFAULT 1
);

CREATE TABLE IF NOT EXISTS tipos_ocorrencia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    descricao TEXT,
    pontos_base INT DEFAULT 10
);

CREATE TABLE IF NOT EXISTS ocorrencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    tipo_id INT NOT NULL,
    descricao TEXT NOT NULL,
    foto VARCHAR(255),
    endereco VARCHAR(255) NOT NULL,
    bairro VARCHAR(100) NULL,
    status ENUM('pendente', 'agendado', 'resolvido', 'rejeitado') DEFAULT 'pendente',
    votos INT DEFAULT 0,
    data_agendada DATETIME NULL,
    resposta_gestor TEXT NULL,
    observacao_gestor TEXT NULL,
    gestor_responsavel INT NULL,
    data_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (tipo_id) REFERENCES tipos_ocorrencia(id),
    FOREIGN KEY (gestor_responsavel) REFERENCES usuarios(id)
);

CREATE TABLE IF NOT EXISTS votos_ocorrencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ocorrencia_id INT NOT NULL,
    usuario_id INT NOT NULL,
    data_voto TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ocorrencia_id) REFERENCES ocorrencias(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    UNIQUE KEY unique_voto (ocorrencia_id, usuario_id)
);

CREATE TABLE IF NOT EXISTS historico_status (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ocorrencia_id INT NOT NULL,
    status_anterior VARCHAR(20),
    status_novo VARCHAR(20) NOT NULL,
    data_alteracao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    gestor_id INT NOT NULL,
    FOREIGN KEY (ocorrencia_id) REFERENCES ocorrencias(id),
    FOREIGN KEY (gestor_id) REFERENCES usuarios(id)
);

CREATE TABLE IF NOT EXISTS pontuacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    ocorrencia_id INT,
    pontos INT NOT NULL,
    motivo VARCHAR(100) NOT NULL,
    data_pontuacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (ocorrencia_id) REFERENCES ocorrencias(id)
);

CREATE TABLE IF NOT EXISTS avisos_manutencao (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(100) NOT NULL,
    descricao TEXT NOT NULL,
    data_inicio DATE NOT NULL,
    data_termino DATE,
    bairro_afetado VARCHAR(100),
    gestor_id INT NOT NULL,
    data_publicacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (gestor_id) REFERENCES usuarios(id)
);

INSERT INTO tipos_ocorrencia (nome, descricao, pontos_base) VALUES
('Vazamento', 'Vazamento na rede pública de abastecimento', 10),
('Esgoto a céu aberto', 'Esgoto correndo a céu aberto', 10),
('Descarte irregular', 'Descarte irregular de resíduos em corpo d''água', 15),
('Ligação irregular', 'Suspeita de ligação clandestina', 20),
('Intermitência', 'Falta ou intermitência no abastecimento', 10);

SET @hash = '$2y$10$ULbaNRikhvfVMGWk506L9eGqVhxqTbCQbMt9QTw/j1D3GAXrCBm0y';

INSERT INTO usuarios (nome, email, senha, perfil, cidade, pontuacao_total, bloqueado, ativo) VALUES
('Igor Gestor', 'admin@igortcc.com', '$2y$10$ULbaNRikhvfVMGWk506L9eGqVhxqTbCQbMt9QTw/j1D3GAXrCBm0y', 'gestor', 'Angra dos Reis', 0, 0, 1);

INSERT INTO usuarios (nome, email, senha, perfil, cidade, pontuacao_total, bloqueado, ativo) VALUES
('João Cidadão', 'joao@teste.com', '$2y$10$ULbaNRikhvfVMGWk506L9eGqVhxqTbCQbMt9QTw/j1D3GAXrCBm0y', 'cidadao', 'Angra dos Reis', 0, 0, 1);

INSERT INTO usuarios (nome, email, senha, perfil, cidade, pontuacao_total, bloqueado, ativo) VALUES
('Maria Oliveira', 'maria@angra.com', @hash, 'cidadao', 'Angra dos Reis', 1250, 0, 1),
('Pedro Santos', 'pedro@angra.com', @hash, 'cidadao', 'Angra dos Reis', 890, 0, 1),
('Ana Costa', 'ana@angra.com', @hash, 'cidadao', 'Angra dos Reis', 2340, 0, 1),
('Lucas Ferreira', 'lucas@angra.com', @hash, 'cidadao', 'Angra dos Reis', 560, 0, 1),
('Carla Lima', 'carla@angra.com', @hash, 'cidadao', 'Angra dos Reis', 1780, 0, 1),
('Rafael Souza', 'rafael@angra.com', @hash, 'cidadao', 'Angra dos Reis', 3450, 0, 1),
('Fernanda Rocha', 'fernanda@angra.com', @hash, 'cidadao', 'Angra dos Reis', 920, 0, 1),
('Ricardo Alves', 'ricardo@angra.com', @hash, 'cidadao', 'Angra dos Reis', 2100, 0, 1),
('Patrícia Lima', 'patricia@angra.com', @hash, 'cidadao', 'Angra dos Reis', 670, 0, 1),
('Gustavo Mendes', 'gustavo@angra.com', @hash, 'cidadao', 'Angra dos Reis', 4320, 0, 1),
('Juliana Castro', 'juliana@angra.com', @hash, 'cidadao', 'Angra dos Reis', 1530, 0, 1);