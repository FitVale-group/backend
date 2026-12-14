<?php

declare(strict_types=1);

/**
 * Cria um banco SQLite descartável com o mesmo esquema/dados do fitvale.sql.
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
CREATE TABLE exercicios (codExercicio INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT NOT NULL, grupoMuscular TEXT, imagem TEXT);
CREATE TABLE imagem_upload (id INTEGER PRIMARY KEY AUTOINCREMENT, mime TEXT NOT NULL, tamanho INTEGER NOT NULL, dados BLOB NOT NULL, criadoEm TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE treino (id INTEGER PRIMARY KEY AUTOINCREMENT, nomeTreino TEXT NOT NULL, grupoMuscular TEXT,
  codAluno INTEGER NOT NULL REFERENCES aluno(codAluno) ON DELETE CASCADE, codInstrutor INTEGER REFERENCES aluno(codAluno) ON DELETE SET NULL,
  imagemId INTEGER REFERENCES imagem_upload(id) ON DELETE SET NULL, criadoEm TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE exercicio_treino (id INTEGER PRIMARY KEY AUTOINCREMENT, treinoId INTEGER NOT NULL REFERENCES treino(id) ON DELETE CASCADE,
  codExercicio INTEGER NOT NULL REFERENCES exercicios(codExercicio), nome TEXT NOT NULL, series INTEGER NOT NULL, repeticoes INTEGER NOT NULL, carga REAL NOT NULL DEFAULT 0);
CREATE TABLE ficha_tecnica (codFicha INTEGER PRIMARY KEY AUTOINCREMENT, alunoId INTEGER NOT NULL REFERENCES aluno(codAluno) ON DELETE CASCADE,
  altura TEXT, peso TEXT, objetivos TEXT, diasTreino TEXT, experiencia TEXT, preferencia TEXT, restricoes TEXT, habitos TEXT,
  nivelCondicionamento TEXT, comentarios TEXT, dataEmissao TEXT NOT NULL);
CREATE TABLE feedback (codFeedback INTEGER PRIMARY KEY AUTOINCREMENT, mensagem TEXT, estrelas INTEGER NOT NULL,
  alunoId INTEGER REFERENCES aluno(codAluno) ON DELETE SET NULL, criadoEm TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE canais_chat (idCanalChat INTEGER PRIMARY KEY AUTOINCREMENT, nomeCanal TEXT NOT NULL UNIQUE,
  idPersonal INTEGER NOT NULL REFERENCES aluno(codAluno) ON DELETE CASCADE, idUsuario INTEGER NOT NULL REFERENCES aluno(codAluno) ON DELETE CASCADE,
  criadoEm TEXT DEFAULT CURRENT_TIMESTAMP);
SQL);

$ago = static fn (int $d): string => date('Y-m-d', strtotime("-$d days"));
$hash = password_hash('1234', PASSWORD_BCRYPT);
$ins = $db->prepare('INSERT INTO aluno (codAluno,nome,dataNasc,email,senha,tipoUsuario,imagem,statusPagamento,pagamentoData) VALUES (?,?,?,?,?,?,?,?,?)');
foreach ([
    [1, 'Vitor Gabriel', '2006-08-09', 'vg', 'aluno', 'img/perfilVitor.png', 'pago', $ago(5)],
    [2, 'Kauã Moledo', '2006-09-08', 'kr', 'instrutor', 'img/perfilMoledo.png', 'pago', $ago(10)],
    [8, 'Murilo', '2006-08-09', 'ml', 'instrutor', 'img/muriloPerfil.jpeg', 'pago', null],
    [9, 'Geovanna', '2006-09-08', 'gp', 'aluno', 'img/perfilGeovanna.png', 'vencido', $ago(90)],
    [10, 'Ana Flávia', '2006-09-08', 'af', 'aluno', null, 'pago', $ago(40)], // 40 dias: vira "pendente"
] as [$id, $nome, $nasc, $login, $tipo, $img, $st, $pg]) {
    $ins->execute([$id, $nome, $nasc, $login, $hash, $tipo, $img, $st, $pg]);
}
$db->exec("INSERT INTO exercicios (codExercicio,nome,grupoMuscular) VALUES (1,'Supino Reto com Barra','Peito'),(2,'Puxada Alta','Costas'),(3,'Remada Curvada','Costas')");
$db->exec("INSERT INTO treino (id,nomeTreino,grupoMuscular,codAluno,codInstrutor) VALUES (1,'A','Costas',1,2)");
$db->exec("INSERT INTO exercicio_treino (treinoId,codExercicio,nome,series,repeticoes,carga) VALUES (1,1,'Supino Reto com Barra',4,10,30),(1,2,'Puxada Alta',4,12,40)");
echo "SQLite de teste criado em $path\n";
