-- Aplicar no banco selecionado, depois das três tabelas de schema.sql.
-- A chave composta permite ao banco conferir se ônibus e motorista usam a mesma rota.
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'onibus' AND index_name = 'uq_onibus_rota'),
    'SELECT 1', 'ALTER TABLE onibus ADD UNIQUE KEY uq_onibus_rota (id, rota_id)');
PREPARE indice FROM @ddl;
EXECUTE indice;
DEALLOCATE PREPARE indice;

CREATE TABLE IF NOT EXISTS motoristas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL, telefone VARCHAR(25) NOT NULL,
    foto_url VARCHAR(255) NULL,
    email VARCHAR(190) NOT NULL UNIQUE, cnh CHAR(11) NOT NULL UNIQUE,
    categoria VARCHAR(4) NOT NULL, validade DATE NOT NULL,
    rota_id INT UNSIGNED NOT NULL, onibus_id INT UNSIGNED NULL UNIQUE,
    FOREIGN KEY (rota_id) REFERENCES rotas(id),
    FOREIGN KEY (onibus_id, rota_id) REFERENCES onibus(id, rota_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS veiculos (
    id INT UNSIGNED PRIMARY KEY, placa CHAR(7) NOT NULL UNIQUE,
    modelo VARCHAR(100) NOT NULL, ano SMALLINT UNSIGNED NOT NULL,
    tipo VARCHAR(20) NOT NULL, situacao VARCHAR(20) NOT NULL,
    FOREIGN KEY (id) REFERENCES onibus(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS alunos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(100) NOT NULL,
    matricula VARCHAR(40) NOT NULL UNIQUE, escola VARCHAR(100) NOT NULL,
    turma VARCHAR(80) NOT NULL, responsavel VARCHAR(100) NOT NULL DEFAULT '',
    telefone VARCHAR(25) NOT NULL, ponto_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (ponto_id) REFERENCES pontos(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE, senha_hash VARCHAR(255) NOT NULL,
    perfil ENUM('gestao','motorista','aluno') NOT NULL,
    motorista_id INT UNSIGNED NULL UNIQUE, aluno_id INT UNSIGNED NULL UNIQUE,
    FOREIGN KEY (motorista_id) REFERENCES motoristas(id), FOREIGN KEY (aluno_id) REFERENCES alunos(id),
    CHECK ((perfil='gestao' AND motorista_id IS NULL AND aluno_id IS NULL)
        OR (perfil='motorista' AND motorista_id IS NOT NULL AND aluno_id IS NULL)
        OR (perfil='aluno' AND aluno_id IS NOT NULL AND motorista_id IS NULL))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mensagens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, rota_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL, texto VARCHAR(1000) NOT NULL,
    criada_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fixada TINYINT UNSIGNED NULL, UNIQUE (rota_id, fixada),
    FOREIGN KEY (rota_id) REFERENCES rotas(id), FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;
