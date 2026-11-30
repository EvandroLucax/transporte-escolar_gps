-- Dados fictícios. Execute uma vez após schema.sql.
-- Não execute novamente em um banco com dados editados pela equipe.
USE transporte_escolar;
INSERT INTO rotas (id, nome, regiao, duracao_min) VALUES
(1, 'Circuito Mangueiras', 'Região Norte', 8),
(2, 'Circuito do Sol', 'Região Sul', 8),
(3, 'Circuito Acácias', 'Região Leste', 8);
INSERT INTO pontos (nome, referencia, ordem, rota_id) VALUES
('Praça das Mangueiras', 'Em frente ao coreto', 1, 1),
('Biblioteca do Bairro', 'Entrada principal', 2, 1),
('Escola Horizonte', 'Portão lateral', 3, 1),
('Centro Comunitário', 'Ao lado da quadra', 4, 1),
('Praça do Sol', 'Próximo ao jardim', 1, 2),
('Rua das Flores', 'Esquina com a praça', 2, 2),
('Escola Caminhos', 'Entrada principal', 3, 2),
('Ginásio Municipal', 'Portão de acesso', 4, 2),
('Jardim das Acácias', 'Ao lado do parque', 1, 3),
('Posto Comunitário', 'Entrada principal', 2, 3),
('Escola Amanhecer', 'Portão lateral', 3, 3),
('Praça da Lagoa', 'Em frente ao quiosque', 4, 3);
INSERT INTO onibus (codigo, capacidade, rota_id) VALUES
('Escolar 01', 40, 1), ('Escolar 02', 40, 1),
('Escolar 03', 40, 2), ('Escolar 04', 40, 2),
('Escolar 05', 40, 3), ('Escolar 06', 40, 3);
