
<?php
$database = require __DIR__ . '/config/database.php';

date_default_timezone_set('America/Sao_Paulo');

// Nomes dos meses
$meses = [
    1 => 'Janeiro',
    2 => 'Fevereiro',
    3 => 'Março',
    4 => 'Abril',
    5 => 'Maio',
    6 => 'Junho',
    7 => 'Julho',
    8 => 'Agosto',
    9 => 'Setembro',
    10 => 'Outubro',
    11 => 'Novembro',
    12 => 'Dezembro'
];

// Mês selecionado
$mesAtual = $_GET['mes'] ?? date('Y-m');

if (!preg_match('/^\d{4}-\d{2}$/', $mesAtual)) {
    $mesAtual = date('Y-m');
}

$primeiroDia = DateTimeImmutable::createFromFormat(
    '!Y-m-d',
    $mesAtual . '-01'
);

if (!$primeiroDia || $primeiroDia->format('Y-m') !== $mesAtual) {
    $primeiroDia = new DateTimeImmutable('first day of this month');
    $mesAtual = $primeiroDia->format('Y-m');
}

$ultimoDia = $primeiroDia->modify('last day of this month');

$mesAnterior = $primeiroDia->modify('-1 month')->format('Y-m');
$proximoMes = $primeiroDia->modify('+1 month')->format('Y-m');

$nomeMes = $meses[(int) $primeiroDia->format('n')];
$ano = $primeiroDia->format('Y');

// Dia selecionado
$diaSelecionado = $_GET['dia'] ?? date('Y-m-d');

$dataSelecionada = DateTimeImmutable::createFromFormat(
    '!Y-m-d',
    $diaSelecionado
);

if (
    !$dataSelecionada ||
    $dataSelecionada->format('Y-m-d') !== $diaSelecionado ||
    $dataSelecionada < $primeiroDia ||
    $dataSelecionada > $ultimoDia
) {
    $diaSelecionado = $primeiroDia->format('Y-m-d');
}

// Buscar compromissos do mês
$comando = $database->prepare(
    "SELECT id, descricao, data, horario
     FROM tarefas
     WHERE data >= :inicio AND data <= :fim
     ORDER BY data ASC, horario ASC"
);

$comando->execute([
    ':inicio' => $primeiroDia->format('Y-m-d'),
    ':fim' => $ultimoDia->format('Y-m-d')
]);

$tarefas = $comando->fetchAll(PDO::FETCH_ASSOC);

// Organizar compromissos por dia
$tarefasPorDia = [];

foreach ($tarefas as $tarefa) {
    $data = $tarefa['data'];

    if (!isset($tarefasPorDia[$data])) {
        $tarefasPorDia[$data] = [];
    }

    $tarefasPorDia[$data][] = $tarefa;
}

// Montar calendário começando na segunda-feira
$inicioSemana = (int) $primeiroDia->format('N') - 1;

$totalDias = (int) $ultimoDia->format('j');

$totalCelulas = (int) ceil(
    ($inicioSemana + $totalDias) / 7
) * 7;

$primeiraCelula = $primeiroDia->modify(
    '-' . $inicioSemana . ' days'
);

// Compromissos do dia selecionado
$tarefasSelecionadas = $tarefasPorDia[$diaSelecionado] ?? [];

$dataBonita = DateTimeImmutable::createFromFormat(
    '!Y-m-d',
    $diaSelecionado
);

$diasSemana = [
    'Seg',
    'Ter',
    'Qua',
    'Qui',
    'Sex',
    'Sáb',
    'Dom'
];
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Calendário | Agenda Rocket</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        /* CALENDÁRIO */

        .calendario-container {
            max-width: 850px;
            margin: 25px auto;
        }

        .calendario-topo {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .calendario-topo h2 {
            margin: 0;
            text-align: center;
            font-size: 25px;
        }

        .navegacao-mes {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .navegacao-mes a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: #21262d;
            border: 1px solid #30363d;
            border-radius: 9px;
            color: #00ff88;
            text-decoration: none;
            font-size: 22px;
            transition: 0.2s;
        }

        .navegacao-mes a:hover {
            background: #30363d;
            transform: scale(1.05);
        }

        .botao-hoje {
            background: #00ff88;
            color: #0d1117;
            padding: 10px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        .calendario-grade {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 8px;
        }

        .dia-semana {
            text-align: center;
            color: #8b949e;
            font-size: 13px;
            font-weight: bold;
            padding: 10px 0;
        }

        .dia-calendario {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            min-height: 90px;
            padding: 12px 5px;
            background: #0d1117;
            border: 1px solid #30363d;
            border-radius: 10px;
            color: #c9d1d9;
            text-decoration: none;
            transition: 0.2s;
        }

        .dia-calendario:hover {
            border-color: #00ff88;
            background: #161f27;
            transform: translateY(-2px);
        }

        .dia-calendario.outro-mes {
            opacity: 0.25;
        }

        .dia-calendario.hoje {
            border: 1px solid #00ff88;
        }

        .dia-calendario.selecionado {
            background: #103b2b;
            border: 2px solid #00ff88;
        }

        .numero-dia {
            font-size: 15px;
            font-weight: bold;
        }

        .indicador-tarefas {
            margin-top: 9px;
            display: flex;
            justify-content: center;
            gap: 4px;
            flex-wrap: wrap;
        }

        .bolinha-tarefa {
            width: 7px;
            height: 7px;
            background: #00ff88;
            border-radius: 50%;
        }

        .quantidade-tarefas {
            color: #00ff88;
            font-size: 11px;
            font-weight: bold;
            margin-top: 5px;
        }

        /* COMPROMISSOS DO DIA */

        .compromissos-dia {
            margin-top: 30px;
            padding: 22px;
            background: #0d1117;
            border: 1px solid #30363d;
            border-radius: 12px;
        }

        .compromissos-dia h2 {
            margin-top: 0;
            color: #00ff88;
            font-size: 20px;
        }

        .card-compromisso {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 15px;
            margin-top: 12px;
            background: #161b22;
            border: 1px solid #30363d;
            border-left: 4px solid #00ff88;
            border-radius: 8px;
        }

        .informacoes-compromisso {
            min-width: 0;
        }

        .informacoes-compromisso strong {
            display: block;
            color: #c9d1d9;
            margin-bottom: 7px;
        }

        .horario-compromisso {
            color: #00ff88;
            font-size: 13px;
        }

        .link-compromisso {
            color: #00ff88;
            text-decoration: none;
            font-weight: bold;
            font-size: 13px;
            white-space: nowrap;
        }

        .link-compromisso:hover {
            text-decoration: underline;
        }

        .sem-compromissos {
            color: #8b949e;
            text-align: center;
            padding: 20px 5px;
        }

        .legenda-calendario {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            color: #8b949e;
            font-size: 12px;
            margin-top: 18px;
        }

        .legenda-calendario span {
            width: 8px;
            height: 8px;
            background: #00ff88;
            border-radius: 50%;
        }

        @media (max-width: 600px) {
            .calendario-topo {
                flex-wrap: wrap;
                justify-content: center;
            }

            .calendario-topo h2 {
                width: 100%;
                order: -1;
            }

            .calendario-grade {
                gap: 4px;
            }

            .dia-calendario {
                min-height: 65px;
                padding: 9px 2px;
                border-radius: 7px;
            }

            .dia-semana {
                font-size: 11px;
            }

            .numero-dia {
                font-size: 13px;
            }

            .quantidade-tarefas {
                font-size: 9px;
            }

            .compromissos-dia {
                padding: 15px;
            }

            .card-compromisso {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<main class="container">

    <h1>📅 Meu calendário</h1>

    <div class="calendario-container">

        <div class="calendario-topo">

            <div class="navegacao-mes">

                <a href="?mes=<?= htmlspecialchars($mesAnterior) ?>"
                   aria-label="Mês anterior">
                    ‹
                </a>

                <a href="?mes=<?= htmlspecialchars($proximoMes) ?>"
                   aria-label="Próximo mês">
                    ›
                </a>

            </div>

            <h2>
                <?= $nomeMes ?> <?= $ano ?>
            </h2>

            <a class="botao-hoje"
               href="?mes=<?= date('Y-m') ?>&dia=<?= date('Y-m-d') ?>">
                Hoje
            </a>

        </div>

        <div class="calendario-grade">

            <?php foreach ($diasSemana as $diaSemana): ?>

                <div class="dia-semana">
                    <?= $diaSemana ?>
                </div>

            <?php endforeach; ?>

            <?php for ($i = 0; $i < $totalCelulas; $i++): ?>

                <?php
                $dataCelula = $primeiraCelula->modify("+$i days");

                $dataFormato = $dataCelula->format('Y-m-d');

                $diaNumero = $dataCelula->format('j');

                $outroMes = $dataCelula->format('m') !== $primeiroDia->format('m')
                    || $dataCelula->format('Y') !== $primeiroDia->format('Y');

                $hoje = $dataFormato === date('Y-m-d');

                $selecionado = $dataFormato === $diaSelecionado;

                $quantidade = count($tarefasPorDia[$dataFormato] ?? []);

                $classes = 'dia-calendario';

                if ($outroMes) {
                    $classes .= ' outro-mes';
                }

                if ($hoje) {
                    $classes .= ' hoje';
                }

                if ($selecionado) {
                    $classes .= ' selecionado';
                }
                ?>

                <a
                    class="<?= $classes ?>"
                    href="?mes=<?= htmlspecialchars($mesAtual) ?>&dia=<?= $dataFormato ?>"
                >

                    <span class="numero-dia">
                        <?= $diaNumero ?>
                    </span>

                    <?php if ($quantidade > 0): ?>

                        <div class="indicador-tarefas">

                            <span class="bolinha-tarefa"></span>

                        </div>

                        <span class="quantidade-tarefas">
                            <?= $quantidade ?>
                            <?= $quantidade === 1 ? 'tarefa' : 'tarefas' ?>
                        </span>

                    <?php endif; ?>

                </a>

            <?php endfor; ?>

        </div>

        <div class="legenda-calendario">
            <span></span>
            Dias com compromissos
        </div>

        <section class="compromissos-dia">

            <h2>
                📌 Compromissos de
                <?= $dataBonita->format('d/m/Y') ?>
            </h2>

            <?php if (count($tarefasSelecionadas) > 0): ?>

                <?php foreach ($tarefasSelecionadas as $tarefa): ?>

                    <div class="card-compromisso">

                        <div class="informacoes-compromisso">

                            <strong>
                                <?= htmlspecialchars($tarefa['descricao']) ?>
                            </strong>

                            <span class="horario-compromisso">
                                🕒
                                <?= !empty($tarefa['horario'])
                                    ? htmlspecialchars($tarefa['horario'])
                                    : 'Horário não informado' ?>
                            </span>

                        </div>

                        <a
                            class="link-compromisso"
                            href="detalhes.php?id=<?= (int) $tarefa['id'] ?>"
                        >
                            Ver detalhes →
                        </a>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="sem-compromissos">
                    Nenhum compromisso neste dia. 😊
                </p>

            <?php endif; ?>

        </section>

    </div>

    <a href="adicionar.php" class="btn-adicionar">
        + Adicionar compromisso
    </a>

    <br><br>

    <a href="index.php" class="btn-voltar">
        ← Voltar para tarefas
    </a>

</main>

</body>
</html>
