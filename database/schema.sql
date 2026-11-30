-- Importe no phpMyAdmin. Não apaga bancos ou registros já existentes.
CREATE DATABASE IF NOT EXISTS transporte_escolar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE transporte_escolar;

CREATE TABLE IF NOT EXISTS rotas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    regiao VARCHAR(80) NOT NULL,
    duracao_min SMALLINT UNSIGNED NOT NULL,
    CONSTRAINT chk_duracao CHECK (duracao_min BETWEEN 1 AND 180)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pontos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    referencia VARCHAR(160) NOT NULL DEFAULT '',
    ordem SMALLINT UNSIGNED NOT NULL,
    rota_id INT UNSIGNED NOT NULL,
    CONSTRAINT uq_ponto_ordem UNIQUE (rota_id, ordem),
    CONSTRAINT fk_ponto_rota FOREIGN KEY (rota_id) REFERENCES rotas(id) ON DELETE RESTRICT,
    CONSTRAINT chk_ordem CHECK (ordem BETWEEN 1 AND 99)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS onibus (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL UNIQUE,
    capacidade SMALLINT UNSIGNED NOT NULL,
    rota_id INT UNSIGNED NOT NULL,
    CONSTRAINT fk_onibus_rota FOREIGN KEY (rota_id) REFERENCES rotas(id) ON DELETE RESTRICT,
    CONSTRAINT chk_capacidade CHECK (capacidade BETWEEN 1 AND 100)
) ENGINE=InnoDB;
