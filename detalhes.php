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
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes do compromisso | Agenda Rocket</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="container">
    <h1>Detalhes do compromisso 📅</h1>
    <h2><?= htmlspecialchars($tarefa['descricao']) ?></h2>
    <p>📅 Data: <?= !empty($tarefa['data']) ? date('d/m/Y', strtotime($tarefa['data'])) : 'Não informada' ?></p>
    <p>🕒 Horário: <?= htmlspecialchars($tarefa['horario'] ?? 'Não informado') ?></p>
    <p>👥 Pessoas: <?= htmlspecialchars($tarefa['pessoas'] ?? 'Não informadas') ?></p>
    <p>📍 Local: <?= htmlspecialchars($tarefa['local'] ?? 'Não informado') ?></p>
    <p>📝 Descrição:</p>
<p><?= nl2br(htmlspecialchars($tarefa['descricao_detalhada'] ?? 'Sem descrição')) ?></p>
<a href="index.php" class="btn-voltar">← Voltar para agenda</a>
<a href="editar.php?id=<?= $id ?>" class="btn-voltar">✏️ Editar compromisso</a>
<form method="POST" action="excluir.php" onsubmit="return confirm('Tem certeza que deseja excluir este compromisso?');">
    <input type="hidden" name="id" value="<?= $id ?>">
    <button type="submit">🗑️ Excluir compromisso</button>
</form>
</main>

</body>
</html>