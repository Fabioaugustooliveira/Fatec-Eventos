-- =====================================================
-- MIGRAÇÃO V2 — para quem JÁ está com a versão anterior (a que tinha
-- "atividades com preço"). Rode UMA vez no phpMyAdmin com o banco
-- fatec_eventos selecionado (aba Importar).
--
-- O que muda:
--  * o valor passa a ser do CURSO (evento), não de cada atividade;
--  * novos cadastros: organizadores, locais e parceiros/doadores;
--  * as vagas do evento passam a ser controladas.
--
-- Se você veio da versão ORIGINAL (sem inscrições), rode antes o migracao.sql.
-- =====================================================
USE fatec_eventos;

CREATE TABLE IF NOT EXISTS organizadores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(160) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS locais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(160) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS parceiros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(160) NOT NULL,
    tipo ENUM('parceiro','doador') NOT NULL DEFAULT 'parceiro',
    descricao TEXT,
    logo VARCHAR(500) DEFAULT '',
    site VARCHAR(300) DEFAULT '',
    ordem INT NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO locais (nome) VALUES ('Quadra de esportes'), ('Biblioteca'), ('Sala 1'), ('Sala 2'), ('Auditório'), ('Sala de computadores');
INSERT IGNORE INTO organizadores (nome) VALUES ('Fatec Ourinhos'), ('Coordenação de curso'), ('Centro Acadêmico');

ALTER TABLE eventos
    ADD COLUMN valor DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER vagas,
    ADD COLUMN inscricoes_ate DATE DEFAULT NULL,
    ADD COLUMN organizador_id INT DEFAULT NULL,
    ADD CONSTRAINT fk_eventos_organizador FOREIGN KEY (organizador_id) REFERENCES organizadores(id) ON DELETE SET NULL;

ALTER TABLE atividades
    ADD COLUMN data_atividade DATE DEFAULT NULL,
    ADD COLUMN hora TIME DEFAULT NULL;

-- O valor do curso passa a ser o MAIOR valor que as atividades tinham
-- (e o prazo, o último prazo das atividades). REVISE no painel depois.
UPDATE eventos e SET
    valor = COALESCE((SELECT MAX(a.valor) FROM atividades a WHERE a.evento_id = e.id), 0),
    inscricoes_ate = (SELECT MAX(a.disponivel_ate) FROM atividades a WHERE a.evento_id = e.id);

UPDATE eventos SET organizador_id = (SELECT id FROM organizadores WHERE nome = 'Fatec Ourinhos') WHERE organizador_id IS NULL;

-- Os itens de inscrição por atividade deixam de existir (agora a inscrição é do curso).
DROP TABLE IF EXISTS inscricao_itens;
