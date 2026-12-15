(() => {
    const STORAGE_KEY = 'devtasks-pages-tasks-v1';
    const list = document.getElementById('task-list');
    const formWrap = document.getElementById('task-form-wrap');
    const form = document.getElementById('task-form');
    const error = document.getElementById('storage-error');
    const viewTabs = Array.from(document.querySelectorAll('[data-view]'));
    const search = document.getElementById('search');
    const monthPicker = document.getElementById('calendar-month');
    let activeView = 'tasks';
    let tasks = [];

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
        if (activeView === 'calendar') {
            const month = monthPicker.value;
            result = result.filter((task) => month && task.date && task.date.startsWith(month));
        }
        if (query) {
            result = result.filter((task) =>
                [task.description, task.place, task.person, task.details]
                    .some((value) => (value || '').toLocaleLowerCase('pt-BR').includes(query))
            );
        }
        return sortTasks(result);
    }

    function render() {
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

    function closeForm() {
        formWrap.hidden = true;
        resetForm();
    }

    function openForm(task = null) {
        resetForm();
        if (task) {
            document.getElementById('task-id').value = task.id;
            document.getElementById('task-description').value = task.description;
            document.getElementById('task-date').value = task.date || '';
            document.getElementById('task-time').value = task.time || '';
            document.getElementById('task-place').value = task.place || '';
            document.getElementById('task-person').value = task.person || '';
            document.getElementById('task-details').value = task.details || '';
            document.getElementById('form-title').textContent = 'Editar tarefa';
        }
        formWrap.hidden = false;
        document.getElementById('task-description').focus();
        formWrap.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function setView(view) {
        activeView = view;
        viewTabs.forEach((tab) => {
            const selected = tab.dataset.view === view;
            tab.classList.toggle('is-active', selected);
            if (selected) tab.setAttribute('aria-current', 'page');
            else tab.removeAttribute('aria-current');
        });
        document.getElementById('calendar-picker').hidden = view !== 'calendar';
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
            closeForm();
            render();
        }
    });

    document.getElementById('new-task').addEventListener('click', () => openForm());
    document.getElementById('close-form').addEventListener('click', closeForm);
    document.getElementById('cancel-form').addEventListener('click', closeForm);
    viewTabs.forEach((tab) => tab.addEventListener('click', () => setView(tab.dataset.view)));
    search.addEventListener('input', render);
    const now = new Date();
    monthPicker.value = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
    monthPicker.addEventListener('change', render);

    readTasks();
    render();
})();
