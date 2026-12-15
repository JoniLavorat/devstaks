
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
    <title>Agenda Rocket</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<main class="container">

    <div class="topbar-clock" aria-label="Hora atual e controle dos lembretes">
        <div id="relogio" aria-label="Hora atual"></div>
        <button
            type="button"
            id="ativar-som"
            class="btn-som"
            aria-label="Ativar som dos lembretes"
            aria-pressed="false"
            title="Ativar som dos lembretes"
        >
            <svg class="sound-icon sound-icon-on" aria-hidden="true" viewBox="0 0 24 24"><path d="M3 9v6h4l5 4V5L7 9H3Zm13.5 3a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4Zm-2.5-9v2.1a7 7 0 0 1 0 13.8V21a9 9 0 0 0 0-18Z"/></svg>
            <svg class="sound-icon sound-icon-off" aria-hidden="true" viewBox="0 0 24 24"><path d="M3 9v6h4l5 4V5L7 9H3Zm13.6 3 2.4 2.4 1.4-1.4-2.4-2.4 2.4-2.4L19 6.8l-2.4 2.4-2.4-2.4-1.4 1.4 2.4 2.4-2.4 2.4 1.4 1.4 2.4-2.4Z"/></svg>
        </button>
    </div>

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


    <hr class="section-divider" aria-hidden="true">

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
            $inicioLembrete = null;
            $minutosLembrete = (int)($tarefa['lembrete'] ?? 30);

            if (!empty($tarefa['data']) && !empty($tarefa['horario'])) {
                $horarioCompromisso = DateTime::createFromFormat(
                    '!Y-m-d H:i',
                    $tarefa['data'] . ' ' . $tarefa['horario'],
                    new DateTimeZone('America/Sao_Paulo')
                );
            }

            if ($horarioCompromisso && $minutosLembrete > 0) {
                $inicioLembrete = clone $horarioCompromisso;

                $inicioLembrete->modify(
                    '-' . $minutosLembrete . ' minutes'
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

                   <p
    class="aviso-lembrete"
    data-tarefa-id="<?= (int)$tarefa['id'] ?>"
    style="color: #ff5555;"
>
                        🔔 Atenção! Seu compromisso
                        <?= htmlspecialchars($tarefa['descricao'], ENT_QUOTES, 'UTF-8') ?>
                        está próximo!
                    </p>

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

            <li
                data-tarefa-id="<?= (int)$tarefa['id'] ?>"
                data-horario-lembrete="<?= $inicioLembrete ? $inicioLembrete->getTimestamp() : '' ?>"
                data-horario-compromisso="<?= $horarioCompromisso ? $horarioCompromisso->getTimestamp() : '' ?>"
                data-descricao="<?= htmlspecialchars($tarefa['descricao'], ENT_QUOTES, 'UTF-8') ?>"
            >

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
                <span class="drawer-legenda">Nova Agenda</span>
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
if (
    "Notification" in window &&
    Notification.permission === "default"
) {
    Notification.requestPermission().catch((erro) => {
        console.warn("Não foi possível solicitar permissão para notificações.", erro);
    });
}
</script>







<footer class="site-footer">
    <p class="site-footer__credit">Desenvolvido e pensado por <strong>Joni Lavorat</strong></p>
    <nav class="site-footer__links" aria-label="Redes sociais">
        <a href="https://www.linkedin.com/in/walter-lavorat/" target="_blank" rel="noopener noreferrer">
            <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                <path d="M5.2 3.5a2.1 2.1 0 1 1 0 4.2 2.1 2.1 0 0 1 0-4.2ZM3.4 9h3.6v11.6H3.4V9Zm5.8 0h3.4v1.6h.1c.5-.9 1.7-2 3.5-2 3.7 0 4.4 2.4 4.4 5.5v6.5H17v-5.8c0-1.4 0-3.2-2-3.2s-2.3 1.5-2.3 3.1v5.9H9.2V9Z"/>
            </svg>
            <span>LinkedIn</span>
        </a>
        <a href="https://github.com/JoniLavorat" target="_blank" rel="noopener noreferrer">
            <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                <path d="M12 .9a11.1 11.1 0 0 0-3.5 21.6c.6.1.8-.2.8-.6v-2.1c-3.3.7-4-1.4-4-1.4-.5-1.3-1.3-1.6-1.3-1.6-1.1-.7.1-.7.1-.7 1.2.1 1.8 1.2 1.8 1.2 1.1 1.8 2.8 1.3 3.5 1 .1-.8.4-1.3.8-1.6-2.6-.3-5.3-1.3-5.3-5.8 0-1.3.5-2.3 1.2-3.1-.1-.3-.5-1.5.1-3.1 0 0 1-.3 3.2 1.2a11 11 0 0 1 5.8 0c2.2-1.5 3.2-1.2 3.2-1.2.6 1.6.2 2.8.1 3.1.8.8 1.2 1.8 1.2 3.1 0 4.5-2.7 5.5-5.3 5.8.4.4.8 1.1.8 2.1v3.1c0 .4.2.7.8.6A11.1 11.1 0 0 0 12 .9Z"/>
            </svg>
            <span>GitHub</span>
        </a>
    </nav>
</footer>
</body>
</html>
