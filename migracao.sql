-- =====================================================
-- MIGRAÇÃO para quem JÁ TEM o site instalado.
-- Rode UMA vez no phpMyAdmin, com o banco fatec_eventos selecionado.
-- Seus eventos, mensagens e admin continuam como estão.
-- =====================================================
USE fatec_eventos;

ALTER TABLE eventos ADD COLUMN carga_horaria INT NOT NULL DEFAULT 0 AFTER vagas;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    perfil ENUM('aluno','professor','visitante') NOT NULL DEFAULT 'visitante',
    telefone VARCHAR(30) DEFAULT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS atividades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evento_id INT NOT NULL,
    titulo VARCHAR(180) NOT NULL,
    descricao TEXT,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0,
    vagas INT NOT NULL DEFAULT 0,
    disponivel_ate DATE DEFAULT NULL,
    publico ENUM('todos','aluno','professor','visitante') NOT NULL DEFAULT 'todos',
    max_por_inscricao INT NOT NULL DEFAULT 1,
    ordem INT NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS inscricoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    evento_id INT NOT NULL,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('pendente','aguardando','pago','cancelado') NOT NULL DEFAULT 'pendente',
    metodo VARCHAR(20) DEFAULT NULL,
    criado_em DATETIME NOT NULL,
    pago_em DATETIME DEFAULT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS inscricao_itens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    inscricao_id INT NOT NULL,
    atividade_id INT NOT NULL,
    quantidade INT NOT NULL DEFAULT 1,
    valor_unitario DECIMAL(10,2) NOT NULL DEFAULT 0,
    titulo VARCHAR(180) NOT NULL,
    FOREIGN KEY (inscricao_id) REFERENCES inscricoes(id) ON DELETE CASCADE,
    FOREIGN KEY (atividade_id) REFERENCES atividades(id)
);

-- Cada evento que já existe ganha uma atividade gratuita "Participante",
-- para continuar aceitando inscrições. Edite/exclua depois no painel.
INSERT INTO atividades (evento_id, titulo, descricao, valor, vagas, disponivel_ate, publico, ordem)
SELECT e.id, 'Participante', 'Inscrição gratuita.', 0, 0, e.data_evento, 'todos', 1
FROM eventos e WHERE NOT EXISTS (SELECT 1 FROM atividades x WHERE x.evento_id = e.id);
