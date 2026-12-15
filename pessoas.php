
<?php
$database = require __DIR__ . '/config/database.php';

// CADASTRAR PESSOA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar'])) {
    $nome = trim($_POST['nome'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');

    if ($nome !== '') {
        $comando = $database->prepare(
            "INSERT INTO pessoas_favoritas (nome, telefone)
             VALUES (:nome, :telefone)"
        );

        $comando->execute([
            ':nome' => $nome,
            ':telefone' => $telefone
        ]);
    }

    header('Location: pessoas.php');
    exit;
}

// EDITAR PESSOA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $nome = trim($_POST['nome'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');

    if ($id > 0 && $nome !== '') {
        $comando = $database->prepare(
            "UPDATE pessoas_favoritas
             SET nome = :nome, telefone = :telefone
             WHERE id = :id"
        );

        $comando->execute([
            ':nome' => $nome,
            ':telefone' => $telefone,
            ':id' => $id
        ]);
    }

    header('Location: pessoas.php');
    exit;
}

// EXCLUIR PESSOA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir'])) {
    $id = (int) ($_POST['id'] ?? 0);

    $comando = $database->prepare(
        "DELETE FROM pessoas_favoritas WHERE id = :id"
    );

    $comando->execute([':id' => $id]);

    header('Location: pessoas.php');
    exit;
}

// BUSCAR PESSOAS
$consulta = $database->query(
    "SELECT * FROM pessoas_favoritas ORDER BY nome ASC"
);

$pessoas = $consulta->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pessoas favoritas | Agenda Rocket</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<main class="container">

    <h1>👤 Pessoas favoritas</h1>

    <!-- CADASTRAR PESSOA -->
    <form method="POST" class="form-agenda">

        <label for="nome">Nome:</label>

        <input
            type="text"
            name="nome"
            id="nome"
            placeholder="Nome da pessoa"
            required
        >

        <label for="telefone">Telefone:</label>

        <input
            type="tel"
            name="telefone"
            id="telefone"
            placeholder="(00) 00000-0000"
        >

        <button type="submit" name="adicionar">
            + Salvar pessoa
        </button>

    </form>

    <h2>Minha lista de pessoas ❤️</h2>

    <?php if (empty($pessoas)): ?>

        <p>Nenhuma pessoa cadastrada ainda.</p>

    <?php else: ?>

        <?php foreach ($pessoas as $pessoa): ?>

            <div class="card-tarefa">

                <h3>
                    <?= htmlspecialchars($pessoa['nome']) ?>
                </h3>

                <p>
                    📞 <?= htmlspecialchars($pessoa['telefone'] ?? '') ?>
                </p>

                <!-- EDITAR PESSOA -->
                <details>

                    <summary>✏️ Editar pessoa</summary>

                    <form method="POST" class="form-agenda">

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int) $pessoa['id'] ?>"
                        >

                        <label>Nome:</label>

                        <input
                            type="text"
                            name="nome"
                            value="<?= htmlspecialchars($pessoa['nome']) ?>"
                            required
                        >

                        <label>Telefone:</label>

                        <input
                            type="tel"
                            name="telefone"
                            value="<?= htmlspecialchars($pessoa['telefone'] ?? '') ?>"
                        >

                        <button type="submit" name="editar">
                            Salvar alterações
                        </button>

                    </form>

                </details>

                <!-- EXCLUIR PESSOA -->
                <form
                    method="POST"
                    onsubmit="return confirm('Deseja excluir esta pessoa?');"
                >

                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int) $pessoa['id'] ?>"
                    >

                    <button type="submit" name="excluir" class="btn-excluir">
                        🗑️ Excluir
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
