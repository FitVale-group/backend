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
--   kr (instrutor) | ml (instrutor) | admin (administracao da academia)
-- As senhas ficam salvas com hash bcrypt (nunca em texto puro).
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS mensagem_chat;
DROP TABLE IF EXISTS canais_chat;
DROP TABLE IF EXISTS pagamento;
DROP TABLE IF EXISTS treino_modelo_item;
DROP TABLE IF EXISTS treino_modelo;
DROP TABLE IF EXISTS exercicio_treino;
DROP TABLE IF EXISTS treino;
DROP TABLE IF EXISTS imagem_upload;
DROP TABLE IF EXISTS ficha_tecnica;
DROP TABLE IF EXISTS feedback;
DROP TABLE IF EXISTS exercicios;
DROP TABLE IF EXISTS aluno;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- aluno  (alunos, instrutores e administracao; o campo tipoUsuario diferencia)
-- -----------------------------------------------------------------------------
CREATE TABLE aluno (
  codAluno        INT          NOT NULL AUTO_INCREMENT,
  nome            VARCHAR(100) NOT NULL,
  dataNasc        DATE         DEFAULT NULL,
  sexo            VARCHAR(20)  DEFAULT NULL,
  endereco        VARCHAR(100) DEFAULT NULL,
  telefone        VARCHAR(20)  DEFAULT NULL,
  email           VARCHAR(100) NOT NULL,                       -- usado como login
  senha           VARCHAR(255) NOT NULL,                       -- hash bcrypt
  tipoUsuario     ENUM('aluno','instrutor','admin') NOT NULL DEFAULT 'aluno',
  imagem          VARCHAR(255) DEFAULT NULL,                   -- caminho (img/x.png) ou upload:ID (foto enviada pelo app)
  statusPagamento ENUM('pago','pendente','vencido') NOT NULL DEFAULT 'pendente',
  pagamentoData   DATE         DEFAULT NULL,                   -- data do ultimo pagamento confirmado
  PRIMARY KEY (codAluno),
  UNIQUE KEY uk_aluno_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO aluno (codAluno, nome, dataNasc, sexo, endereco, telefone, email, senha, tipoUsuario, imagem, statusPagamento, pagamentoData) VALUES
  (1,  'Vitor Gabriel Mandira Soares',  '2006-08-09', 'Masculino', 'Jacupiranga', '999999999', 'vg', '$2y$10$v38zVeSreQbsqyPvcUG2z.JSg9uGFGsQxgvrUHephxKBY7aPEoAvS', 'aluno',     'img/perfilVitor.png',    'pago',    CURDATE() - INTERVAL 5   DAY),
  (2,  'Kauã Ribeiro e Moledo',         '2006-09-08', 'Feminino',  'Jacupiranga', '999999999', 'kr', '$2y$10$pFlsOtv6c3x9z4Jg.QZSSuxEDjJmWJErzKI5PX9r7XPD2XhCXStiy', 'instrutor', 'img/perfilMoledo.png',   'pago',    NULL),
  (8,  'Murilo de Lima Martins',        '2006-08-09', 'Masculino', 'Jacupiranga', '12314212',  'ml', '$2y$10$0Sbvr1pHvG6KPikJHNiD.epm5uzQTZnyJSp8IY8/eE/mhsdB7mFHC', 'instrutor', 'img/muriloPerfil.jpeg',  'pago',    NULL),
  (9,  'Geovanna Pereira da Silva',     '2006-09-08', 'Feminino',  'Jacupiranga', '888888888', 'gp', '$2y$10$69NiYGN2XZ84shkI7qd0OOLItxJBIwmOhRXxPVlMJxatFIRCA42da', 'aluno',     'img/perfilGeovanna.png', 'vencido', CURDATE() - INTERVAL 90  DAY),
  (10, 'Ana Flávia Cardozo Ribeiro',    '2006-09-08', 'Feminino',  'Jacupiranga', '999999999', 'af', '$2y$10$0zuyRHczyCLxyv0M5WdCeuDSCSsb0URmLPENZX6YSyW5ibu234Aaq', 'aluno',     'img/perfilFlavia.png',   'pago',    CURDATE() - INTERVAL 12  DAY),
  (11, 'Ana Kelly Santos Mascarenhas',  '2006-08-09', 'Feminino',  'Jacupiranga', '999999999', 'ak', '$2y$10$Un0krGTVVrThvsPjWsHzIef8dFdfSW94SyAzDpOOHHYyWZqRekbzq', 'aluno',     'img/perfilKelly.png',    'vencido', CURDATE() - INTERVAL 200 DAY),
  (12, 'Administração FitVale',         NULL,         NULL,        'Jacupiranga', '000000000', 'admin', '$2y$10$v38zVeSreQbsqyPvcUG2z.JSg9uGFGsQxgvrUHephxKBY7aPEoAvS', 'admin',  'img/fitvale.png',        'pago',    NULL);


-- -----------------------------------------------------------------------------
-- exercicios  (catalogo usado na montagem de treinos)
--   unidade: reps (repeticoes) | seg (segundos) | min (minutos)
--   imagem:  opcional. Para usar foto de um exercicio, coloque o arquivo em
--            public/img/exercicios/ e grave o caminho aqui (ex.: img/exercicios/agachamento.png).
--            Sem foto, o app mostra um icone do grupo muscular.
-- -----------------------------------------------------------------------------
CREATE TABLE exercicios (
  codExercicio  INT          NOT NULL AUTO_INCREMENT,
  nome          VARCHAR(255) NOT NULL,
  grupoMuscular VARCHAR(255) DEFAULT NULL,
  equipamento   VARCHAR(120) DEFAULT NULL,
  unidade       VARCHAR(10)  NOT NULL DEFAULT 'reps',
  imagem        VARCHAR(255) DEFAULT NULL,
  descricao     TEXT         DEFAULT NULL,
  PRIMARY KEY (codExercicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO exercicios (codExercicio, nome, grupoMuscular, equipamento, unidade, imagem, descricao) VALUES
  (1, 'Supino Reto com Barra', 'Peito', 'Barra e banco', 'reps', 'img/SupinoRetoComBarra.png', 'Deite no banco, desça a barra até a linha do peito e empurre até estender os braços sem travar os cotovelos.'),
  (2, 'Puxada Alta', 'Costas', 'Polia alta', 'reps', NULL, 'Sentado, puxe a barra até a altura do queixo levando os cotovelos para baixo e para trás.'),
  (3, 'Remada Curvada', 'Costas', 'Barra', 'reps', NULL, 'Com o tronco inclinado e a coluna reta, puxe a barra em direção ao abdômen.'),
  (4, 'Rosca Direta com Barra', 'Bíceps', 'Barra', 'reps', NULL, 'Em pé, flexione os cotovelos levando a barra até os ombros, sem balançar o tronco.'),
  (5, 'Rosca Direta com Halteres', 'Bíceps', 'Halteres', 'reps', NULL, 'Alterne ou levante os dois halteres juntos, mantendo os cotovelos junto ao corpo.'),
  (6, 'Supino Inclinado com Halteres', 'Peito', 'Halteres e banco inclinado', 'reps', NULL, 'No banco inclinado, empurre os halteres para cima e desça devagar até alinhar com o peito.'),
  (7, 'Crucifixo com Halteres', 'Peito', 'Halteres e banco', 'reps', NULL, 'Com leve flexão nos cotovelos, abra os braços até sentir o peito alongar e feche em arco.'),
  (8, 'Barra Fixa', 'Costas', 'Barra fixa', 'reps', NULL, 'Pendurado na barra, puxe o corpo até o queixo passar da barra e desça com controle.'),
  (9, 'Agachamento Livre', 'Pernas', 'Barra ou peso do corpo', 'reps', NULL, 'Pés na largura dos ombros, desça até as coxas ficarem paralelas ao chão mantendo o tronco firme.'),
  (10, 'Leg Press 45°', 'Pernas', 'Máquina leg press', 'reps', NULL, 'Empurre a plataforma sem tirar a lombar do encosto e sem travar os joelhos no final.'),
  (11, 'Cadeira Extensora', 'Pernas', 'Máquina', 'reps', NULL, 'Estenda os joelhos até a perna ficar reta e volte devagar.'),
  (12, 'Mesa Flexora', 'Pernas', 'Máquina', 'reps', NULL, 'Deitado de bruços, flexione os joelhos levando o calcanhar em direção ao glúteo.'),
  (13, 'Elevação Pélvica', 'Glúteos', 'Barra ou peso do corpo', 'reps', NULL, 'Com as costas apoiadas no banco, suba o quadril até alinhar com o tronco e contraia o glúteo.'),
  (14, 'Desenvolvimento com Halteres', 'Ombros', 'Halteres', 'reps', NULL, 'Sentado ou em pé, empurre os halteres acima da cabeça e desça até a altura das orelhas.'),
  (15, 'Elevação Lateral', 'Ombros', 'Halteres', 'reps', NULL, 'Eleve os braços para os lados até a altura dos ombros, com os cotovelos levemente flexionados.'),
  (16, 'Tríceps Pulley', 'Tríceps', 'Polia alta', 'reps', NULL, 'Com os cotovelos junto ao corpo, estenda os braços para baixo e volte devagar.'),
  (17, 'Tríceps Testa', 'Tríceps', 'Barra W e banco', 'reps', NULL, 'Deitado, flexione só os cotovelos levando a barra em direção à testa e estenda novamente.'),
  (18, 'Abdominal Supra', 'Abdômen', 'Peso do corpo', 'reps', NULL, 'Deitado, eleve os ombros do chão contraindo o abdômen, sem puxar o pescoço.'),
  (19, 'Prancha Isométrica', 'Abdômen', 'Peso do corpo', 'seg', NULL, 'Apoie antebraços e pontas dos pés, mantendo o corpo reto como uma tábua.'),
  (20, 'Panturrilha em Pé', 'Pernas', 'Máquina ou degrau', 'reps', NULL, 'Suba na ponta dos pés o máximo possível e desça alongando a panturrilha.'),
  (21, 'Flexão de Braço', 'Peito', 'Peso do corpo', 'reps', NULL, 'Com o corpo alinhado, desça o peito até perto do chão e empurre de volta.'),
  (22, 'Crossover na Polia', 'Peito', 'Polias', 'reps', NULL, 'Com os braços abertos, puxe os cabos à frente do corpo juntando as mãos na altura do peito.'),
  (23, 'Remada Baixa na Polia', 'Costas', 'Polia baixa', 'reps', NULL, 'Sentado, puxe o triângulo até o abdômen juntando as escápulas e volte devagar.'),
  (24, 'Remada Unilateral (Serrote)', 'Costas', 'Halter e banco', 'reps', NULL, 'Apoie um joelho e uma mão no banco e puxe o halter até a lateral do tronco.'),
  (25, 'Rosca Martelo', 'Bíceps', 'Halteres', 'reps', NULL, 'Com as palmas voltadas uma para a outra, flexione os cotovelos mantendo os punhos firmes.'),
  (26, 'Tríceps Mergulho no Banco', 'Tríceps', 'Banco', 'reps', NULL, 'Com as mãos no banco atrás do corpo, flexione os cotovelos e empurre de volta.'),
  (27, 'Elevação Frontal', 'Ombros', 'Halteres ou barra', 'reps', NULL, 'Eleve os braços à frente até a altura dos ombros e desça controlando.'),
  (28, 'Encolhimento de Ombros', 'Ombros', 'Halteres ou barra', 'reps', NULL, 'Com os braços estendidos, eleve os ombros em direção às orelhas e segure um instante.'),
  (29, 'Afundo (Passada)', 'Pernas', 'Halteres ou peso do corpo', 'reps', NULL, 'Dê um passo à frente e desça até os dois joelhos formarem 90 graus; volte e alterne.'),
  (30, 'Stiff', 'Pernas', 'Barra ou halteres', 'reps', NULL, 'Com os joelhos levemente flexionados, incline o tronco com a coluna reta e volte contraindo posteriores e glúteos.'),
  (31, 'Glúteo na Polia (Coice)', 'Glúteos', 'Polia com tornozeleira', 'reps', NULL, 'De frente para a polia, estenda a perna para trás sem arquear a lombar.'),
  (32, 'Elevação de Pernas', 'Abdômen', 'Barra ou banco', 'reps', NULL, 'Deitado ou pendurado, eleve as pernas até 90 graus contraindo o abdômen.'),
  (33, 'Esteira (caminhada ou corrida)', 'Cardio', 'Esteira', 'min', NULL, 'Mantenha um ritmo que permita conversar com um pouco de esforço.'),
  (34, 'Bicicleta Ergométrica', 'Cardio', 'Bicicleta', 'min', NULL, 'Pedale com a postura ereta e carga moderada para trabalhar o condicionamento.'),
  (35, 'Remo Ergométrico', 'Cardio', 'Máquina de remo', 'min', NULL, 'Empurre com as pernas, depois puxe com as costas e braços em um movimento contínuo.'),
  (36, 'Burpee', 'Corpo todo', 'Peso do corpo', 'reps', NULL, 'Agache, jogue os pés para trás, faça uma flexão, volte e finalize com um salto.'),
  (37, 'Agachamento com Salto', 'Pernas', 'Peso do corpo', 'reps', NULL, 'Desça em agachamento e salte com força, aterrissando suave e já voltando a descer.'),
  (38, 'Abdominal Bicicleta', 'Abdômen', 'Peso do corpo', 'reps', NULL, 'Deitado, leve cotovelo e joelho opostos um ao encontro do outro de forma alternada.');


-- -----------------------------------------------------------------------------
-- imagem_upload  (fotos enviadas pelo app; ficam no banco porque o disco do
--                 Render e apagado a cada deploy/reinicio)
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
-- treino  (pertence a um aluno; codInstrutor e nulo quando o proprio aluno monta)
-- -----------------------------------------------------------------------------
CREATE TABLE treino (
  id             INT          NOT NULL AUTO_INCREMENT,
  nomeTreino     VARCHAR(255) NOT NULL,
  grupoMuscular  VARCHAR(255) DEFAULT NULL,
  observacoes    TEXT         DEFAULT NULL,
  codAluno       INT          NOT NULL,
  codInstrutor   INT          DEFAULT NULL,                 -- quem criou, se foi um instrutor
  ultimoEditorId INT          DEFAULT NULL,                 -- quem editou por ultimo
  imagemId       INT          DEFAULT NULL,
  criadoEm       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizadoEm   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_treino_aluno (codAluno),
  KEY idx_treino_instrutor (codInstrutor),
  CONSTRAINT fk_treino_aluno     FOREIGN KEY (codAluno)       REFERENCES aluno (codAluno)   ON DELETE CASCADE,
  CONSTRAINT fk_treino_instrutor FOREIGN KEY (codInstrutor)   REFERENCES aluno (codAluno)   ON DELETE SET NULL,
  CONSTRAINT fk_treino_editor    FOREIGN KEY (ultimoEditorId) REFERENCES aluno (codAluno)   ON DELETE SET NULL,
  CONSTRAINT fk_treino_imagem    FOREIGN KEY (imagemId)       REFERENCES imagem_upload (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO treino (id, nomeTreino, grupoMuscular, observacoes, codAluno, codInstrutor, ultimoEditorId, imagemId) VALUES
  (1, 'Treino A - Costas e Peito', 'Peito · Costas', 'Descanse 60 a 90 segundos entre as séries.', 1, 2, 2, NULL);


-- -----------------------------------------------------------------------------
-- exercicio_treino  (exercicios de cada treino, na ordem em que aparecem)
-- -----------------------------------------------------------------------------
CREATE TABLE exercicio_treino (
  id           INT          NOT NULL AUTO_INCREMENT,
  treinoId     INT          NOT NULL,
  codExercicio INT          NOT NULL,
  nome         VARCHAR(255) NOT NULL,
  series       INT          NOT NULL,
  repeticoes   INT          NOT NULL,                       -- repeticoes, segundos ou minutos (ver exercicios.unidade)
  carga        DECIMAL(6,2) NOT NULL DEFAULT 0,
  descansoSeg  INT          NOT NULL DEFAULT 60,
  ordem        INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_et_treino (treinoId),
  KEY idx_et_exercicio (codExercicio),
  CONSTRAINT fk_et_treino    FOREIGN KEY (treinoId)     REFERENCES treino (id)                 ON DELETE CASCADE,
  CONSTRAINT fk_et_exercicio FOREIGN KEY (codExercicio) REFERENCES exercicios (codExercicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO exercicio_treino (id, treinoId, codExercicio, nome, series, repeticoes, carga, descansoSeg, ordem) VALUES
  (1, 1, 1, 'Supino Reto com Barra', 4, 10, 30.00, 90, 1),
  (2, 1, 2, 'Puxada Alta',           4, 12, 40.00, 60, 2);


-- -----------------------------------------------------------------------------
-- treino_modelo / treino_modelo_item  (treinos pre-montados da academia)
--   Cada modelo tem 1 ou mais "dias" (A, B, C). Ao usar um modelo, o app cria
--   uma copia (um treino por dia) na conta do aluno, que pode editar depois.
-- -----------------------------------------------------------------------------
CREATE TABLE treino_modelo (
  id         INT          NOT NULL AUTO_INCREMENT,
  nome       VARCHAR(120) NOT NULL,
  nivel      VARCHAR(40)  NOT NULL,
  objetivo   VARCHAR(120) DEFAULT NULL,
  descricao  VARCHAR(255) DEFAULT NULL,
  diasSemana TINYINT      NOT NULL DEFAULT 3,
  duracaoMin INT          NOT NULL DEFAULT 45,              -- duracao estimada de cada sessao
  kcal       INT          NOT NULL DEFAULT 300,              -- gasto calorico estimado de cada sessao
  ordem      INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO treino_modelo (id, nome, nivel, objetivo, descricao, diasSemana, duracaoMin, kcal, ordem) VALUES
  (1, 'Full Body Iniciante', 'Iniciante', 'Condicionamento geral', 'Treino completo para todo o corpo em cada sessão, ideal para quem está começando.', 3, 50, 400, 1),
  (2, 'Treino de Força ABC', 'Intermediário', 'Hipertrofia', 'Divisão ABC com foco em hipertrofia e ganho de massa muscular.', 3, 60, 450, 2),
  (3, 'HIIT Cardio', 'Avançado', 'Emagrecimento', 'Alta intensidade para queimar gordura rapidamente.', 3, 30, 380, 3),
  (4, 'Core & Abs', 'Todos os níveis', 'Definição abdominal', 'Fortalecimento do core e definição abdominal em uma sessão curta.', 3, 25, 200, 4),
  (5, 'Glúteos e Pernas', 'Intermediário', 'Definição e força', 'Foco em glúteos e membros inferiores.', 2, 55, 420, 5);

CREATE TABLE treino_modelo_item (
  id            INT          NOT NULL AUTO_INCREMENT,
  modeloId      INT          NOT NULL,
  dia           VARCHAR(5)   NOT NULL,
  diaNome       VARCHAR(80)  NOT NULL,
  grupoMuscular VARCHAR(120) DEFAULT NULL,
  codExercicio  INT          NOT NULL,
  series        INT          NOT NULL,
  repeticoes    INT          NOT NULL,
  descansoSeg   INT          NOT NULL DEFAULT 60,
  ordem         INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_tmi_modelo (modeloId),
  CONSTRAINT fk_tmi_modelo    FOREIGN KEY (modeloId)     REFERENCES treino_modelo (id) ON DELETE CASCADE,
  CONSTRAINT fk_tmi_exercicio FOREIGN KEY (codExercicio) REFERENCES exercicios (codExercicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO treino_modelo_item (id, modeloId, dia, diaNome, grupoMuscular, codExercicio, series, repeticoes, descansoSeg, ordem) VALUES
  (1, 1, 'A', 'Corpo todo A', 'Corpo todo', 9, 3, 12, 60, 1),
  (2, 1, 'A', 'Corpo todo A', 'Corpo todo', 1, 3, 12, 60, 2),
  (3, 1, 'A', 'Corpo todo A', 'Corpo todo', 2, 3, 12, 60, 3),
  (4, 1, 'A', 'Corpo todo A', 'Corpo todo', 14, 3, 12, 60, 4),
  (5, 1, 'A', 'Corpo todo A', 'Corpo todo', 19, 3, 30, 45, 5),
  (6, 1, 'B', 'Corpo todo B', 'Corpo todo', 10, 3, 12, 60, 6),
  (7, 1, 'B', 'Corpo todo B', 'Corpo todo', 6, 3, 12, 60, 7),
  (8, 1, 'B', 'Corpo todo B', 'Corpo todo', 23, 3, 12, 60, 8),
  (9, 1, 'B', 'Corpo todo B', 'Corpo todo', 15, 3, 12, 45, 9),
  (10, 1, 'B', 'Corpo todo B', 'Corpo todo', 18, 3, 15, 45, 10),
  (11, 2, 'A', 'Peito e Tríceps', 'Peito · Tríceps', 1, 4, 8, 90, 1),
  (12, 2, 'A', 'Peito e Tríceps', 'Peito · Tríceps', 6, 4, 10, 75, 2),
  (13, 2, 'A', 'Peito e Tríceps', 'Peito · Tríceps', 7, 3, 12, 60, 3),
  (14, 2, 'A', 'Peito e Tríceps', 'Peito · Tríceps', 16, 4, 12, 60, 4),
  (15, 2, 'A', 'Peito e Tríceps', 'Peito · Tríceps', 17, 3, 10, 60, 5),
  (16, 2, 'B', 'Costas e Bíceps', 'Costas · Bíceps', 8, 4, 8, 90, 6),
  (17, 2, 'B', 'Costas e Bíceps', 'Costas · Bíceps', 3, 4, 10, 75, 7),
  (18, 2, 'B', 'Costas e Bíceps', 'Costas · Bíceps', 2, 3, 12, 60, 8),
  (19, 2, 'B', 'Costas e Bíceps', 'Costas · Bíceps', 4, 4, 10, 60, 9),
  (20, 2, 'B', 'Costas e Bíceps', 'Costas · Bíceps', 25, 3, 12, 60, 10),
  (21, 2, 'C', 'Pernas e Ombros', 'Pernas · Ombros', 9, 4, 8, 90, 11),
  (22, 2, 'C', 'Pernas e Ombros', 'Pernas · Ombros', 10, 4, 12, 75, 12),
  (23, 2, 'C', 'Pernas e Ombros', 'Pernas · Ombros', 30, 3, 10, 75, 13),
  (24, 2, 'C', 'Pernas e Ombros', 'Pernas · Ombros', 12, 3, 12, 60, 14),
  (25, 2, 'C', 'Pernas e Ombros', 'Pernas · Ombros', 14, 4, 10, 60, 15),
  (26, 2, 'C', 'Pernas e Ombros', 'Pernas · Ombros', 15, 3, 12, 45, 16),
  (27, 2, 'C', 'Pernas e Ombros', 'Pernas · Ombros', 20, 4, 15, 45, 17),
  (28, 3, 'A', 'Circuito intenso', 'Corpo todo', 33, 5, 1, 0, 1),
  (29, 3, 'A', 'Circuito intenso', 'Corpo todo', 36, 4, 12, 30, 2),
  (30, 3, 'A', 'Circuito intenso', 'Corpo todo', 37, 4, 15, 30, 3),
  (31, 3, 'A', 'Circuito intenso', 'Corpo todo', 21, 4, 15, 30, 4),
  (32, 3, 'A', 'Circuito intenso', 'Corpo todo', 35, 1, 10, 0, 5),
  (33, 3, 'A', 'Circuito intenso', 'Corpo todo', 19, 3, 45, 30, 6),
  (34, 4, 'A', 'Core completo', 'Abdômen', 18, 3, 20, 30, 1),
  (35, 4, 'A', 'Core completo', 'Abdômen', 32, 3, 15, 30, 2),
  (36, 4, 'A', 'Core completo', 'Abdômen', 38, 3, 20, 30, 3),
  (37, 4, 'A', 'Core completo', 'Abdômen', 19, 3, 45, 30, 4),
  (38, 5, 'A', 'Glúteos e Pernas', 'Glúteos · Pernas', 13, 4, 12, 75, 1),
  (39, 5, 'A', 'Glúteos e Pernas', 'Glúteos · Pernas', 9, 4, 12, 75, 2),
  (40, 5, 'A', 'Glúteos e Pernas', 'Glúteos · Pernas', 29, 3, 12, 60, 3),
  (41, 5, 'A', 'Glúteos e Pernas', 'Glúteos · Pernas', 31, 3, 15, 45, 4),
  (42, 5, 'A', 'Glúteos e Pernas', 'Glúteos · Pernas', 11, 3, 15, 45, 5),
  (43, 5, 'A', 'Glúteos e Pernas', 'Glúteos · Pernas', 12, 3, 12, 60, 6),
  (44, 5, 'A', 'Glúteos e Pernas', 'Glúteos · Pernas', 20, 4, 15, 45, 7);


-- -----------------------------------------------------------------------------
-- ficha_tecnica  (pedido de treino: o aluno responde e um instrutor assume)
--   status: aberta -> em_atendimento (instrutor assumiu) -> atendida (treino emitido)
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
  status               ENUM('aberta','em_atendimento','atendida') NOT NULL DEFAULT 'aberta',
  instrutorId          INT          DEFAULT NULL,           -- instrutor que assumiu o pedido
  preferidoId          INT          DEFAULT NULL,           -- instrutor que o aluno preferiu (opcional)
  PRIMARY KEY (codFicha),
  KEY idx_ficha_aluno (alunoId),
  CONSTRAINT fk_ficha_aluno     FOREIGN KEY (alunoId)     REFERENCES aluno (codAluno) ON DELETE CASCADE,
  CONSTRAINT fk_ficha_instrutor FOREIGN KEY (instrutorId) REFERENCES aluno (codAluno) ON DELETE SET NULL,
  CONSTRAINT fk_ficha_preferido FOREIGN KEY (preferidoId) REFERENCES aluno (codAluno) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO ficha_tecnica (codFicha, alunoId, altura, peso, objetivos, diasTreino, experiencia, preferencia, restricoes, habitos, nivelCondicionamento, comentarios, dataEmissao, status, instrutorId, preferidoId) VALUES
  (1, 1,  '176', '76', 'Hipertrofia',  '4 dias por semana', 'Intermediário', 'Musculação', 'Nenhuma', 'Ativo', 'Bom', 'Quero focar em peito e costas.', CURDATE() - INTERVAL 30 DAY, 'atendida', 2, 2),
  (2, 10, '165', '58', 'Emagrecimento', '3 dias por semana', 'Iniciante',     'Musculação e cardio', 'Nenhuma', 'Sedentário', 'Regular', 'Nunca treinei, preciso de ajuda.', CURDATE() - INTERVAL 2 DAY, 'aberta', NULL, NULL);


-- -----------------------------------------------------------------------------
-- feedback  (avaliacoes dos alunos)
--   permiteExibir: o aluno autorizou mostrar o comentario na tela inicial
--   oculto:        a administracao escondeu o comentario da tela inicial
-- -----------------------------------------------------------------------------
CREATE TABLE feedback (
  codFeedback  INT        NOT NULL AUTO_INCREMENT,
  mensagem     LONGTEXT   DEFAULT NULL,
  estrelas     TINYINT    NOT NULL,
  alunoId      INT        DEFAULT NULL,
  permiteExibir TINYINT(1) NOT NULL DEFAULT 0,
  oculto       TINYINT(1) NOT NULL DEFAULT 0,
  criadoEm     DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (codFeedback),
  KEY idx_feedback_aluno (alunoId),
  CONSTRAINT fk_feedback_aluno FOREIGN KEY (alunoId) REFERENCES aluno (codAluno) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO feedback (codFeedback, mensagem, estrelas, alunoId, permiteExibir, oculto, criadoEm) VALUES
  (1, 'Achei a academia muito boa! Os instrutores são atenciosos e os treinos são excelentes.', 5, 1,  1, 0, NOW() - INTERVAL 12 DAY),
  (2, 'Estrutura muito boa e o aplicativo facilita bastante o acompanhamento dos treinos.',      4, 10, 1, 0, NOW() - INTERVAL 20 DAY),
  (3, 'Ambiente agradável e equipamentos novos. Recomendo!',                                    5, 1,  1, 0, NOW() - INTERVAL 40 DAY),
  (4, 'Pode melhorar o horário de funcionamento aos domingos.',                                 3, 9,  0, 0, NOW() - INTERVAL 3 DAY);


-- -----------------------------------------------------------------------------
-- pagamento  (mensalidades confirmadas pela administracao; o app nao mexe com dinheiro)
-- -----------------------------------------------------------------------------
CREATE TABLE pagamento (
  id            INT      NOT NULL AUTO_INCREMENT,
  alunoId       INT      NOT NULL,
  referencia    CHAR(7)  NOT NULL,                          -- mes pago, ex.: 2026-12
  dataPagamento DATE     NOT NULL,
  registradoPor INT      DEFAULT NULL,                      -- administrador que deu o ok
  criadoEm      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pag_aluno (alunoId),
  CONSTRAINT fk_pag_aluno FOREIGN KEY (alunoId)       REFERENCES aluno (codAluno) ON DELETE CASCADE,
  CONSTRAINT fk_pag_admin FOREIGN KEY (registradoPor) REFERENCES aluno (codAluno) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO pagamento (alunoId, referencia, dataPagamento, registradoPor) VALUES
  (1,  DATE_FORMAT(CURDATE() - INTERVAL 65 DAY, '%Y-%m'), CURDATE() - INTERVAL 65 DAY, 12),
  (1,  DATE_FORMAT(CURDATE() - INTERVAL 35 DAY, '%Y-%m'), CURDATE() - INTERVAL 35 DAY, 12),
  (1,  DATE_FORMAT(CURDATE() - INTERVAL 5 DAY,  '%Y-%m'), CURDATE() - INTERVAL 5 DAY,  12),
  (10, DATE_FORMAT(CURDATE() - INTERVAL 42 DAY, '%Y-%m'), CURDATE() - INTERVAL 42 DAY, 12),
  (10, DATE_FORMAT(CURDATE() - INTERVAL 12 DAY, '%Y-%m'), CURDATE() - INTERVAL 12 DAY, 12),
  (9,  DATE_FORMAT(CURDATE() - INTERVAL 90 DAY, '%Y-%m'), CURDATE() - INTERVAL 90 DAY, 12),
  (11, DATE_FORMAT(CURDATE() - INTERVAL 200 DAY,'%Y-%m'), CURDATE() - INTERVAL 200 DAY,12);


-- -----------------------------------------------------------------------------
-- canais_chat / mensagem_chat  (chat guardado no servidor)
--   tipo 'direto':  conversa entre duas pessoas (aluno x instrutor ou instrutor x instrutor)
--   tipo 'sistema': canal de cada usuario com a administracao da FitVale
--                   (reclamacoes, duvidas e avisos gerais da academia)
-- -----------------------------------------------------------------------------
CREATE TABLE canais_chat (
  idCanalChat INT         NOT NULL AUTO_INCREMENT,
  nomeCanal   VARCHAR(80) NOT NULL,
  tipo        ENUM('direto','sistema') NOT NULL DEFAULT 'direto',
  idPersonal  INT         DEFAULT NULL,                     -- instrutor (direto) ou nulo (sistema)
  idUsuario   INT         NOT NULL,                         -- aluno/instrutor dono do canal
  criadoEm    DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (idCanalChat),
  UNIQUE KEY uk_canal_nome (nomeCanal),
  CONSTRAINT fk_canal_personal FOREIGN KEY (idPersonal) REFERENCES aluno (codAluno) ON DELETE CASCADE,
  CONSTRAINT fk_canal_usuario  FOREIGN KEY (idUsuario)  REFERENCES aluno (codAluno) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE mensagem_chat (
  id          INT      NOT NULL AUTO_INCREMENT,
  canalId     INT      NOT NULL,
  remetenteId INT      NOT NULL,
  texto       TEXT     NOT NULL,
  criadoEm    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  lidaEm      DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_msg_canal (canalId, id),
  CONSTRAINT fk_msg_canal FOREIGN KEY (canalId)     REFERENCES canais_chat (idCanalChat) ON DELETE CASCADE,
  CONSTRAINT fk_msg_rem   FOREIGN KEY (remetenteId) REFERENCES aluno (codAluno)          ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO canais_chat (idCanalChat, nomeCanal, tipo, idPersonal, idUsuario) VALUES
  (1, 'chat_1_2',  'direto',  2,    1),
  (2, 'sistema_1', 'sistema', NULL, 1);

INSERT INTO mensagem_chat (canalId, remetenteId, texto, criadoEm, lidaEm) VALUES
  (1, 1, 'Oi, professor! Posso aumentar a carga do supino?',                        NOW() - INTERVAL 2 HOUR, NOW() - INTERVAL 1 HOUR),
  (1, 2, 'Pode sim! Aumente 2 kg e me conte como foi a última série.',              NOW() - INTERVAL 1 HOUR, NOW() - INTERVAL 30 MINUTE),
  (2, 12, 'Bem-vindo à FitVale! Aqui você recebe avisos da academia e pode falar com a administração.', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY);
