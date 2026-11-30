-- =====================================================
-- MIGRAÇÃO V3 — escolha de atividades na inscrição + vagas por atividade.
-- Para quem já rodou a V2. Rode UMA vez no phpMyAdmin (aba Importar) com o
-- banco fatec_eventos selecionado. Pode rodar de novo sem erro.
-- =====================================================
USE fatec_eventos;

-- Adiciona "vagas" na atividade somente se a coluna ainda não existir.
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'atividades' AND COLUMN_NAME = 'vagas');
SET @cmd := IF(@existe = 0, 'ALTER TABLE atividades ADD COLUMN vagas INT NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE comando FROM @cmd;
EXECUTE comando;
DEALLOCATE PREPARE comando;

-- Atividades que o participante escolheu em cada inscrição
CREATE TABLE IF NOT EXISTS inscricao_atividades (
    inscricao_id INT NOT NULL,
    atividade_id INT NOT NULL,
    PRIMARY KEY (inscricao_id, atividade_id),
    FOREIGN KEY (inscricao_id) REFERENCES inscricoes(id) ON DELETE CASCADE,
    FOREIGN KEY (atividade_id) REFERENCES atividades(id) ON DELETE CASCADE
);

-- ATENÇÃO: se as atividades já tinham um número em "vagas" (versão antiga),
-- esse número passa a valer como limite da atividade. Revise no painel
-- (Eventos e atividades > Atividades). 0 = vagas ilimitadas.
