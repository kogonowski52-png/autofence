const board = document.querySelector('[data-kanban]');

if (board) {
    let source = null;
    const laneOf = (event) => event.target.closest('[data-stage]');
    const clearTarget = () => board.querySelector('.erp-drop-target')?.classList.remove('erp-drop-target');

    board.addEventListener('dragstart', (event) => {
        source = event.target.closest('[data-deal]');
        if (!source) return;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', source.dataset.deal);
    });
    board.addEventListener('dragover', (event) => {
        const lane = laneOf(event);
        if (!source || !lane || lane.contains(source)) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
        clearTarget();
        lane.classList.add('erp-drop-target');
    });
    board.addEventListener('drop', (event) => {
        const lane = laneOf(event);
        if (!source || !lane || lane.contains(source)) return;
        event.preventDefault();
        const form = source.querySelector('[data-move]');
        form.elements.stage.value = lane.dataset.stage;
        form.requestSubmit();
    });
    board.addEventListener('dragend', () => {
        source = null;
        clearTarget();
    });
}

for (const repeater of document.querySelectorAll('[data-repeater]')) {
    const rows = repeater.querySelector('[data-rows]');
    const add = repeater.querySelector('[data-add-row]');
    const template = repeater.querySelector('[data-row-template]');

    const renumber = () => {
        const entries = Array.from(rows.children);
        entries.forEach((row, index) => {
            const number = row.querySelector('[data-row-number]');
            if (number) number.textContent = String(index + 1);
            for (const input of row.querySelectorAll('[name]')) {
                input.name = input.name.replace(/\[(?:ROW|\d+)\]/, `[${index}]`);
            }
            row.querySelector('[data-remove-row]').disabled = repeater.dataset.repeater === 'segments' && index !== entries.length - 1;
        });
        if (repeater.dataset.repeater === 'segments' && entries.length === 1) {
            entries[0].querySelector('[data-remove-row]').disabled = true;
        }
        add.disabled = entries.length >= 16;
    };
    add.addEventListener('click', () => {
        if (rows.children.length >= 16) return;
        rows.append(template.content.cloneNode(true));
        renumber();
        rows.lastElementChild.querySelector('[name]').focus();
    });
    rows.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-remove-row]');
        if (!remove || remove.disabled) return;
        remove.closest('[data-row]').remove();
        renumber();
        add.focus();
    });
    renumber();
}

const shell = document.querySelector('.af-backoffice');
const theme = shell?.querySelector('[data-erp-theme]');
if (theme) {
    const setTheme = (dark) => {
        shell.dataset.theme = dark ? 'dark' : 'light';
        theme.setAttribute('aria-pressed', String(dark));
        theme.textContent = dark ? 'Jasny motyw' : 'Ciemny motyw';
    };
    let dark = false;
    try { dark = localStorage.getItem('autofence-panel-theme') === 'dark'; } catch {}
    setTheme(dark);
    theme.addEventListener('click', () => {
        const next = shell.dataset.theme !== 'dark';
        setTheme(next);
        try { localStorage.setItem('autofence-panel-theme', next ? 'dark' : 'light'); } catch {}
    });
}

for (const table of document.querySelectorAll('.af-backoffice table[data-sortable]')) {
    const collator = new Intl.Collator('pl',{numeric:true});
    const body = table.tBodies[0];
    for (const [index, header] of Array.from(table.tHead.rows[0].cells).entries()) {
        const control = document.createElement('button');
        control.type = 'button';
        control.className = 'erp-sort';
        control.textContent = header.textContent;
        header.replaceChildren(control);
        control.addEventListener('click', () => {
            const direction = header.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending';
            for (const cell of table.tHead.rows[0].cells) cell.removeAttribute('aria-sort');
            header.setAttribute('aria-sort',direction);
            const rows = Array.from(body.rows).filter(row => row.cells.length > index);
            rows.sort((a,b) => (direction === 'ascending' ? 1 : -1) *
                collator.compare(a.cells[index].textContent.trim(),b.cells[index].textContent.trim()));
            body.append(...rows);
        });
    }
}
