
USE transporte_escolar;

-- 1. Campos de origem, destino e sentido na tabela rotas
ALTER TABLE rotas
    ADD COLUMN IF NOT EXISTS origem VARCHAR(100) NULL AFTER nome,
    ADD COLUMN IF NOT EXISTS destino VARCHAR(100) NULL AFTER origem,
    ADD COLUMN IF NOT EXISTS sentido VARCHAR(140) NULL AFTER destino;

-- 2. Coordenadas geográficas na tabela pontos
ALTER TABLE pontos
    ADD COLUMN IF NOT EXISTS latitude DECIMAL(10, 7) NULL AFTER ordem,
    ADD COLUMN IF NOT EXISTS longitude DECIMAL(10, 7) NULL AFTER latitude;

-- 3. Nome de exibição e posição atual/inicial na tabela onibus
ALTER TABLE onibus
    ADD COLUMN IF NOT EXISTS nome_exibicao VARCHAR(80) NULL AFTER codigo,
    ADD COLUMN IF NOT EXISTS lat_atual DECIMAL(10, 7) NULL AFTER rota_id,
    ADD COLUMN IF NOT EXISTS lng_atual DECIMAL(10, 7) NULL AFTER lat_atual;

-- 4. Matrícula e foto do motorista na tabela motoristas
ALTER TABLE motoristas
    ADD COLUMN IF NOT EXISTS matricula VARCHAR(40) NULL AFTER nome,
    ADD COLUMN IF NOT EXISTS foto_url VARCHAR(255) NULL AFTER categoria;

-- 5. Tabela de pontos de referência próximos à rota (delegacia, supermercado, etc.)
CREATE TABLE IF NOT EXISTS pontos_referencia (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rota_id INT UNSIGNED NOT NULL,
    nome VARCHAR(120) NOT NULL,
    categoria VARCHAR(40) NOT NULL DEFAULT 'geral',
    latitude DECIMAL(10, 7) NULL,
    longitude DECIMAL(10, 7) NULL,
    CONSTRAINT fk_ref_rota FOREIGN KEY (rota_id) REFERENCES rotas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Atualização de exemplo nos registros existentes para testes
UPDATE rotas
SET origem = 'UFMA', destino = 'IFMA', sentido = 'UFMA → IFMA'
WHERE id = 1;

UPDATE pontos SET latitude = -2.5565000, longitude = -44.3085000 WHERE rota_id = 1 AND ordem = 1;
UPDATE pontos SET latitude = -2.5510000, longitude = -44.3045000 WHERE rota_id = 1 AND ordem = 2;
UPDATE pontos SET latitude = -2.5450000, longitude = -44.3010000 WHERE rota_id = 1 AND ordem = 3;
UPDATE pontos SET latitude = -2.5360000, longitude = -44.2960000 WHERE rota_id = 1 AND ordem = 4;

UPDATE onibus
SET nome_exibicao = 'Ônibus 200AB', lat_atual = -2.5565000, lng_atual = -44.3085000
WHERE id = 1;

INSERT INTO pontos_referencia (rota_id, nome, categoria, latitude, longitude) VALUES
(1, 'Delegacia', 'delegacia', -2.5465000, -44.3025000),
(1, 'Supermercado Ideal', 'supermercado', -2.5415000, -44.2988000);