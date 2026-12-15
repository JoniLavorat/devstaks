
// =========================================
// MENU HAMBÚRGUER
// =========================================

const botaoMenu = document.getElementById('menu-toggle');
const menuOpcoes = document.getElementById('menu-opcoes');

if (botaoMenu && menuOpcoes) {
    botaoMenu.addEventListener('click', () => {
        const menuAberto = !menuOpcoes.classList.contains('menu-escondido');

        menuOpcoes.classList.toggle('menu-escondido');

        botaoMenu.setAttribute(
            'aria-expanded',
            String(!menuAberto)
        );
    });
}

// =========================================
// DRAWER DE CADASTRO
// =========================================

const botaoAbrirDrawer = document.getElementById('abrir-drawer');
const botaoFecharDrawer = document.getElementById('fechar-drawer');
const drawerOverlay = document.getElementById('drawer-overlay');
const drawerPainel = document.getElementById('drawer-cadastro');

function abrirDrawer() {
    if (!drawerOverlay || !drawerPainel) return;

    drawerOverlay.classList.add('aberto');
    drawerOverlay.setAttribute('aria-hidden', 'false');

    document.body.classList.add('drawer-aberto');

    if (botaoAbrirDrawer) {
        botaoAbrirDrawer.setAttribute('aria-expanded', 'true');
    }

    const primeiroCampo = drawerPainel.querySelector(
        'input:not([type="checkbox"]), select, textarea'
    );

    window.setTimeout(() => {
        if (primeiroCampo) {
            primeiroCampo.focus();
        } else {
            drawerPainel.focus();
        }
    }, 150);
}

function fecharDrawer() {
    if (!drawerOverlay) return;

    drawerOverlay.classList.remove('aberto');
    drawerOverlay.setAttribute('aria-hidden', 'true');

    document.body.classList.remove('drawer-aberto');

    if (botaoAbrirDrawer) {
        botaoAbrirDrawer.setAttribute('aria-expanded', 'false');
        botaoAbrirDrawer.focus();
    }
}

if (botaoAbrirDrawer) {
    botaoAbrirDrawer.addEventListener('click', abrirDrawer);
}

if (botaoFecharDrawer) {
    botaoFecharDrawer.addEventListener('click', fecharDrawer);
}

if (drawerOverlay) {
    drawerOverlay.addEventListener('click', (evento) => {
        if (evento.target === drawerOverlay) {
            fecharDrawer();
        }
    });
}

document.addEventListener('keydown', (evento) => {
    if (
        evento.key === 'Escape' &&
        drawerOverlay &&
        drawerOverlay.classList.contains('aberto')
    ) {
        fecharDrawer();
    }
});

// =========================================
// RELÓGIO
// =========================================

const relogio = document.getElementById('relogio');

function atualizarRelogio() {
    if (!relogio) return;

    const agora = new Date();

    relogio.textContent = agora.toLocaleTimeString('pt-BR', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
}

atualizarRelogio();
setInterval(atualizarRelogio, 1000);

// =========================================
// SOM DE SINO DOS LEMBRETES
// =========================================

const botaoSom = document.getElementById('ativar-som');

const CHAVE_SOM = 'agenda-rocket-reminders-sound';
const CHAVE_SOM_ANTIGA = 'devtasks-som-ativado';
const JANELA_ALERTA_MS = 5 * 60 * 1000;

let somAtivado = false;
try {
    const somSalvo = localStorage.getItem(CHAVE_SOM);
    somAtivado = somSalvo === null
        ? localStorage.getItem(CHAVE_SOM_ANTIGA) === 'true'
        : somSalvo === 'true';
} catch (erro) {
    console.warn('Não foi possível carregar a preferência de som.', erro);
}
let audioContextSom = null;
const alertasTratados = new Set();

function atualizarBotaoSom() {
    if (!botaoSom) return;

    const texto = somAtivado ? 'Desativar som dos lembretes' : 'Ativar som dos lembretes';
    botaoSom.setAttribute('aria-label', texto);
    botaoSom.setAttribute('aria-pressed', String(somAtivado));
    botaoSom.title = texto;
}

async function tocarSino() {
    const AudioContextClass =
        window.AudioContext || window.webkitAudioContext;

    if (!AudioContextClass) {
        console.warn('Este navegador não oferece suporte à reprodução de áudio.');
        return;
    }

    try {
        if (!audioContextSom || audioContextSom.state === 'closed') {
            audioContextSom = new AudioContextClass();
        }

        if (audioContextSom.state === 'suspended') {
            await audioContextSom.resume();
        }

        const inicio = audioContextSom.currentTime;
        [1046.5, 1318.5, 1568].forEach((frequencia, indice) => {
            const oscilador = audioContextSom.createOscillator();
            const volume = audioContextSom.createGain();
            const inicioNota = inicio + indice * 0.025;
            const fimNota = inicioNota + 0.75 - indice * 0.12;
            oscilador.type = 'sine';
            oscilador.frequency.setValueAtTime(frequencia, inicioNota);
            volume.gain.setValueAtTime(0.0001, inicioNota);
            volume.gain.exponentialRampToValueAtTime(0.12 - indice * 0.035, inicioNota + 0.015);
            volume.gain.exponentialRampToValueAtTime(0.0001, fimNota);
            oscilador.connect(volume);
            volume.connect(audioContextSom.destination);
            oscilador.start(inicioNota);
            oscilador.stop(fimNota + 0.02);
        });
    } catch (erro) {
        console.warn('Não foi possível reproduzir o som do lembrete:', erro);
    }
}

function desbloquearAudio() {
    if (!somAtivado || audioContextSom) return;
    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextClass) return;
    try {
        audioContextSom = new AudioContextClass();
        if (audioContextSom.state === 'suspended') {
            void audioContextSom.resume().catch((erro) => {
                console.warn('Não foi possível ativar o áudio dos lembretes.', erro);
            });
        }
    } catch (erro) {
        console.warn('Não foi possível ativar o áudio dos lembretes.', erro);
    }
}

function processarAlerta(tarefa, tipo, horario) {
    const timestamp = Number(horario) * 1000;
    const agora = Date.now();
    if (!Number.isFinite(timestamp) || timestamp <= 0 || agora < timestamp || agora - timestamp > JANELA_ALERTA_MS) return;

    const chave = `agenda-rocket-alerta-${tarefa.dataset.tarefaId}-${tipo}-${timestamp}`;
    if (alertasTratados.has(chave)) return;
    try {
        if (localStorage.getItem(chave) === '1') {
            alertasTratados.add(chave);
            return;
        }
    } catch (erro) {
        console.warn('Não foi possível consultar os lembretes já enviados.', erro);
    }

    alertasTratados.add(chave);
    try {
        localStorage.setItem(chave, '1');
    } catch (erro) {
        console.warn('Não foi possível salvar o estado do lembrete.', erro);
    }

    const descricao = tarefa.dataset.descricao || 'seu compromisso';
    if (somAtivado) void tocarSino();
    if ('Notification' in window && Notification.permission === 'granted') {
        try {
            new Notification('Agenda Rocket 🚀', {
                body: tipo === 'lembrete'
                    ? `Lembrete: ${descricao}`
                    : `Está na hora: ${descricao}`
            });
        } catch (erro) {
            console.warn('Não foi possível exibir a notificação do lembrete.', erro);
        }
    }
}

function verificarAlertas() {
    document.querySelectorAll('li[data-tarefa-id][data-horario-compromisso]').forEach((tarefa) => {
        processarAlerta(tarefa, 'lembrete', tarefa.dataset.horarioLembrete);
        processarAlerta(tarefa, 'horario', tarefa.dataset.horarioCompromisso);
    });
}

if (botaoSom) {
    atualizarBotaoSom();

    botaoSom.addEventListener('click', () => {
        somAtivado = !somAtivado;
        try {
            localStorage.setItem(CHAVE_SOM, String(somAtivado));
        } catch (erro) {
            console.warn('Não foi possível salvar a preferência de som.', erro);
        }
        atualizarBotaoSom();
        if (somAtivado) {
            void tocarSino();
        } else if (audioContextSom?.state === 'running') {
            void audioContextSom.suspend();
        }
    });
}

document.addEventListener('pointerdown', desbloquearAudio, { once: true });
document.addEventListener('keydown', desbloquearAudio, { once: true });
verificarAlertas();
setInterval(verificarAlertas, 1000);

// =========================================
// NOTIFICAÇÕES TOAST
// =========================================

(() => {
    const TEMPO = 4500;

    const TEXTOS_EXCLUIDO = {
        tarefa: 'Tarefa excluída com sucesso',
        local: 'Local excluído com sucesso',
        pessoa: 'Pessoa excluída com sucesso'
    };

    function obterArea() {
        let area = document.querySelector('.toast-area');

        if (!area) {
            area = document.createElement('div');
            area.className = 'toast-area';
            area.setAttribute('role', 'status');
            area.setAttribute('aria-live', 'polite');
            document.body.appendChild(area);
        }

        return area;
    }

    function mostrarToast(texto, tipo = 'sucesso') {
        const toast = document.createElement('div');
        toast.className = 'toast toast-' + tipo;
        toast.style.setProperty('--toast-tempo', TEMPO + 'ms');

        const icone = document.createElement('span');
        icone.className = 'toast-icone';
        icone.textContent = tipo === 'excluido' ? '🗑️' : '✓';

        const mensagem = document.createElement('span');
        mensagem.className = 'toast-texto';
        mensagem.textContent = texto;

        const fechar = document.createElement('button');
        fechar.type = 'button';
        fechar.className = 'toast-fechar';
        fechar.setAttribute('aria-label', 'Fechar aviso');
        fechar.textContent = '✕';

        const barra = document.createElement('span');
        barra.className = 'toast-barra';

        toast.append(icone, mensagem, fechar, barra);
        obterArea().appendChild(toast);

        const remover = () => {
            if (toast.classList.contains('saindo')) return;

            toast.classList.add('saindo');

            setTimeout(() => toast.remove(), 250);
        };

        const timer = setTimeout(remover, TEMPO);

        fechar.addEventListener('click', () => {
            clearTimeout(timer);
            remover();
        });
    }

    window.mostrarToast = mostrarToast;

    function avisoDeExclusao() {
        const url = new URL(window.location.href);
        const item = url.searchParams.get('excluido');

        if (item === null) return;

        const texto = Object.hasOwn(TEXTOS_EXCLUIDO, item)
            ? TEXTOS_EXCLUIDO[item]
            : 'Excluído com sucesso';

        mostrarToast(texto, 'excluido');

        url.searchParams.delete('excluido');

        window.history.replaceState(
            null,
            '',
            url.pathname + url.search + url.hash
        );
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', avisoDeExclusao);
    } else {
        avisoDeExclusao();
    }
})();
