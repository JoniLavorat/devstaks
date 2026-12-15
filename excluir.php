
<?php
$database = require __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;

    if ($id !== null) {
        $comando = $database->prepare(
            "DELETE FROM tarefas WHERE id = :id"
        );

        $comando->execute([':id' => $id]);
    }
}

header('Location: index.php');
exit;
