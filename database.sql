CREATE DATABASE IF NOT EXISTS fatec_eventos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fatec_eventos;

-- =====================================================
-- INSTALAÇÃO NOVA (banco vazio): importe este arquivo inteiro.
-- Já tem o site instalado? Use as migrações (migracao.sql ... migracao_v5.sql, veja o README).
-- =====================================================

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Alunos, professores e visitantes
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    perfil ENUM('aluno','professor','visitante') NOT NULL DEFAULT 'visitante',
    telefone VARCHAR(30) DEFAULT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Quem organiza o evento (cadastrado pelo administrador)
CREATE TABLE IF NOT EXISTS organizadores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(160) NOT NULL UNIQUE
);

-- Locais já cadastrados (quadra, biblioteca, salas...)
CREATE TABLE IF NOT EXISTS locais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(160) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS eventos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(180) NOT NULL,
    descricao TEXT NOT NULL,
    data_evento DATE NOT NULL,
    hora TIME NOT NULL,
    local VARCHAR(180) NOT NULL,
    organizador_id INT DEFAULT NULL,
    vagas INT DEFAULT 0,                          -- 0 = ilimitadas
    valor DECIMAL(10,2) NOT NULL DEFAULT 0,       -- valor do curso/evento (0 = gratuito)
    inscricoes_ate DATE DEFAULT NULL,             -- último dia para se inscrever (vazio = até o dia do evento)
    carga_horaria INT NOT NULL DEFAULT 0,
    imagem VARCHAR(500) DEFAULT '',
    ativo TINYINT(1) DEFAULT 1,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organizador_id) REFERENCES organizadores(id) ON DELETE SET NULL
);

-- Atividades do curso (sem preço: paga-se o curso inteiro; cada atividade tem horário e vagas próprios)
CREATE TABLE IF NOT EXISTS atividades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evento_id INT NOT NULL,
    titulo VARCHAR(180) NOT NULL,
    descricao TEXT,
    data_atividade DATE DEFAULT NULL,
    hora TIME DEFAULT NULL,
    local VARCHAR(180) DEFAULT NULL,              -- local da atividade (vazio = usa o local do evento)
    vagas INT NOT NULL DEFAULT 0,                 -- vagas da atividade (0 = ilimitadas)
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
    presente TINYINT(1) NOT NULL DEFAULT 0,        -- 1 = presença confirmada (libera o certificado)
    presenca_em DATETIME DEFAULT NULL,
    presenca_metodo VARCHAR(20) DEFAULT NULL,      -- lista | codigo
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE CASCADE
);

-- Atividades que o participante escolheu em cada inscrição
CREATE TABLE IF NOT EXISTS inscricao_atividades (
    inscricao_id INT NOT NULL,
    atividade_id INT NOT NULL,
    PRIMARY KEY (inscricao_id, atividade_id),
    FOREIGN KEY (inscricao_id) REFERENCES inscricoes(id) ON DELETE CASCADE,
    FOREIGN KEY (atividade_id) REFERENCES atividades(id) ON DELETE CASCADE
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

CREATE TABLE IF NOT EXISTS mensagens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL,
    assunto VARCHAR(180) NOT NULL,
    mensagem TEXT NOT NULL,
    lida TINYINT(1) DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Link de "esqueci minha senha" (guardamos só o hash do token)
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

-- Despesas de cada evento (aluguel de cadeiras, comida, banners, convidado...)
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

-- Login inicial do administrador:
-- e-mail: admin@fatecourinhos.local
-- senha: admin123   (troque depois!)
INSERT INTO admins (nome, email, senha)
SELECT 'Administrador', 'admin@fatecourinhos.local',
'$2y$12$ykEDM19V30Cmf8alsWR4ne7dnCv8YbosEor9No9NwEGTXlK5QCAaC'
WHERE NOT EXISTS (SELECT 1 FROM admins WHERE email = 'admin@fatecourinhos.local');

-- ---------- Locais e organizadores iniciais ----------
INSERT IGNORE INTO locais (nome) VALUES ('Quadra de esportes'), ('Biblioteca'), ('Sala 1'), ('Sala 2'), ('Auditório'), ('Sala de computadores');
INSERT IGNORE INTO organizadores (nome) VALUES ('Fatec Ourinhos'), ('Coordenação de curso'), ('Centro Acadêmico');

-- ---------- Eventos de exemplo ----------
INSERT INTO eventos (titulo, descricao, data_evento, hora, local, organizador_id, vagas, valor, inscricoes_ate, carga_horaria, ativo)
SELECT 'Palestra: Carreiras em Tecnologia', 'Uma conversa sobre mercado de trabalho, carreira e oportunidades na área de tecnologia.', '2026-12-20', '19:00:00', 'Auditório',
       (SELECT id FROM organizadores WHERE nome = 'Fatec Ourinhos'), 120, 20.00, '2026-12-19', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM eventos);

INSERT INTO eventos (titulo, descricao, data_evento, hora, local, organizador_id, vagas, valor, inscricoes_ate, carga_horaria, ativo)
SELECT 'Workshop de Desenvolvimento Web', 'Workshop prático com conceitos de HTML, CSS, JavaScript e desenvolvimento web.', '2026-12-12', '14:00:00', 'Sala de computadores',
       (SELECT id FROM organizadores WHERE nome = 'Coordenação de curso'), 40, 30.00, '2026-12-11', 8, 1
WHERE NOT EXISTS (SELECT 1 FROM eventos WHERE titulo = 'Workshop de Desenvolvimento Web');

INSERT INTO eventos (titulo, descricao, data_evento, hora, local, organizador_id, vagas, valor, inscricoes_ate, carga_horaria, ativo)
SELECT 'Semana da Tecnologia', 'Programação especial com palestras, oficinas, apresentações e atividades acadêmicas.', '2026-12-04', '08:00:00', 'Auditório',
       (SELECT id FROM organizadores WHERE nome = 'Centro Acadêmico'), 300, 25.00, '2026-12-03', 20, 1
WHERE NOT EXISTS (SELECT 1 FROM eventos WHERE titulo = 'Semana da Tecnologia');

INSERT INTO eventos (titulo, descricao, data_evento, hora, local, organizador_id, vagas, valor, inscricoes_ate, carga_horaria, ativo)
SELECT 'Inteligência Artificial e Inovação', 'Discussão sobre aplicações de inteligência artificial, inovação e novas tecnologias.', '2026-12-18', '19:00:00', 'Biblioteca',
       (SELECT id FROM organizadores WHERE nome = 'Fatec Ourinhos'), 120, 0, '2026-12-17', 4, 1
WHERE NOT EXISTS (SELECT 1 FROM eventos WHERE titulo = 'Inteligência Artificial e Inovação');

-- ---------- Atividades (programação) de exemplo ----------
INSERT INTO atividades (evento_id, titulo, descricao, data_atividade, hora, vagas, ordem)
SELECT e.id, 'Abertura', 'Boas-vindas e apresentação do evento.', e.data_evento, '19:00:00', 0, 1
FROM eventos e WHERE e.titulo = 'Palestra: Carreiras em Tecnologia' AND NOT EXISTS (SELECT 1 FROM atividades x WHERE x.evento_id = e.id);
INSERT INTO atividades (evento_id, titulo, descricao, data_atividade, hora, vagas, ordem)
SELECT e.id, 'Palestra principal', 'Mercado de trabalho e carreiras em tecnologia.', e.data_evento, '19:30:00', 0, 2
FROM eventos e WHERE e.titulo = 'Palestra: Carreiras em Tecnologia' AND (SELECT COUNT(*) FROM atividades x WHERE x.evento_id = e.id) = 1;
INSERT INTO atividades (evento_id, titulo, descricao, data_atividade, hora, vagas, ordem)
SELECT e.id, 'Debate e perguntas', 'Conversa aberta com o público.', e.data_evento, '21:00:00', 40, 3
FROM eventos e WHERE e.titulo = 'Palestra: Carreiras em Tecnologia' AND (SELECT COUNT(*) FROM atividades x WHERE x.evento_id = e.id) = 2;

INSERT INTO atividades (evento_id, titulo, descricao, data_atividade, hora, vagas, ordem)
SELECT e.id, 'Oficina de HTML e CSS', 'Estrutura e estilo de páginas.', e.data_evento, '14:00:00', 20, 1
FROM eventos e WHERE e.titulo = 'Workshop de Desenvolvimento Web' AND NOT EXISTS (SELECT 1 FROM atividades x WHERE x.evento_id = e.id);
INSERT INTO atividades (evento_id, titulo, descricao, data_atividade, hora, vagas, ordem)
SELECT e.id, 'Oficina de JavaScript', 'Interatividade na prática, com material incluso.', e.data_evento, '16:30:00', 20, 2
FROM eventos e WHERE e.titulo = 'Workshop de Desenvolvimento Web' AND (SELECT COUNT(*) FROM atividades x WHERE x.evento_id = e.id) = 1;

INSERT INTO atividades (evento_id, titulo, descricao, data_atividade, hora, vagas, ordem)
SELECT e.id, 'Palestra de abertura', 'Abertura oficial da Semana da Tecnologia.', e.data_evento, '08:00:00', 0, 1
FROM eventos e WHERE e.titulo = 'Semana da Tecnologia' AND NOT EXISTS (SELECT 1 FROM atividades x WHERE x.evento_id = e.id);
INSERT INTO atividades (evento_id, titulo, descricao, data_atividade, hora, vagas, ordem)
SELECT e.id, 'Minicurso de Python', 'Minicurso introdutório.', e.data_evento, '10:00:00', 30, 2
FROM eventos e WHERE e.titulo = 'Semana da Tecnologia' AND (SELECT COUNT(*) FROM atividades x WHERE x.evento_id = e.id) = 1;
INSERT INTO atividades (evento_id, titulo, descricao, data_atividade, hora, vagas, ordem)
SELECT e.id, 'Oficina de Banco de Dados', 'Oficina prática com MySQL.', e.data_evento, '14:00:00', 30, 3
FROM eventos e WHERE e.titulo = 'Semana da Tecnologia' AND (SELECT COUNT(*) FROM atividades x WHERE x.evento_id = e.id) = 2;

INSERT INTO atividades (evento_id, titulo, descricao, data_atividade, hora, vagas, ordem)
SELECT e.id, 'Palestra e debate', 'Inteligência artificial aplicada à inovação.', e.data_evento, '19:00:00', 0, 1
FROM eventos e WHERE e.titulo = 'Inteligência Artificial e Inovação' AND NOT EXISTS (SELECT 1 FROM atividades x WHERE x.evento_id = e.id);
