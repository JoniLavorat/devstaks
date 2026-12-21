(() => {
    const STORAGE_KEY = 'devtasks-pages-tasks-v1';
    const list = document.getElementById('task-list');
    const drawerOverlay = document.getElementById('drawer-overlay');
    const form = document.getElementById('task-form');
    const error = document.getElementById('storage-error');
    const viewTabs = Array.from(document.querySelectorAll('[data-view]'));
    const search = document.getElementById('search');
    const calendarGrid = document.getElementById('calendar-grid');
    const calendarMonthLabel = document.getElementById('calendar-month-label');
    const calendarPanel = document.getElementById('calendar-panel');
    const calendarToggle = document.getElementById('toggle-calendar');
    const liveClock = document.getElementById('live-clock');
    const todayLabel = document.getElementById('today-label');
    const soundToggle = document.getElementById('sound-toggle');
    const SOUND_KEY = 'agenda-rocket-reminders-sound';
    const ALERT_GRACE_MS = 5 * 60 * 1000;
    let activeView = 'tasks';
    let tasks = [];
    let visibleMonth = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
    let selectedDate = '';
    let returnFocus = null;
    let soundEnabled = false;
    try {
        soundEnabled = localStorage.getItem(SOUND_KEY) === 'true';
    } catch (storageError) {
        console.warn('Não foi possível carregar a preferência de som.', storageError);
    }
    let audioContext = null;
    const handledAlerts = new Set();

    function updateClock() {
        const now = new Date();
        liveClock.dateTime = now.toISOString();
        liveClock.textContent = new Intl.DateTimeFormat('pt-BR', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        }).format(now);
        todayLabel.textContent = new Intl.DateTimeFormat('pt-BR', {
            weekday: 'long',
            day: 'numeric',
            month: 'long'
        }).format(now);
    }

    function updateSoundToggle() {
        soundToggle.setAttribute('aria-pressed', String(soundEnabled));
        const label = soundEnabled ? 'Desativar som dos lembretes' : 'Ativar som dos lembretes';
        soundToggle.setAttribute('aria-label', label);
        soundToggle.title = label;
    }

    async function playBell() {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) {
            console.warn('Este navegador não oferece suporte à reprodução de áudio.');
            return;
        }

        try {
            if (!audioContext || audioContext.state === 'closed') {
                audioContext = new AudioContextClass();
            }
            if (audioContext.state === 'suspended') await audioContext.resume();

            const start = audioContext.currentTime;
            [1046.5, 1318.5, 1568].forEach((frequency, index) => {
                const oscillator = audioContext.createOscillator();
                const gain = audioContext.createGain();
                const noteStart = start + index * 0.025;
                const noteEnd = noteStart + 0.75 - index * 0.12;
                oscillator.type = 'sine';
                oscillator.frequency.setValueAtTime(frequency, noteStart);
                gain.gain.setValueAtTime(0.0001, noteStart);
                gain.gain.exponentialRampToValueAtTime(0.12 - index * 0.035, noteStart + 0.015);
                gain.gain.exponentialRampToValueAtTime(0.0001, noteEnd);
                oscillator.connect(gain);
                gain.connect(audioContext.destination);
                oscillator.start(noteStart);
                oscillator.stop(noteEnd + 0.02);
            });
        } catch (audioError) {
            console.warn('Não foi possível reproduzir o som do lembrete.', audioError);
        }
    }

    function unlockBellAudio() {
        if (!soundEnabled || audioContext) return;
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) return;
        try {
            audioContext = new AudioContextClass();
            if (audioContext.state === 'suspended') {
                void audioContext.resume().catch((audioError) => {
                    console.warn('Não foi possível ativar o áudio dos lembretes.', audioError);
                });
            }
        } catch (audioError) {
            console.warn('Não foi possível ativar o áudio dos lembretes.', audioError);
        }
    }

    function notifyTask(task, eventName) {
        if (!('Notification' in window) || Notification.permission !== 'granted') return;
        try {
            new Notification('Agenda Rocket 🚀', {
                body: eventName === 'reminder'
                    ? `Lembrete: ${task.description}`
                    : `Está na hora: ${task.description}`
            });
        } catch (notificationError) {
            console.warn('Não foi possível exibir a notificação do lembrete.', notificationError);
        }
    }

    function checkTaskAlerts() {
        const now = Date.now();
        tasks.forEach((task) => {
            if (task.done || !task.date || !task.time) return;
            const dueAt = new Date(`${task.date}T${task.time}:00`).getTime();
            if (Number.isNaN(dueAt)) return;

            const events = [];
            const reminderMinutes = Number(task.reminder ?? 30);
            if (reminderMinutes > 0) {
                events.push(['reminder', dueAt - reminderMinutes * 60 * 1000]);
            }
            events.push(['due', dueAt]);

            events.forEach(([eventName, eventAt]) => {
                const alertKey = `${task.id}:${task.date}:${task.time}:${eventName}`;
                if (handledAlerts.has(alertKey) || now < eventAt || now - eventAt > ALERT_GRACE_MS) return;
                try {
                    if (localStorage.getItem(`agenda-rocket-alert:${alertKey}`) === '1') {
                        handledAlerts.add(alertKey);
                        return;
                    }
                } catch (storageError) {
                    console.warn('Não foi possível consultar os alertas já enviados.', storageError);
                }
                handledAlerts.add(alertKey);
                try {
                    localStorage.setItem(`agenda-rocket-alert:${alertKey}`, '1');
                } catch (storageError) {
                    console.warn('Não foi possível salvar o estado do alerta.', storageError);
                }
                if (soundEnabled) void playBell();
                notifyTask(task, eventName);
            });
        });
    }

    function localDateKey(date) {
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    }

    function readTasks() {
        try {
            const saved = localStorage.getItem(STORAGE_KEY);
            tasks = saved ? JSON.parse(saved) : [];
            if (!Array.isArray(tasks)) throw new Error('Invalid saved task list');
            error.hidden = true;
        } catch (storageError) {
            console.error('Não foi possível ler as tarefas salvas.', storageError);
            error.hidden = false;
            tasks = [];
        }
    }

    function saveTasks() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(tasks));
            error.hidden = true;
            return true;
        } catch (storageError) {
            console.error('Não foi possível salvar as tarefas.', storageError);
            error.hidden = false;
            return false;
        }
    }

    function textElement(tag, className, text) {
        const element = document.createElement(tag);
        if (className) element.className = className;
        element.textContent = text;
        return element;
    }

    function formatDate(date) {
        if (!date) return 'Sem data';
        const parsed = new Date(`${date}T00:00:00`);
        return Number.isNaN(parsed.getTime())
            ? 'Data inválida'
            : new Intl.DateTimeFormat('pt-BR', { dateStyle: 'medium' }).format(parsed);
    }

    function sortTasks(items) {
        return [...items].sort((a, b) => {
            const first = `${a.date || '9999-12-31'} ${a.time || '23:59'}`;
            const second = `${b.date || '9999-12-31'} ${b.time || '23:59'}`;
            return first.localeCompare(second);
        });
    }

    function visibleTasks() {
        const query = search.value.trim().toLocaleLowerCase('pt-BR');
        let result = tasks;
        if (activeView === 'favorites') result = result.filter((task) => task.favorite);
        if (activeView === 'agenda') result = result.filter((task) => task.date);
        if (selectedDate) result = result.filter((task) => task.date === selectedDate);
        if (query) {
            result = result.filter((task) =>
                [task.description, task.place, task.person, task.details]
                    .some((value) => (value || '').toLocaleLowerCase('pt-BR').includes(query))
            );
        }
        return sortTasks(result);
    }

    function renderCalendar() {
        calendarGrid.replaceChildren();
        calendarMonthLabel.textContent = new Intl.DateTimeFormat('pt-BR', {
            month: 'long',
            year: 'numeric'
        }).format(visibleMonth);

        const year = visibleMonth.getFullYear();
        const month = visibleMonth.getMonth();
        const firstWeekday = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const today = localDateKey(new Date());
        const tasksByDate = new Set(tasks.filter((task) => task.date).map((task) => task.date));

        for (let cell = 0; cell < firstWeekday + daysInMonth; cell += 1) {
            if (cell < firstWeekday) {
                const spacer = document.createElement('span');
                spacer.className = 'calendar-spacer';
                spacer.setAttribute('aria-hidden', 'true');
                calendarGrid.append(spacer);
                continue;
            }

            const day = cell - firstWeekday + 1;
            const date = new Date(year, month, day);
            const dateKey = localDateKey(date);
            const hasTasks = tasksByDate.has(dateKey);
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'calendar-day';
            if (dateKey === today) button.classList.add('is-today');
            if (dateKey === selectedDate) button.classList.add('is-selected');
            if (hasTasks) button.classList.add('has-tasks');
            button.textContent = String(day);
            button.setAttribute('aria-pressed', String(dateKey === selectedDate));
            button.setAttribute('aria-label', `${formatDate(dateKey)}${hasTasks ? ', há tarefas' : ''}`);
            button.addEventListener('click', () => {
                selectedDate = selectedDate === dateKey ? '' : dateKey;
                if (selectedDate) {
                    activeView = 'tasks';
                    viewTabs.forEach((tab) => {
                        const selected = tab.dataset.view === 'tasks';
                        tab.classList.toggle('is-active', selected);
                        if (selected) tab.setAttribute('aria-current', 'page');
                        else tab.removeAttribute('aria-current');
                    });
                }
                render();
            });
            calendarGrid.append(button);
        }
    }

    function render() {
        renderCalendar();
        list.replaceChildren();
        const items = visibleTasks();
        if (!items.length) {
            const empty = document.createElement('div');
            empty.className = 'empty-state';
            const icon = textElement('span', '', activeView === 'favorites' ? '♡' : '✦');
            icon.setAttribute('aria-hidden', 'true');
            empty.append(icon);
            empty.append(textElement('strong', '', search.value.trim() ? 'Nada encontrado' : 'Tudo pronto para começar?'));
            empty.append(textElement('p', '', search.value.trim()
                ? 'Tente outra palavra ou confira os filtros.'
                : 'Adicione uma tarefa e ela aparecerá por aqui.'));
            list.append(empty);
            return;
        }

        items.forEach((task) => {
            const card = document.createElement('article');
            card.className = `task-card${task.done ? ' is-done' : ''}`;

            const check = document.createElement('input');
            check.type = 'checkbox';
            check.className = 'task-check';
            check.checked = Boolean(task.done);
            check.setAttribute('aria-label', `Marcar ${task.description} como concluída`);
            check.addEventListener('change', () => updateTask(task.id, { done: check.checked }));

            const main = document.createElement('div');
            main.className = 'task-main';
            main.append(textElement('strong', 'task-title', task.description));
            const meta = document.createElement('div');
            meta.className = 'task-meta';
            meta.append(textElement('span', '', `📅 ${formatDate(task.date)}${task.time ? ` · ${task.time}` : ''}`));
            if (task.place) meta.append(textElement('span', '', `📍 ${task.place}`));
            if (task.person) meta.append(textElement('span', '', `👤 ${task.person}`));
            main.append(meta);
            if (task.details) main.append(textElement('p', 'task-details', task.details));

            const actions = document.createElement('div');
            actions.className = 'task-actions';
            const favorite = document.createElement('button');
            favorite.type = 'button';
            favorite.className = `icon-button${task.favorite ? ' is-favorite' : ''}`;
            favorite.textContent = task.favorite ? '♥' : '♡';
            favorite.setAttribute('aria-label', task.favorite ? 'Remover dos favoritos' : 'Adicionar aos favoritos');
            favorite.addEventListener('click', () => updateTask(task.id, { favorite: !task.favorite }));

            const edit = document.createElement('button');
            edit.type = 'button';
            edit.className = 'icon-button';
            edit.textContent = '✎';
            edit.setAttribute('aria-label', `Editar ${task.description}`);
            edit.addEventListener('click', () => openForm(task));

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'icon-button';
            remove.textContent = '×';
            remove.setAttribute('aria-label', `Excluir ${task.description}`);
            remove.addEventListener('click', () => deleteTask(task.id));

            actions.append(favorite, edit, remove);
            card.append(check, main, actions);
            list.append(card);
        });
    }

    function updateTask(id, changes) {
        tasks = tasks.map((task) => task.id === id ? { ...task, ...changes } : task);
        if (saveTasks()) render();
    }

    function deleteTask(id) {
        tasks = tasks.filter((task) => task.id !== id);
        if (saveTasks()) render();
    }

    function resetForm() {
        form.reset();
        document.getElementById('task-id').value = '';
        document.getElementById('form-title').textContent = 'Adicionar tarefa';
    }

    function closeForm(restoreFocus = true) {
        drawerOverlay.classList.remove('is-open');
        drawerOverlay.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('drawer-open');
        window.setTimeout(() => {
            if (!drawerOverlay.classList.contains('is-open')) {
                drawerOverlay.hidden = true;
            }
        }, 300);
        resetForm();
        if (restoreFocus && returnFocus?.isConnected) returnFocus.focus();
    }

    function openForm(task = null) {
        returnFocus = document.activeElement;
        resetForm();
        if (task) {
            document.getElementById('task-id').value = task.id;
            document.getElementById('task-description').value = task.description;
            document.getElementById('task-date').value = task.date || '';
            document.getElementById('task-time').value = task.time || '';
            document.getElementById('task-reminder').value = String(task.reminder ?? 30);
            document.getElementById('task-place').value = task.place || '';
            document.getElementById('task-person').value = task.person || '';
            document.getElementById('task-details').value = task.details || '';
            document.getElementById('form-title').textContent = 'Editar tarefa';
        }
        drawerOverlay.hidden = false;
        drawerOverlay.setAttribute('aria-hidden', 'false');
        document.body.classList.add('drawer-open');
        void drawerOverlay.offsetWidth;
        drawerOverlay.classList.add('is-open');
        document.getElementById('task-description').focus({ preventScroll: true });
    }

    function setView(view) {
        activeView = view;
        selectedDate = '';
        calendarPanel.hidden = true;
        calendarToggle.setAttribute('aria-expanded', 'false');
        viewTabs.forEach((tab) => {
            const selected = tab.dataset.view === view;
            tab.classList.toggle('is-active', selected);
            if (selected) tab.setAttribute('aria-current', 'page');
            else tab.removeAttribute('aria-current');
        });
        render();
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const id = document.getElementById('task-id').value;
        const existing = tasks.find((task) => task.id === id);
        const task = {
            id: id || (crypto.randomUUID ? crypto.randomUUID() : `${Date.now()}-${Math.random()}`),
            description: document.getElementById('task-description').value.trim(),
            date: document.getElementById('task-date').value,
            time: document.getElementById('task-time').value,
            reminder: Number(document.getElementById('task-reminder').value),
            place: document.getElementById('task-place').value.trim(),
            person: document.getElementById('task-person').value.trim(),
            details: document.getElementById('task-details').value.trim(),
            favorite: existing ? Boolean(existing.favorite) : false,
            done: existing ? Boolean(existing.done) : false
        };
        if (!task.description) return;
        tasks = existing
            ? tasks.map((item) => item.id === id ? task : item)
            : [...tasks, task];
        if (saveTasks()) {
            closeForm(false);
            render();
        }
    });

    document.getElementById('new-task').addEventListener('click', () => openForm());
    document.getElementById('close-form').addEventListener('click', closeForm);
    document.getElementById('cancel-form').addEventListener('click', closeForm);
    drawerOverlay.addEventListener('click', (event) => {
        if (event.target === drawerOverlay) closeForm();
    });
    document.addEventListener('keydown', (event) => {
        if (drawerOverlay.hidden) return;
        if (event.key === 'Escape') {
            closeForm();
            return;
        }
        if (event.key === 'Tab') {
            const focusable = Array.from(drawerOverlay.querySelectorAll(
                'button:not([disabled]), input:not([disabled]), textarea:not([disabled])'
            ));
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
    viewTabs.forEach((tab) => tab.addEventListener('click', () => setView(tab.dataset.view)));
    calendarToggle.addEventListener('click', () => {
        const opening = calendarPanel.hidden;
        calendarPanel.hidden = !opening;
        calendarToggle.setAttribute('aria-expanded', String(opening));
        if (opening) calendarPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
    search.addEventListener('input', render);
    document.getElementById('previous-month').addEventListener('click', () => {
        visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() - 1, 1);
        selectedDate = '';
        render();
    });
    document.getElementById('next-month').addEventListener('click', () => {
        visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 1);
        selectedDate = '';
        render();
    });
    document.getElementById('current-month').addEventListener('click', () => {
        const now = new Date();
        visibleMonth = new Date(now.getFullYear(), now.getMonth(), 1);
        selectedDate = '';
        render();
    });
    document.getElementById('clear-date').addEventListener('click', () => {
        selectedDate = '';
        if (activeView === 'tasks') render();
        else setView('tasks');
    });
    soundToggle.addEventListener('click', () => {
        soundEnabled = !soundEnabled;
        try {
            localStorage.setItem(SOUND_KEY, String(soundEnabled));
        } catch (storageError) {
            console.warn('Não foi possível salvar a preferência de som.', storageError);
        }
        updateSoundToggle();
        if (soundEnabled) {
            void playBell();
        } else if (audioContext?.state === 'running') {
            void audioContext.suspend();
        }
    });
    document.addEventListener('pointerdown', unlockBellAudio, { once: true });
    document.addEventListener('keydown', unlockBellAudio, { once: true });

    // Rocky: chat demonstrativo para GitHub Pages (sem backend de IA)
    const rockyLauncher = document.getElementById('rocky-launcher');
    const rockyChat = document.getElementById('rocky-chat');
    const rockyClose = document.getElementById('rocky-chat-close');
    const rockyChatForm = document.getElementById('rocky-chat-form');
    const rockyChatInput = document.getElementById('rocky-chat-input');
    const rockyMessages = document.getElementById('rocky-chat-messages');

    function addRockyMessage(message, sender) {
        const bubble = document.createElement('div');
        bubble.className = 'rocky-bubble ' + (sender === 'user' ? 'rocky-user' : 'rocky-bot');
        if (sender !== 'user') {
            const name = document.createElement('strong');
            name.textContent = 'Rocky';
            bubble.appendChild(name);
        }
        const content = document.createElement('span');
        content.textContent = message;
        bubble.appendChild(content);
        rockyMessages.appendChild(bubble);
        rockyMessages.scrollTop = rockyMessages.scrollHeight;
    }

    function rockyDemoReply(message) {
        const normalized = message.toLocaleLowerCase('pt-BR');
        if (/olá|ola|oi|bom dia|boa tarde|boa noite/.test(normalized)) {
            return 'Olá! Que bom ter você por aqui. 🚀 Posso ajudar a visualizar como a Agenda Rocket organiza seus compromissos.';
        }
        if (/amanhã|amanha|hoje|agenda|tarefas|compromissos/.test(normalized)) {
            const today = new Date();
            const tomorrow = new Date(today);
            tomorrow.setDate(today.getDate() + 1);
            const wantsTomorrow = /amanhã|amanha/.test(normalized);
            const target = wantsTomorrow ? tomorrow : today;
            const dateKey = [target.getFullYear(), String(target.getMonth() + 1).padStart(2, '0'), String(target.getDate()).padStart(2, '0')].join('-');
            const matches = tasks.filter((task) => task.date === dateKey && !task.done);
            const label = wantsTomorrow ? 'amanhã' : 'hoje';
            if (!matches.length) return 'Pela demonstração desta agenda, não há tarefas pendentes para ' + label + '. Você pode cadastrar uma nova tarefa pelo botão “Nova tarefa”.';
            return 'Encontrei ' + matches.length + ' compromisso(s) para ' + label + ': ' + matches.map((task) => task.description + (task.time ? ' às ' + task.time : '')).join('; ') + '.';
        }
        if (/adicionar|criar|cadastrar/.test(normalized)) {
            return 'Para cadastrar um compromisso nesta demonstração, use o botão “Nova tarefa”. Na versão completa, a ideia é permitir esse fluxo também por conversa.';
        }
        if (/alterar|mudar|remarcar|editar/.test(normalized)) {
            return 'Na versão completa, vou ajudar a remarcar compromissos por linguagem natural e pedir sua confirmação antes de salvar. Nesta prévia, use “Editar” no cartão da tarefa.';
        }
        return 'Entendi! Esta é uma prévia do Rocky no GitHub Pages. Na versão completa, estarei conectado à inteligência artificial para consultar e organizar sua agenda por conversa. Experimente perguntar: “O que tenho na minha agenda hoje?”';
    }

    function setRockyOpen(open) {
        rockyChat.hidden = !open;
        rockyLauncher.setAttribute('aria-expanded', String(open));
        if (open) rockyChatInput.focus();
        else rockyLauncher.focus();
    }

    rockyLauncher.addEventListener('click', () => setRockyOpen(rockyChat.hidden));
    rockyClose.addEventListener('click', () => setRockyOpen(false));
    rockyChatForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const message = rockyChatInput.value.trim();
        if (!message) return;
        addRockyMessage(message, 'user');
        rockyChatInput.value = '';
        addRockyMessage(rockyDemoReply(message), 'bot');
    });

    readTasks();
    updateClock();
    updateSoundToggle();
    checkTaskAlerts();
    window.setInterval(updateClock, 1000);
    window.setInterval(checkTaskAlerts, 1000);
    render();
})();
