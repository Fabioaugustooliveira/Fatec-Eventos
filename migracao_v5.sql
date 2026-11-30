-- =====================================================
-- MIGRAÇÃO V5 — esqueci a senha, despesas por evento e presença.
-- Rode UMA vez no phpMyAdmin (aba Importar) com o banco fatec_eventos
-- selecionado. Pode rodar de novo sem erro.
--
-- IMPORTANTE: a partir daqui o certificado só é liberado quando a
-- presença da pessoa é confirmada (Painel > Presença). Inscrições
-- antigas ficam como "presença não confirmada" até serem marcadas.
-- =====================================================
USE fatec_eventos;

-- ---------- Esqueci minha senha ----------
CREATE TABLE IF NOT EXISTS recuperacao_senha (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(160) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expira_em DATETIME NOT NULL,
    usado_em DATETIME DEFAULT NULL,
    criado_em DATETIME NOT NULL,
    UNIQUE KEY uq_recuperacao_token (token_hash),
    KEY idx_recuperacao_email (email)
);

-- ---------- Despesas de cada evento ----------
CREATE TABLE IF NOT EXISTS despesas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evento_id INT NOT NULL,
    categoria VARCHAR(40) NOT NULL,
    descricao VARCHAR(180) NOT NULL,
    fornecedor VARCHAR(160) DEFAULT NULL,
    quantidade INT NOT NULL DEFAULT 1,
    valor_unitario DECIMAL(10,2) NOT NULL DEFAULT 0,
    data_despesa DATE DEFAULT NULL,
    criado_em DATETIME NOT NULL,
    FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE CASCADE
);

-- ---------- Presença na inscrição (libera o certificado) ----------
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inscricoes' AND COLUMN_NAME = 'presente');
SET @cmd := IF(@existe = 0, 'ALTER TABLE inscricoes ADD COLUMN presente TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE comando FROM @cmd; EXECUTE comando; DEALLOCATE PREPARE comando;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inscricoes' AND COLUMN_NAME = 'presenca_em');
SET @cmd := IF(@existe = 0, 'ALTER TABLE inscricoes ADD COLUMN presenca_em DATETIME DEFAULT NULL', 'SELECT 1');
PREPARE comando FROM @cmd; EXECUTE comando; DEALLOCATE PREPARE comando;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inscricoes' AND COLUMN_NAME = 'presenca_metodo');
SET @cmd := IF(@existe = 0, 'ALTER TABLE inscricoes ADD COLUMN presenca_metodo VARCHAR(20) DEFAULT NULL', 'SELECT 1');
PREPARE comando FROM @cmd; EXECUTE comando; DEALLOCATE PREPARE comando;

-- OPCIONAL: se quiser que quem já se inscreveu em eventos que JÁ ACONTECERAM
-- continue com certificado liberado, tire os "-- " das linhas abaixo e rode:
-- UPDATE inscricoes i JOIN eventos e ON e.id = i.evento_id
--    SET i.presente = 1, i.presenca_em = NOW(), i.presenca_metodo = 'migracao'
--  WHERE i.status = 'pago' AND i.presente = 0 AND e.data_evento < CURDATE();
