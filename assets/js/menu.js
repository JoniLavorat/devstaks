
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

// Abrir pelo botão Adicionar tarefa
if (botaoAbrirDrawer) {
    botaoAbrirDrawer.addEventListener('click', abrirDrawer);
}

// Fechar pelo X
if (botaoFecharDrawer) {
    botaoFecharDrawer.addEventListener('click', fecharDrawer);
}

// Fechar clicando fora do painel
if (drawerOverlay) {
    drawerOverlay.addEventListener('click', (evento) => {
        if (evento.target === drawerOverlay) {
            fecharDrawer();
        }
    });
}

// Fechar usando ESC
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
/* DevTasks: avisos (toast)
   Uso manual: mostrarToast('Texto', 'sucesso' | 'excluido')
   Automático: mostra o aviso de exclusão quando a URL tem ?excluido=tarefa|local|pessoa */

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

        // Limpa a URL para o aviso não voltar no recarregamento automático do index.
        url.searchParams.delete('excluido');
        window.history.replaceState(null, '', url.pathname + url.search + url.hash);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', avisoDeExclusao);
    } else {
        avisoDeExclusao();
    }
})();