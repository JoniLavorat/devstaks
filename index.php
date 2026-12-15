
<?php
$database = require __DIR__ . '/config/database.php';

// FAVORITAR OU DESFAVORITAR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['favoritar'])) {
    $id = (int) ($_POST['id'] ?? 0);

    $comando = $database->prepare(
        "UPDATE tarefas
         SET favorita = CASE WHEN favorita = 1 THEN 0 ELSE 1 END
         WHERE id = :id"
    );

    $comando->execute([':id' => $id]);

    header('Location: index.php');
    exit;
}

// MARCAR LEMBRETE COMO VISTO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['marcar_visto'])) {
    $id = (int) ($_POST['id'] ?? 0);

    $comando = $database->prepare(
        "UPDATE tarefas SET lembrete_visto = 1 WHERE id = :id"
    );

    $comando->execute([':id' => $id]);

    header('Location: index.php');
    exit;
}

// SALVAR EDIÇÃO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_edicao'])) {
    $descricao = trim($_POST['descricao'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($id > 0 && $descricao !== '') {
        $comando = $database->prepare(
            "UPDATE tarefas SET descricao = :descricao WHERE id = :id"
        );

        $comando->execute([
            ':descricao' => $descricao,
            ':id' => $id
        ]);
    }

    header('Location: index.php');
    exit;
}

// CARREGAR TAREFA PARA EDIÇÃO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar'])) {
    $id = (int) ($_POST['id'] ?? 0);

    $comando = $database->prepare(
        "SELECT * FROM tarefas WHERE id = :id"
    );

    $comando->execute([':id' => $id]);
    $tarefa_em_edicao = $comando->fetch(PDO::FETCH_ASSOC);
}

// EXCLUIR TAREFA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir'])) {
    $id = (int) ($_POST['id'] ?? 0);

    $comando = $database->prepare(
        "DELETE FROM tarefas WHERE id = :id"
    );

    $comando->execute([':id' => $id]);

    header('Location: index.php');
    exit;
}

// ADICIONAR TAREFA SIMPLES
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar'])) {
    $tarefa = trim($_POST['tarefa'] ?? '');

    if ($tarefa !== '') {
        $comando = $database->prepare(
            "INSERT INTO tarefas (descricao) VALUES (:descricao)"
        );

        $comando->execute([':descricao' => $tarefa]);
    }

    header('Location: index.php');
    exit;
}

// BUSCAR TAREFAS
$consulta = $database->query(
    "SELECT * FROM tarefas ORDER BY id ASC"
);

$tarefas = $consulta->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevTasks.</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<main class="container">

    <div id="relogio"></div>

    <button id="menu-toggle" type="button" aria-expanded="false">
        ☰
    </button>

    <nav id="menu-opcoes" class="menu-escondido">
        <a href="locais.php">📌 Locais favoritos</a>
        <a href="pessoas.php">👤 Pessoas favoritas</a>
        <a href="agenda.php">📒 Agenda</a>
        <a href="calendario.php">📅 Calendário</a>
        <a href="favoritos.php">❤️ Favoritos</a>
    </nav>

    <h1>Agenda Rocket 🚀</h1>
    <h2> Sua agenda digital inteligente. </h2>


    <p>___________________________________________________________________________________________________</P>

    <h3>Minhas tarefas</h3>

    <?php if (($_GET['cadastro'] ?? '') === 'sucesso'): ?>
        <p class="mensagem-sucesso">
            ✓ Tarefa cadastrada com sucesso!
        </p>
    <?php endif; ?>

    <ul>

        <?php foreach ($tarefas as $numero => $tarefa): ?>

            <?php
            $horarioCompromisso = null;

            if (!empty($tarefa['data']) && !empty($tarefa['horario'])) {
                $horarioCompromisso = DateTime::createFromFormat(
                    '!Y-m-d H:i',
                    $tarefa['data'] . ' ' . $tarefa['horario'],
                    new DateTimeZone('America/Sao_Paulo')
                );
            }

            if ($horarioCompromisso) {
                $inicioLembrete = clone $horarioCompromisso;

                $inicioLembrete->modify(
                    '-' . (int)($tarefa['lembrete'] ?? 30) . ' minutes'
                );

                $agora = new DateTime(
                    'now',
                    new DateTimeZone('America/Sao_Paulo')
                );

                if (
                    $agora >= $inicioLembrete &&
                    $agora <= $horarioCompromisso &&
                    (int)($tarefa['lembrete_visto'] ?? 0) === 0
                ):
            ?>

                    <p style="color: #ff5555;">
                        🔔 Atenção! Seu compromisso
                        <?= htmlspecialchars($tarefa['descricao'], ENT_QUOTES, 'UTF-8') ?>
                        está próximo!
                    </p>

                    <script>
                    (() => {
                        const chave = "lembrete-notificado-<?= (int)$tarefa['id'] ?>";

                        const descricao = <?= json_encode(
                            $tarefa['descricao'],
                            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                        ) ?>;

                        if (
                            "Notification" in window &&
                            Notification.permission === "granted" &&
                            !sessionStorage.getItem(chave)
                        ) {
                            new Notification("DevTasks 🚀", {
                                body: "Seu compromisso " + descricao + " está próximo!"
                            });

                            sessionStorage.setItem(chave, "1");
                        }
                    })();
                    </script>

                    <form method="POST">
                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int)$tarefa['id'] ?>"
                        >

                        <button type="submit" name="marcar_visto">
                            ✓ Marcar como visto
                        </button>
                    </form>

            <?php
                endif;
            }
            ?>

            <li>

                <?php if (
                    isset($tarefa_em_edicao) &&
                    $tarefa_em_edicao['id'] == $tarefa['id']
                ): ?>

                    <form method="POST" class="form-agenda">

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int)$tarefa_em_edicao['id'] ?>"
                        >

                        <input
                            type="text"
                            name="descricao"
                            value="<?= htmlspecialchars($tarefa_em_edicao['descricao'], ENT_QUOTES, 'UTF-8') ?>"
                        >

                        <button type="submit" name="salvar_edicao">
                            Salvar alterações
                        </button>

                    </form>

                <?php else: ?>

                    <a href="detalhes.php?id=<?= (int)$tarefa['id'] ?>">
                        <?= $numero + 1 ?> -
                        <?= htmlspecialchars($tarefa['descricao'], ENT_QUOTES, 'UTF-8') ?>
                    </a>

                    <br>

                    <small>
                        📅
                        <?= !empty($tarefa['data'])
                            ? date('d/m/Y', strtotime($tarefa['data']))
                            : 'Sem data' ?>
                    </small>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int)$tarefa['id'] ?>"
                        >

                        <button
                            type="submit"
                            name="excluir"
                            class="btn-excluir"
                        >
                            Excluir
                        </button>

                    </form>

                    <form method="POST" class="form-favoritar">

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int)$tarefa['id'] ?>"
                        >

                        <button
                            type="submit"
                            name="favoritar"
                            class="btn-favoritar"
                        >
                            <?= (int)$tarefa['favorita'] === 1 ? '❤️' : '♡' ?>
                        </button>

                    </form>

                <?php endif; ?>

            </li>

        <?php endforeach; ?>

    </ul>

    <!-- BOTÃO QUE ABRE O DRAWER -->
    <button
        type="button"
        id="abrir-drawer"
        class="btn-adicionar"
        aria-controls="drawer-cadastro"
        aria-expanded="false"
    >
        + Adicionar tarefa
    </button>

</main>

<!-- FUNDO DESFOCADO -->
<div
    id="drawer-overlay"
    class="drawer-overlay"
    aria-hidden="true"
>

    <!-- PAINEL LATERAL ESQUERDO -->
    <aside
        id="drawer-cadastro"
        class="drawer-painel"
        role="dialog"
        aria-modal="true"
        aria-labelledby="drawer-titulo"
        tabindex="-1"
    >

        <header class="drawer-cabecalho">

            <div>
                <span class="drawer-legenda">DEVTASKS / NOVO</span>
                <h2 id="drawer-titulo">Criar tarefa 🚀</h2>
            </div>

            <button
                type="button"
                id="fechar-drawer"
                class="drawer-fechar"
                aria-label="Fechar painel"
            >
                ✕
            </button>

        </header>

        <?php
        // Reutiliza o formulário de adicionar.php dentro do Drawer.
        $modoDrawer = true;
        require __DIR__ . '/adicionar.php';
        unset($modoDrawer);
        ?>

    </aside>

</div>

<script src="assets/js/menu.js"></script>

<script>
// Atualização automática, sem fechar o Drawer enquanto estiver aberto.
setInterval(() => {
    if (!document.body.classList.contains('drawer-aberto')) {
        window.location.reload();
    }
}, 30000);

// Permissão para notificações.
if (
    "Notification" in window &&
    Notification.permission === "default"
) {
    Notification.requestPermission();
}
</script>

</body>
</html>
