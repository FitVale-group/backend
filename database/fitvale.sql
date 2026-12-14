-- =============================================================================
-- FitVale - banco de dados
-- Compativel com MySQL 8+, MariaDB 10.4+ e TiDB Cloud (MySQL compativel).
--
-- COMO USAR NA NUVEM:
--   1. Crie o banco na nuvem (ex.: TiDB Cloud Starter) e pegue host/usuario/senha.
--   2. Importe ESTE arquivo (mysql CLI, DBeaver, HeidiSQL, ou o "SQL Editor" do provedor).
--      Nao tem CREATE DATABASE nem USE de proposito: ele roda no banco que voce
--      escolheu na conexao (em provedores de nuvem voce nao escolhe o nome do banco).
--
-- ATENCAO: o bloco de DROP abaixo APAGA as tabelas se elas ja existirem.
--          Serve para reiniciar o banco de demonstracao do zero.
--
-- Usuarios de exemplo (senha de todos: 1234):
--   vg (aluno) | af (aluno) | gp (aluno, vencido) | ak (aluno, vencido)
--   kr (instrutor) | ml (instrutor)
-- As senhas ficam salvas com hash bcrypt (nunca em texto puro).
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS exercicio_treino;
DROP TABLE IF EXISTS treino;
DROP TABLE IF EXISTS imagem_upload;
DROP TABLE IF EXISTS canais_chat;
DROP TABLE IF EXISTS ficha_tecnica;
DROP TABLE IF EXISTS feedback;
DROP TABLE IF EXISTS exercicios;
DROP TABLE IF EXISTS aluno;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- aluno  (alunos e instrutores; o campo tipoUsuario diferencia)
-- -----------------------------------------------------------------------------
CREATE TABLE aluno (
  codAluno        INT          NOT NULL AUTO_INCREMENT,
  nome            VARCHAR(100) NOT NULL,
  dataNasc        DATE         DEFAULT NULL,
  sexo            VARCHAR(20)  DEFAULT NULL,
  endereco        VARCHAR(100) DEFAULT NULL,
  telefone        VARCHAR(20)  DEFAULT NULL,
  email           VARCHAR(100) NOT NULL,
  senha           VARCHAR(255) NOT NULL,                       -- hash bcrypt
  tipoUsuario     ENUM('aluno','instrutor') NOT NULL DEFAULT 'aluno',
  imagem          VARCHAR(255) DEFAULT NULL,                   -- caminho relativo ao servidor (ex.: img/perfilVitor.png)
  statusPagamento ENUM('pago','pendente','vencido') NOT NULL DEFAULT 'pendente',
  pagamentoData   DATE         DEFAULT NULL,                   -- data do ultimo pagamento
  PRIMARY KEY (codAluno),
  UNIQUE KEY uk_aluno_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO aluno (codAluno, nome, dataNasc, sexo, endereco, telefone, email, senha, tipoUsuario, imagem, statusPagamento, pagamentoData) VALUES
  (1,  'Vitor Gabriel Mandira Soares',  '2006-08-09', 'Masculino', 'Jacupiranga', '999999999', 'vg', '$2y$10$v38zVeSreQbsqyPvcUG2z.JSg9uGFGsQxgvrUHephxKBY7aPEoAvS', 'aluno',     'img/perfilVitor.png',    'pago',    CURDATE() - INTERVAL 5   DAY),
  (2,  'Kauã Ribeiro e Moledo',         '2006-09-08', 'Feminino',  'Jacupiranga', '999999999', 'kr', '$2y$10$pFlsOtv6c3x9z4Jg.QZSSuxEDjJmWJErzKI5PX9r7XPD2XhCXStiy', 'instrutor', 'img/perfilMoledo.png',   'pago',    CURDATE() - INTERVAL 10  DAY),
  (8,  'Murilo de Lima Martins',        '2006-08-09', 'Masculino', 'Jacupiranga', '12314212',  'ml', '$2y$10$0Sbvr1pHvG6KPikJHNiD.epm5uzQTZnyJSp8IY8/eE/mhsdB7mFHC', 'instrutor', 'img/muriloPerfil.jpeg',  'pago',    NULL),
  (9,  'Geovanna Pereira da Silva',     '2006-09-08', 'Feminino',  'Jacupiranga', '888888888', 'gp', '$2y$10$69NiYGN2XZ84shkI7qd0OOLItxJBIwmOhRXxPVlMJxatFIRCA42da', 'aluno',     'img/perfilGeovanna.png', 'vencido', CURDATE() - INTERVAL 90  DAY),
  (10, 'Ana Flávia Cardozo Ribeiro',    '2006-09-08', 'Feminino',  'Jacupiranga', '999999999', 'af', '$2y$10$0zuyRHczyCLxyv0M5WdCeuDSCSsb0URmLPENZX6YSyW5ibu234Aaq', 'aluno',     'img/perfilFlavia.png',   'pago',    CURDATE() - INTERVAL 12  DAY),
  (11, 'Ana Kelly Santos Mascarenhas',  '2006-08-09', 'Feminino',  'Jacupiranga', '999999999', 'ak', '$2y$10$Un0krGTVVrThvsPjWsHzIef8dFdfSW94SyAzDpOOHHYyWZqRekbzq', 'aluno',     'img/perfilKelly.png',    'vencido', CURDATE() - INTERVAL 200 DAY);


-- -----------------------------------------------------------------------------
-- exercicios  (catalogo usado na montagem de treinos)
-- -----------------------------------------------------------------------------
CREATE TABLE exercicios (
  codExercicio  INT          NOT NULL AUTO_INCREMENT,
  nome          VARCHAR(255) NOT NULL,
  grupoMuscular VARCHAR(255) DEFAULT NULL,
  imagem        VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (codExercicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO exercicios (codExercicio, nome, grupoMuscular, imagem) VALUES
  (1,  'Supino Reto com Barra',        'Peito',   'img/SupinoRetoComBarra.png'),
  (2,  'Puxada Alta',                  'Costas',  NULL),
  (3,  'Remada Curvada',               'Costas',  NULL),
  (4,  'Rosca Direta com Barra',       'Bíceps',  NULL),
  (5,  'Rosca Direta com Halteres',    'Bíceps',  NULL),
  (6,  'Supino Inclinado com Halteres','Peito',   NULL),
  (7,  'Crucifixo com Halteres',       'Peito',   NULL),
  (8,  'Barra Fixa',                   'Costas',  NULL),
  (9,  'Agachamento Livre',            'Pernas',  NULL),
  (10, 'Leg Press 45°',                'Pernas',  NULL),
  (11, 'Cadeira Extensora',            'Pernas',  NULL),
  (12, 'Mesa Flexora',                 'Pernas',  NULL),
  (13, 'Elevação Pélvica',             'Glúteos', NULL),
  (14, 'Desenvolvimento com Halteres', 'Ombros',  NULL),
  (15, 'Elevação Lateral',             'Ombros',  NULL),
  (16, 'Tríceps Pulley',               'Tríceps', NULL),
  (17, 'Tríceps Testa',                'Tríceps', NULL),
  (18, 'Abdominal Supra',              'Abdômen', NULL),
  (19, 'Prancha Isométrica',           'Abdômen', NULL),
  (20, 'Panturrilha em Pé',            'Pernas',  NULL);


-- -----------------------------------------------------------------------------
-- imagem_upload  (fotos de treino enviadas pelo app; ficam no banco porque o
--                 disco do Render e apagado a cada deploy/reinicio)
-- -----------------------------------------------------------------------------
CREATE TABLE imagem_upload (
  id       INT         NOT NULL AUTO_INCREMENT,
  mime     VARCHAR(50) NOT NULL,
  tamanho  INT         NOT NULL,
  dados    MEDIUMBLOB  NOT NULL,
  criadoEm DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- treino  (um treino pertence a um aluno; codInstrutor e nulo quando o proprio
--          aluno monta o treino)
-- -----------------------------------------------------------------------------
CREATE TABLE treino (
  id            INT          NOT NULL AUTO_INCREMENT,
  nomeTreino    VARCHAR(255) NOT NULL,
  grupoMuscular VARCHAR(255) DEFAULT NULL,
  codAluno      INT          NOT NULL,
  codInstrutor  INT          DEFAULT NULL,
  imagemId      INT          DEFAULT NULL,
  criadoEm      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_treino_aluno (codAluno),
  KEY idx_treino_instrutor (codInstrutor),
  CONSTRAINT fk_treino_aluno     FOREIGN KEY (codAluno)     REFERENCES aluno (codAluno)         ON DELETE CASCADE,
  CONSTRAINT fk_treino_instrutor FOREIGN KEY (codInstrutor) REFERENCES aluno (codAluno)         ON DELETE SET NULL,
  CONSTRAINT fk_treino_imagem    FOREIGN KEY (imagemId)     REFERENCES imagem_upload (id)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO treino (id, nomeTreino, grupoMuscular, codAluno, codInstrutor, imagemId) VALUES
  (1, 'A', 'Costas', 1, 2, NULL);


-- -----------------------------------------------------------------------------
-- exercicio_treino  (exercicios de cada treino, com series/repeticoes/carga)
-- -----------------------------------------------------------------------------
CREATE TABLE exercicio_treino (
  id           INT          NOT NULL AUTO_INCREMENT,
  treinoId     INT          NOT NULL,
  codExercicio INT          NOT NULL,
  nome         VARCHAR(255) NOT NULL,
  series       INT          NOT NULL,
  repeticoes   INT          NOT NULL,
  carga        DECIMAL(6,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_et_treino (treinoId),
  KEY idx_et_exercicio (codExercicio),
  CONSTRAINT fk_et_treino    FOREIGN KEY (treinoId)     REFERENCES treino (id)                  ON DELETE CASCADE,
  CONSTRAINT fk_et_exercicio FOREIGN KEY (codExercicio) REFERENCES exercicios (codExercicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO exercicio_treino (id, treinoId, codExercicio, nome, series, repeticoes, carga) VALUES
  (1, 1, 1, 'Supino Reto com Barra', 4, 10, 30.00),
  (2, 1, 2, 'Puxada Alta',           4, 12, 40.00);


-- -----------------------------------------------------------------------------
-- ficha_tecnica  (respostas do aluno ao pedir uma ficha de treino)
-- -----------------------------------------------------------------------------
CREATE TABLE ficha_tecnica (
  codFicha             INT          NOT NULL AUTO_INCREMENT,
  alunoId              INT          NOT NULL,
  altura               VARCHAR(10)  DEFAULT NULL,
  peso                 VARCHAR(10)  DEFAULT NULL,
  objetivos            VARCHAR(100) DEFAULT NULL,
  diasTreino           VARCHAR(250) DEFAULT NULL,
  experiencia          VARCHAR(250) DEFAULT NULL,
  preferencia          VARCHAR(250) DEFAULT NULL,
  restricoes           VARCHAR(250) DEFAULT NULL,
  habitos              VARCHAR(250) DEFAULT NULL,
  nivelCondicionamento VARCHAR(250) DEFAULT NULL,
  comentarios          VARCHAR(250) DEFAULT NULL,
  dataEmissao          DATE         NOT NULL,
  PRIMARY KEY (codFicha),
  KEY idx_ficha_aluno (alunoId),
  CONSTRAINT fk_ficha_aluno FOREIGN KEY (alunoId) REFERENCES aluno (codAluno) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO ficha_tecnica (codFicha, alunoId, altura, peso, objetivos, diasTreino, experiencia, preferencia, restricoes, habitos, nivelCondicionamento, comentarios, dataEmissao) VALUES
  (1, 1, '176', '76', 'Hipertrofia', 'Seg a Sex', 'Intermediário', 'Musculação', 'Nenhuma', 'Ativo', 'Bom', 'OK', CURDATE() - INTERVAL 30 DAY);


-- -----------------------------------------------------------------------------
-- feedback  (avaliacoes enviadas pelos alunos)
-- -----------------------------------------------------------------------------
CREATE TABLE feedback (
  codFeedback INT      NOT NULL AUTO_INCREMENT,
  mensagem    LONGTEXT DEFAULT NULL,
  estrelas    TINYINT  NOT NULL,
  alunoId     INT      DEFAULT NULL,
  criadoEm    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (codFeedback),
  KEY idx_feedback_aluno (alunoId),
  CONSTRAINT fk_feedback_aluno FOREIGN KEY (alunoId) REFERENCES aluno (codAluno) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO feedback (codFeedback, mensagem, estrelas, alunoId) VALUES
  (1, 'Achei a academia muito boa!', 5, NULL),
  (2, 'Estrutura boa',               4, NULL),
  (3, 'Pode melhorar',               3, NULL);


-- -----------------------------------------------------------------------------
-- canais_chat  (um canal PubNub por par instrutor <-> aluno)
-- -----------------------------------------------------------------------------
CREATE TABLE canais_chat (
  idCanalChat INT         NOT NULL AUTO_INCREMENT,
  nomeCanal   VARCHAR(50) NOT NULL,                  -- ex.: chat_2_10 (menor id primeiro)
  idPersonal  INT         NOT NULL,                  -- instrutor
  idUsuario   INT         NOT NULL,                  -- aluno
  criadoEm    DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (idCanalChat),
  UNIQUE KEY uk_canal_nome (nomeCanal),
  KEY idx_canal_personal (idPersonal),
  KEY idx_canal_usuario (idUsuario),
  CONSTRAINT fk_canal_personal FOREIGN KEY (idPersonal) REFERENCES aluno (codAluno) ON DELETE CASCADE,
  CONSTRAINT fk_canal_usuario  FOREIGN KEY (idUsuario)  REFERENCES aluno (codAluno) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
