
<?php
$database = require __DIR__ . '/config/database.php';

// Buscar somente tarefas favoritas
$consulta = $database->prepare(
    "SELECT * FROM tarefas
     WHERE favorita = 1
     ORDER BY data ASC, horario ASC"
);

$consulta->execute();

$tarefas = $consulta->fetchAll(PDO::FETCH_ASSOC);

// Remover dos favoritos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['desfavoritar'])) {

    $id = (int) ($_POST['id'] ?? 0);

    $comando = $database->prepare(
        "UPDATE tarefas SET favorita = 0 WHERE id = :id"
    );

    $comando->execute([':id' => $id]);

    header('Location: favoritos.php');
    exit;
}

// Atualizar lista depois das operações
$consulta = $database->prepare(
    "SELECT * FROM tarefas
     WHERE favorita = 1
     ORDER BY data ASC, horario ASC"
);

$consulta->execute();

$tarefas = $consulta->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Favoritos | Agenda Rocket</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<main class="container">

    <h1>❤️ Meus compromissos favoritos</h1>

    <?php if (empty($tarefas)): ?>

        <p>Você ainda não possui compromissos favoritos.</p>

    <?php else: ?>

        <?php foreach ($tarefas as $tarefa): ?>

            <div class="card-tarefa">

                <h3>
                    ❤️ <?= htmlspecialchars($tarefa['descricao']) ?>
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

                <form method="POST">
                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int)$tarefa['id'] ?>"
                    >

                    <button
                        type="submit"
                        name="desfavoritar"
                        class="btn-excluir"
                    >
                        Remover dos favoritos
                    </button>
                </form>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

    <a href="index.php" class="btn-voltar">
        ← Voltar para agenda
    </a>

</main>

</body>
</html>
