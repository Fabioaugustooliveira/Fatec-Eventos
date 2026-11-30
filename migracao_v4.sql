-- =====================================================
-- MIGRAÇÃO V4 — local próprio em cada atividade.
-- Rode UMA vez no phpMyAdmin (aba Importar) com o banco fatec_eventos
-- selecionado. Pode rodar de novo sem erro.
-- Atividades sem local preenchido mostram o local do evento.
-- =====================================================
USE fatec_eventos;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'atividades' AND COLUMN_NAME = 'local');
SET @cmd := IF(@existe = 0, 'ALTER TABLE atividades ADD COLUMN local VARCHAR(180) DEFAULT NULL AFTER hora', 'SELECT 1');
PREPARE comando FROM @cmd;
EXECUTE comando;
DEALLOCATE PREPARE comando;
