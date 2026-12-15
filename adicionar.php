
<?php

// Verifica se o arquivo está sendo incluído pelo index.php.
$modoDrawer = $modoDrawer ?? false;

// Reutiliza a conexão existente ou cria uma nova.
if (!isset($database)) {
    $database = require __DIR__ . '/config/database.php';
}

// BUSCAR PESSOAS FAVORITAS
$listaPessoas = $database->query(
    "SELECT nome FROM pessoas_favoritas ORDER BY nome"
)->fetchAll(PDO::FETCH_ASSOC);

// BUSCAR LOCAIS FAVORITOS
$listaLocais = $database->query(
    "SELECT nome FROM locais_favoritos ORDER BY nome"
)->fetchAll(PDO::FETCH_ASSOC);

// VALORES DO FORMULÁRIO
$valores = [
    'descricao' => $_POST['descricao'] ?? '',
    'data' => $_POST['data'] ?? '',
    'horario' => $_POST['horario'] ?? '',
    'lembrete' => $_POST['lembrete'] ?? '30',
    'local' => $_POST['local'] ?? '',
    'descricao_detalhada' => $_POST['descricao_detalhada'] ?? ''
];

$pessoasSelecionadas = $_POST['pessoas'] ?? [];

if (!is_array($pessoasSelecionadas)) {
    $pessoasSelecionadas = [];
}

$pessoasSelecionadas = array_values(
    array_filter(
        array_map(
            fn($nome) => is_string($nome) ? trim($nome) : '',
            $pessoasSelecionadas
        ),
        fn($nome) => $nome !== ''
    )
);

$erroCadastro = '';

// CADASTRAR TAREFA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar'])) {

    $descricao = trim($valores['descricao']);
    $data = trim($valores['data']);
    $horario = trim($valores['horario']);

    $dataObjeto = DateTime::createFromFormat('!Y-m-d', $data);

    $dataValida = (
        $dataObjeto !== false &&
        $dataObjeto->format('Y-m-d') === $data
    );

    $horarioValido = preg_match(
        '/^(?:[01]\d|2[0-3]):[0-5]\d$/',
        $horario
    );

    if ($descricao === '' || !$dataValida || !$horarioValido) {

        $erroCadastro = 'Preencha corretamente o nome, a data e o horário.';

    } else {

        // Pessoas selecionadas
        $pessoas = implode(', ', $pessoasSelecionadas);

        // Local selecionado
        $local = trim($valores['local']);

        // Descrição detalhada
        $descricao_detalhada = trim($valores['descricao_detalhada']);

        // Lembrete permitido
        $lembretesPermitidos = [0, 10, 30, 60, 1440];

        $lembrete = (int)$valores['lembrete'];

        if (!in_array($lembrete, $lembretesPermitidos, true)) {
            $lembrete = 30;
        }

        $comando = $database->prepare(
            "INSERT INTO tarefas
            (
                descricao,
                data,
                horario,
                pessoas,
                local,
                descricao_detalhada,
                lembrete
            )
            VALUES
            (
                :descricao,
                :data,
                :horario,
                :pessoas,
                :local,
                :descricao_detalhada,
                :lembrete
            )"
        );

        $comando->execute([
            ':descricao' => $descricao,
            ':data' => $data,
            ':horario' => $horario,
            ':pessoas' => $pessoas,
            ':local' => $local,
            ':descricao_detalhada' => $descricao_detalhada,
            ':lembrete' => $lembrete
        ]);

        // Voltar ao projeto depois de cadastrar.
        header('Location: index.php?cadastro=sucesso');
        exit;
    }
}

// CLASSE DO FORMULÁRIO
$classeFormulario = $modoDrawer
    ? 'form-agenda drawer-form'
    : 'form-agenda';

?>

<?php if (!$modoDrawer): ?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Adicionar tarefa | Agenda Rocket</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<main class="container">

    <h1>Nova tarefa 🚀</h1>

<?php endif; ?>


<?php if ($erroCadastro !== ''): ?>

    <p class="mensagem-erro">
        <?= htmlspecialchars($erroCadastro, ENT_QUOTES, 'UTF-8') ?>
    </p>

<?php endif; ?>


<form method="POST" action="adicionar.php" class="<?= $classeFormulario ?>">

    <input
        type="text"
        name="descricao"
        placeholder="Nome da tarefa"
        value="<?= htmlspecialchars($valores['descricao'], ENT_QUOTES, 'UTF-8') ?>"
        required
    >

    <input
        type="date"
        name="data"
        value="<?= htmlspecialchars($valores['data'], ENT_QUOTES, 'UTF-8') ?>"
        required
    >

    <input
        type="time"
        name="horario"
        value="<?= htmlspecialchars($valores['horario'], ENT_QUOTES, 'UTF-8') ?>"
        required
    >

    <label for="lembrete">
        🔔 Avisar com antecedência:
    </label>

    <select name="lembrete" id="lembrete">

        <option value="0" <?= $valores['lembrete'] == '0' ? 'selected' : '' ?>>
            Sem lembrete
        </option>

        <option value="10" <?= $valores['lembrete'] == '10' ? 'selected' : '' ?>>
            10 minutos antes
        </option>

        <option value="30" <?= $valores['lembrete'] == '30' ? 'selected' : '' ?>>
            30 minutos antes
        </option>

        <option value="60" <?= $valores['lembrete'] == '60' ? 'selected' : '' ?>>
            1 hora antes
        </option>

        <option value="1440" <?= $valores['lembrete'] == '1440' ? 'selected' : '' ?>>
            1 dia antes
        </option>

    </select>

    <label>
        👥 Pessoas envolvidas:
    </label>

    <?php if (count($listaPessoas) > 0): ?>

        <?php foreach ($listaPessoas as $pessoa): ?>

            <label>

                <input
                    type="checkbox"
                    name="pessoas[]"
                    value="<?= htmlspecialchars($pessoa['nome'], ENT_QUOTES, 'UTF-8') ?>"
                    <?= in_array($pessoa['nome'], $pessoasSelecionadas, true) ? 'checked' : '' ?>
                >

                <?= htmlspecialchars($pessoa['nome'], ENT_QUOTES, 'UTF-8') ?>

            </label>

        <?php endforeach; ?>

    <?php else: ?>

        <p>Nenhuma pessoa cadastrada.</p>

    <?php endif; ?>

    <label for="local">
        📍 Local do compromisso:
    </label>

    <select name="local" id="local">

        <option value="">Selecione um local</option>

        <?php foreach ($listaLocais as $lugar): ?>

            <option
                value="<?= htmlspecialchars($lugar['nome'], ENT_QUOTES, 'UTF-8') ?>"
                <?= $valores['local'] === $lugar['nome'] ? 'selected' : '' ?>
            >
                <?= htmlspecialchars($lugar['nome'], ENT_QUOTES, 'UTF-8') ?>
            </option>

        <?php endforeach; ?>

    </select>

    <textarea
        name="descricao_detalhada"
        placeholder="Descreva os detalhes do compromisso..."
        rows="5"
    ><?= htmlspecialchars($valores['descricao_detalhada'], ENT_QUOTES, 'UTF-8') ?></textarea>

    <button type="submit" name="adicionar">
        Salvar tarefa
    </button>

</form>


<?php if (!$modoDrawer): ?>

    <a href="index.php" class="btn-voltar">
        ← Voltar
    </a>

</main>

</body>
</html>

<?php endif; ?>
