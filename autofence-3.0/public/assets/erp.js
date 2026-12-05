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
