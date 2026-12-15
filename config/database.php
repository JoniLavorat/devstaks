<?php
$database = new PDO('sqlite:' . __DIR__ . '/../devtasks.sqlite');
$database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$database->exec("CREATE TABLE IF NOT EXISTS locais_favoritos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    endereco TEXT
)");

$database->exec("CREATE TABLE IF NOT EXISTS pessoas_favoritas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    telefone TEXT
)");
$database->exec("CREATE TABLE IF NOT EXISTS tarefas (id INTEGER PRIMARY KEY AUTOINCREMENT, descricao TEXT NOT NULL)");
$colunas = $database->query("PRAGMA table_info(tarefas)")->fetchAll(PDO::FETCH_COLUMN, 1);

if (!in_array('favorita', $colunas, true)) {
    $database->exec("ALTER TABLE tarefas ADD COLUMN favorita INTEGER NOT NULL DEFAULT 0");
}
if (!in_array('data', $colunas, true)) {
    $database->exec("ALTER TABLE tarefas ADD COLUMN data DATE");
}
if (!in_array('pessoas', $colunas, true)) {
    $database->exec("ALTER TABLE tarefas ADD COLUMN pessoas TEXT");
}

if (!in_array('local', $colunas, true)) {
    $database->exec("ALTER TABLE tarefas ADD COLUMN local TEXT");
}

if (!in_array('descricao_detalhada', $colunas, true)) {
    $database->exec("ALTER TABLE tarefas ADD COLUMN descricao_detalhada TEXT");
}
if (!in_array('horario', $colunas, true)) {
    $database->exec("ALTER TABLE tarefas ADD COLUMN horario TEXT");
}
if (!in_array('lembrete', $colunas, true)) {
    $database->exec("ALTER TABLE tarefas ADD COLUMN lembrete INTEGER NOT NULL DEFAULT 30");
}

if (!in_array('lembrete_visto', $colunas, true)) {
    $database->exec("ALTER TABLE tarefas ADD COLUMN lembrete_visto INTEGER NOT NULL DEFAULT 0");
}
return $database;
