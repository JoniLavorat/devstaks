<?php
$database = require __DIR__ . '/config/database.php';

$id = $_GET['id'] ?? null;
$comando = $database->prepare("SELECT * FROM tarefas WHERE id = :id");
$comando->execute([':id' => $id]);
$tarefa = $comando->fetch(PDO::FETCH_ASSOC);

if (!$tarefa) {
    echo "Compromisso não encontrado!";
    exit;
}
$lembrete = (int) ($_POST['lembrete'] ?? 30);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comando = $database->prepare(
        "UPDATE tarefas SET
        descricao = :descricao,
        data = :data,
        horario = :horario,
        lembrete = :lembrete,
        pessoas = :pessoas,
        local = :local,
        descricao_detalhada = :descricao_detalhada
        WHERE id = :id"
    );

    $comando->execute([
        ':descricao' => trim($_POST['descricao'] ?? ''),
        ':data' => $_POST['data'] ?? '',
        ':horario' => $_POST['horario'] ?? '',
        ':lembrete' => $lembrete,
        ':pessoas' => trim($_POST['pessoas'] ?? ''),
        ':local' => trim($_POST['local'] ?? ''),
        ':descricao_detalhada' => trim($_POST['descricao_detalhada'] ?? ''),
        ':id' => $id
    ]);

    header('Location: detalhes.php?id=' . $id);
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar compromisso | Agenda Rocket</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<main class="container">
    <h1>Editar compromisso ✏️</h1>
    <form method="POST" class="form-agenda">
        <input type="text" name="descricao" value="<?= htmlspecialchars($tarefa['descricao']) ?>" required>
<label for="lembrete">🔔 Avisar com antecedência:</label>

<select name="lembrete" id="lembrete">
    <option value="10" <?= ($tarefa['lembrete'] ?? 30) == 10 ? 'selected' : '' ?>>10 minutos antes</option>
    <option value="30" <?= ($tarefa['lembrete'] ?? 30) == 30 ? 'selected' : '' ?>>30 minutos antes</option>
    <option value="60" <?= ($tarefa['lembrete'] ?? 30) == 60 ? 'selected' : '' ?>>1 hora antes</option>
    <option value="1440" <?= ($tarefa['lembrete'] ?? 30) == 1440 ? 'selected' : '' ?>>1 dia antes</option>
</select>         <?= htmlspecialchars($tarefa['horario'] ?? '') ?>
        <input type="text" name="pessoas" value="<?= htmlspecialchars($tarefa['pessoas'] ?? '') ?>" placeholder="Pessoas envolvidas">
        <input type="text" name="local" value="<?= htmlspecialchars($tarefa['local'] ?? '') ?>" placeholder="Local do compromisso">
        <textarea name="descricao_detalhada" placeholder="Descreva os detalhes..." rows="5"><?= htmlspecialchars($tarefa['descricao_detalhada'] ?? '') ?></textarea>
        <button type="submit">Salvar alterações</button>
        </form>
        <a href="detalhes.php?id=<?= $id ?>" class="btn-voltar">← Voltar</a>
        </main>
</body>
</html>