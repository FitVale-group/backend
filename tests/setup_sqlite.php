<?php

declare(strict_types=1);

/**
 * Cria um banco SQLite descartável com o mesmo esquema do fitvale.sql e poucos dados.
 * Serve só para testar a API sem precisar de um MySQL.
 *   php tests/setup_sqlite.php /tmp/fitvale-test.sqlite
 */
date_default_timezone_set('America/Sao_Paulo');
$path = $argv[1] ?? sys_get_temp_dir() . '/fitvale-test.sqlite';
@unlink($path);
$db = new PDO('sqlite:' . $path);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

$db->exec(<<<'SQL'
CREATE TABLE aluno (codAluno INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT NOT NULL, dataNasc TEXT, sexo TEXT, endereco TEXT, telefone TEXT,
  email TEXT NOT NULL UNIQUE, senha TEXT NOT NULL, tipoUsuario TEXT NOT NULL DEFAULT 'aluno', imagem TEXT,
  statusPagamento TEXT NOT NULL DEFAULT 'pendente', pagamentoData TEXT);
CREATE TABLE exercicios (codExercicio INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT NOT NULL, grupoMuscular TEXT, equipamento TEXT,
  unidade TEXT NOT NULL DEFAULT 'reps', imagem TEXT, descricao TEXT,
  nivel TEXT NOT NULL DEFAULT 'iniciante', passos TEXT, dica TEXT, erros TEXT, avancado TEXT, videoUrl TEXT);
CREATE TABLE imagem_upload (id INTEGER PRIMARY KEY AUTOINCREMENT, mime TEXT NOT NULL, tamanho INTEGER NOT NULL, dados BLOB NOT NULL, criadoEm TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE treino (id INTEGER PRIMARY KEY AUTOINCREMENT, nomeTreino TEXT NOT NULL, grupoMuscular TEXT, observacoes TEXT,
  codAluno INTEGER NOT NULL REFERENCES aluno(codAluno) ON DELETE CASCADE, codInstrutor INTEGER REFERENCES aluno(codAluno) ON DELETE SET NULL,
  ultimoEditorId INTEGER REFERENCES aluno(codAluno) ON DELETE SET NULL,
  imagemId INTEGER REFERENCES imagem_upload(id) ON DELETE SET NULL, criadoEm TEXT DEFAULT CURRENT_TIMESTAMP, atualizadoEm TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE exercicio_treino (id INTEGER PRIMARY KEY AUTOINCREMENT, treinoId INTEGER NOT NULL REFERENCES treino(id) ON DELETE CASCADE,
  codExercicio INTEGER NOT NULL REFERENCES exercicios(codExercicio), nome TEXT NOT NULL, series INTEGER NOT NULL, repeticoes INTEGER NOT NULL,
  carga REAL NOT NULL DEFAULT 0, descansoSeg INTEGER NOT NULL DEFAULT 60, ordem INTEGER NOT NULL DEFAULT 0);
CREATE TABLE treino_modelo (id INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT NOT NULL, nivel TEXT NOT NULL, objetivo TEXT, descricao TEXT,
  diasSemana INTEGER NOT NULL DEFAULT 3, duracaoMin INTEGER NOT NULL DEFAULT 45, kcal INTEGER NOT NULL DEFAULT 300, ordem INTEGER NOT NULL DEFAULT 0);
CREATE TABLE treino_modelo_item (id INTEGER PRIMARY KEY AUTOINCREMENT, modeloId INTEGER NOT NULL REFERENCES treino_modelo(id) ON DELETE CASCADE,
  dia TEXT NOT NULL, diaNome TEXT NOT NULL, grupoMuscular TEXT, codExercicio INTEGER NOT NULL REFERENCES exercicios(codExercicio),
  series INTEGER NOT NULL, repeticoes INTEGER NOT NULL, descansoSeg INTEGER NOT NULL DEFAULT 60, ordem INTEGER NOT NULL DEFAULT 0);
CREATE TABLE ficha_tecnica (codFicha INTEGER PRIMARY KEY AUTOINCREMENT, alunoId INTEGER NOT NULL REFERENCES aluno(codAluno) ON DELETE CASCADE,
  altura TEXT, peso TEXT, objetivos TEXT, diasTreino TEXT, experiencia TEXT, preferencia TEXT, restricoes TEXT, habitos TEXT,
  nivelCondicionamento TEXT, comentarios TEXT, dataEmissao TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'aberta',
  instrutorId INTEGER REFERENCES aluno(codAluno) ON DELETE SET NULL, preferidoId INTEGER REFERENCES aluno(codAluno) ON DELETE SET NULL);
CREATE TABLE feedback (codFeedback INTEGER PRIMARY KEY AUTOINCREMENT, mensagem TEXT, estrelas INTEGER NOT NULL,
  alunoId INTEGER REFERENCES aluno(codAluno) ON DELETE SET NULL, permiteExibir INTEGER NOT NULL DEFAULT 0, oculto INTEGER NOT NULL DEFAULT 0,
  criadoEm TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE pagamento (id INTEGER PRIMARY KEY AUTOINCREMENT, alunoId INTEGER NOT NULL REFERENCES aluno(codAluno) ON DELETE CASCADE,
  referencia TEXT NOT NULL, dataPagamento TEXT NOT NULL, registradoPor INTEGER REFERENCES aluno(codAluno) ON DELETE SET NULL, criadoEm TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE canais_chat (idCanalChat INTEGER PRIMARY KEY AUTOINCREMENT, nomeCanal TEXT NOT NULL UNIQUE, tipo TEXT NOT NULL DEFAULT 'direto',
  idPersonal INTEGER REFERENCES aluno(codAluno) ON DELETE CASCADE, idUsuario INTEGER NOT NULL REFERENCES aluno(codAluno) ON DELETE CASCADE,
  criadoEm TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE mensagem_chat (id INTEGER PRIMARY KEY AUTOINCREMENT, canalId INTEGER NOT NULL REFERENCES canais_chat(idCanalChat) ON DELETE CASCADE,
  remetenteId INTEGER NOT NULL REFERENCES aluno(codAluno) ON DELETE CASCADE, texto TEXT NOT NULL, criadoEm TEXT DEFAULT CURRENT_TIMESTAMP, lidaEm TEXT);
SQL);

$ago = static fn (int $d): string => date('Y-m-d', strtotime("-$d days"));
$hash = password_hash('1234', PASSWORD_BCRYPT);
$ins = $db->prepare('INSERT INTO aluno (codAluno,nome,dataNasc,email,senha,tipoUsuario,imagem,statusPagamento,pagamentoData) VALUES (?,?,?,?,?,?,?,?,?)');
foreach ([
    [1, 'Vitor Gabriel', '2006-08-09', 'vg', 'aluno', 'img/perfilVitor.png', 'pago', $ago(5)],
    [2, 'Kauã Moledo', '2006-09-08', 'kr', 'instrutor', 'img/perfilMoledo.png', 'pago', null],
    [8, 'Murilo', '2006-08-09', 'ml', 'instrutor', 'img/muriloPerfil.jpeg', 'pago', null],
    [9, 'Geovanna', '2006-09-08', 'gp', 'aluno', 'img/perfilGeovanna.png', 'vencido', $ago(90)],
    [10, 'Ana Flávia', '2006-09-08', 'af', 'aluno', null, 'pago', $ago(40)], // 40 dias: vira "pendente"
    [12, 'Administração FitVale', null, 'admin', 'admin', 'img/fitvale.png', 'pago', null],
] as [$id, $nome, $nasc, $login, $tipo, $img, $st, $pg]) {
    $ins->execute([$id, $nome, $nasc, $login, $hash, $tipo, $img, $st, $pg]);
}
$db->exec("INSERT INTO exercicios (codExercicio,nome,grupoMuscular,equipamento,unidade,descricao) VALUES
  (1,'Supino Reto com Barra','Peito','Barra e banco','reps','Deite no banco...'),
  (2,'Puxada Alta','Costas','Polia alta','reps','Sentado, puxe a barra...'),
  (3,'Remada Curvada','Costas','Barra','reps','Tronco inclinado...'),
  (4,'Agachamento Livre','Pernas','Barra','reps','Pés na largura dos ombros...'),
  (5,'Prancha Isométrica','Abdômen','Peso do corpo','seg','Apoie antebraços...')");
$db->exec("UPDATE exercicios SET nivel='intermediario', passos='Deite no banco.|Desça a barra.|Empurre.', dica='Comece leve.', erros='Quicar a barra.', avancado='Pausa de 1s.' WHERE codExercicio=1");
$db->exec("INSERT INTO treino (id,nomeTreino,grupoMuscular,codAluno,codInstrutor,ultimoEditorId) VALUES (1,'A','Costas',1,2,2)");
$db->exec("INSERT INTO exercicio_treino (treinoId,codExercicio,nome,series,repeticoes,carga,ordem) VALUES (1,1,'Supino Reto com Barra',4,10,30,1),(1,2,'Puxada Alta',4,12,40,2)");
$db->exec("INSERT INTO treino_modelo (id,nome,nivel,objetivo,descricao,diasSemana,duracaoMin,kcal) VALUES
  (1,'Full Body Iniciante','Iniciante','Condicionamento','Treino completo',3,50,400),(2,'Core & Abs','Todos os níveis','Definição','Abdômen',3,25,200)");
$db->exec("INSERT INTO treino_modelo_item (modeloId,dia,diaNome,grupoMuscular,codExercicio,series,repeticoes,descansoSeg,ordem) VALUES
  (1,'A','Corpo todo A','Corpo todo',4,3,12,60,1),(1,'A','Corpo todo A','Corpo todo',1,3,12,60,2),(1,'B','Corpo todo B','Corpo todo',2,3,12,60,3),
  (2,'A','Core','Abdômen',5,3,45,30,1)");
$db->exec("INSERT INTO feedback (mensagem,estrelas,alunoId,permiteExibir,oculto,criadoEm) VALUES
  ('Muito boa a academia!',5,1,1,0,'" . $ago(3) . " 10:00:00'),('Reclamação privada',2,9,0,0,'" . $ago(2) . " 10:00:00')");
echo "SQLite de teste criado em $path\n";
