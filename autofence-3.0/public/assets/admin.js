const panel = document.querySelector('.af-admin');
if (panel) {
    const theme = panel.querySelector('[data-erp-theme]');
    const setTheme = (dark) => {
        panel.dataset.theme = dark ? 'dark' : 'light';
        theme.setAttribute('aria-pressed', String(dark));
        theme.textContent = dark ? 'Jasny motyw' : 'Ciemny motyw';
    };
    let dark = false;
    try { dark = localStorage.getItem('autofence-panel-theme') === 'dark'; } catch {}
    setTheme(dark);
    theme.addEventListener('click', () => {
        const next = panel.dataset.theme !== 'dark';
        setTheme(next);
        try { localStorage.setItem('autofence-panel-theme', next ? 'dark' : 'light'); } catch {}
    });

    const narrow = matchMedia('(max-width: 860px)');
    const toggle = panel.querySelector('[data-admin-nav]');
    const navigation = panel.querySelector('#af-admin-menu');
    const setMenu = (expanded) => {
        navigation.hidden = !expanded;
        toggle.setAttribute('aria-expanded', String(expanded));
        panel.classList.toggle('af-nav-collapsed', !expanded);
    };
    let remembered = true;
    try { remembered = localStorage.getItem('autofence-panel-menu') !== 'closed'; } catch {}
    setMenu(!narrow.matches && remembered);
    narrow.addEventListener('change', () => setMenu(!narrow.matches && remembered));
    toggle.addEventListener('click', () => {
        const next = navigation.hidden;
        setMenu(next);
        if (!narrow.matches) {
            remembered = next;
            try { localStorage.setItem('autofence-panel-menu', next ? 'open' : 'closed'); } catch {}
        }
    });
    panel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && narrow.matches && !navigation.hidden) {
            setMenu(false);
            toggle.focus();
        }
    });

    for (const selectAll of panel.querySelectorAll('[data-admin-select-all]')) {
        const items = [...selectAll.closest('form').querySelectorAll('input[name="publish[]"]')];
        selectAll.disabled = !items.length;
        const sync = () => {
            const count = items.filter(input => input.checked).length;
            selectAll.checked = count > 0 && count === Math.min(20,items.length);
            selectAll.indeterminate = count > 0 && count < items.length;
        };
        selectAll.addEventListener('change', () => {
            const checked = selectAll.checked;
            for (const [index,item] of items.entries()) item.checked = checked && index < 20;
            sync();
        });
        for (const item of items) item.addEventListener('change',sync);
        sync();
    }
}

const confirmedOperations = new Map([
    ['link-revoke','Unieważnić dostęp przez ten link do oferty?'],
    ['erp-customer-revoke','Unieważnić dostęp przez ten link do strefy klienta?'],
    ['erp-calendar-cancel','Anulować wybrany termin?'],
    ['erp-client-site-delete','Usunąć ten adres inwestycji?'],
    ['erp-finance-void','Zapisać korektę anulującą tę operację?'],
]);
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented || !(event.target instanceof HTMLFormElement)) return;
    const action = event.submitter?.name === 'action' ? event.submitter.value : event.target.querySelector('input[name=action]')?.value;
    const message = event.submitter?.dataset.adminConfirm || event.target.dataset.adminConfirm || confirmedOperations.get(action);
    if (message && !window.confirm(message)) event.preventDefault();
});
