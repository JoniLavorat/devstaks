
<?php
$database = require __DIR__ . '/config/database.php';

$consulta = $database->query(
    "SELECT * FROM tarefas
     ORDER BY data ASC, horario ASC"
);

$tarefas = $consulta->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda | Agenda Rocket</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<main class="container">

    <h1>📒 Minha agenda</h1>

    <a href="adicionar.php" class="btn-adicionar">
        + Adicionar compromisso
    </a>

    <?php if (empty($tarefas)): ?>

        <p>Você ainda não possui compromissos cadastrados.</p>

    <?php else: ?>

        <?php foreach ($tarefas as $tarefa): ?>

            <div class="card-tarefa">

                <h3>
                    <?= htmlspecialchars($tarefa['descricao']) ?>
                </h3>

                <p>
                    📅
                    <?= !empty($tarefa['data'])
                        ? date('d/m/Y', strtotime($tarefa['data']))
                        : 'Sem data' ?>
                </p>

                <p>
                    🕒
                    <?= htmlspecialchars($tarefa['horario'] ?? 'Sem horário') ?>
                </p>

                <p>
                    📍
                    <?= htmlspecialchars($tarefa['local'] ?? 'Sem local') ?>
                </p>

                <a href="detalhes.php?id=<?= (int)$tarefa['id'] ?>">
                    Ver detalhes
                </a>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

    <a href="index.php" class="btn-voltar">
        ← Voltar para página inicial
    </a>

</main>

</body>
</html>
