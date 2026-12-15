
<?php
$database = require __DIR__ . '/config/database.php';

// CADASTRAR LOCAL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar'])) {
    $nome = trim($_POST['nome'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');

    if ($nome !== '') {
        $comando = $database->prepare(
            "INSERT INTO locais_favoritos (nome, endereco)
             VALUES (:nome, :endereco)"
        );

        $comando->execute([
            ':nome' => $nome,
            ':endereco' => $endereco
        ]);
    }

    header('Location: locais.php');
    exit;
}

// EDITAR LOCAL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $nome = trim($_POST['nome'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');

    if ($nome !== '') {
        $comando = $database->prepare(
            "UPDATE locais_favoritos
             SET nome = :nome, endereco = :endereco
             WHERE id = :id"
        );

        $comando->execute([
            ':nome' => $nome,
            ':endereco' => $endereco,
            ':id' => $id
        ]);
    }

    header('Location: locais.php');
    exit;
}

// EXCLUIR LOCAL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir'])) {
    $id = (int) ($_POST['id'] ?? 0);

    $comando = $database->prepare(
        "DELETE FROM locais_favoritos WHERE id = :id"
    );

    $comando->execute([':id' => $id]);

    header('Location: locais.php');
    exit;
}

// BUSCAR LOCAIS
$consulta = $database->query(
    "SELECT * FROM locais_favoritos ORDER BY nome ASC"
);

$locais = $consulta->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Locais favoritos | Agenda Rocket</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<main class="container">

    <h1>📌 Locais favoritos</h1>

    <form method="POST" class="form-agenda">

        <label for="nome">Nome do local:</label>
        <input
            type="text"
            name="nome"
            id="nome"
            placeholder="Ex: Academia"
            required
        >

        <label for="endereco">Endereço:</label>
        <input
            type="text"
            name="endereco"
            id="endereco"
            placeholder="Digite o endereço"
        >

        <button type="submit" name="adicionar">
            + Salvar local
        </button>

    </form>

    <h2>Meus locais salvos 📍</h2>

    <?php if (empty($locais)): ?>

        <p>Nenhum local cadastrado ainda.</p>

    <?php else: ?>

        <?php foreach ($locais as $local): ?>

            <div class="card-tarefa">

                <h3><?= htmlspecialchars($local['nome']) ?></h3>

                <p>
                    📍 <?= htmlspecialchars($local['endereco'] ?? '') ?>
                </p>

                <details>
                    <summary>✏️ Editar local</summary>

                    <form method="POST" class="form-agenda">

                        <input
                            type="hidden"
                            name="id"
                            value="<?= $local['id'] ?>"
                        >

                        <label>Nome:</label>

                        <input
                            type="text"
                            name="nome"
                            value="<?= htmlspecialchars($local['nome']) ?>"
                            required
                        >

                        <label>Endereço:</label>

                        <input
                            type="text"
                            name="endereco"
                            value="<?= htmlspecialchars($local['endereco'] ?? '') ?>"
                        >

                        <button type="submit" name="editar">
                            Salvar alterações
                        </button>

                    </form>
                </details>

                <form method="POST"
                      onsubmit="return confirm('Deseja excluir este local?');">

                    <input
                        type="hidden"
                        name="id"
                        value="<?= $local['id'] ?>"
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
