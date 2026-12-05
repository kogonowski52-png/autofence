'use strict';

const pln = new Intl.NumberFormat('pl-PL', { style: 'currency', currency: 'PLN' });

async function requestEstimate(form, scene, signal) {
    const query = new URLSearchParams(new FormData(form));
    if (!scene) query.set('scene', '0');
    if(form.id==='quick-estimate' && query.get('type')==='joniec'){
        query.set('j_base_layers',form.elements.foundation.checked?'1':'0');
    }
    const response = await fetch('/api/konfigurator?' + query, {
        headers: { Accept: 'application/json' },
        signal
    });
    if (response.status === 422) {
        const payload = await response.json();
        throw new Error(payload.error);
    }
    if (!response.ok) throw new Error('Nie udało się przeliczyć kosztu. Spróbuj ponownie.');
    return response.json();
}

function replaceOptions(select, options, preferred) {
    const previous = select.value;
    select.replaceChildren(...Object.entries(options).map(([key, label]) => new Option(label, key)));
    select.value = Object.hasOwn(options, previous) ? previous : preferred;
}

const quick = document.querySelector('#quick-estimate');
if (quick) {
    const result = quick.querySelector('.estimate-result');
    const notice = document.querySelector('#estimate-error');
    let pending;

    async function updateQuick() {
        pending?.abort();
        if (!quick.checkValidity()) {
            result.hidden = true;
            return;
        }
        const controller = new AbortController();
        pending = controller;
        quick.setAttribute('aria-busy', 'true');
        notice.hidden = true;
        try {
            const payload = await requestEstimate(quick, false, controller.signal);
            if (pending !== controller) return;
            const {costs} = payload;
            const showCost = value => costs.pending && !value ? 'Do wyceny' : pln.format(value / 100);
            document.querySelector('#materials').value = showCost(costs.materials);
            document.querySelector('#labor-cost').value = showCost(costs.labor);
            document.querySelector('#total-label').textContent = costs.pending ? 'Wycenione pozycje' : (costs.vat_rate ? 'Razem brutto' : 'Razem netto');
            document.querySelector('#total').value = showCost(costs.total);
            document.querySelector('#quick-quote').href = '/wycena?' + new URLSearchParams({ config: '1', ...payload.fields });
            result.hidden = false;
        } catch (error) {
            if (pending !== controller || error.name === 'AbortError') return;
            result.hidden = true;
            notice.textContent = error.message;
            notice.hidden = false;
        } finally {
            if (pending === controller) quick.removeAttribute('aria-busy');
        }
    }

    quick.addEventListener('submit', event => {
        event.preventDefault();
        updateQuick();
    });
    quick.addEventListener('change', event => {
        if(event.target===quick.elements.type)quick.elements.foundation.checked=event.target.value==='joniec';
        if (!result.hidden) updateQuick();
    });
    quick.addEventListener('input', () => {
        if (!quick.checkValidity()) {
            pending?.abort();
            result.hidden = true;
        }
    });
}

const configurator = document.querySelector('#fence-configurator');
if (configurator) {
    const fields = configurator.elements;
    const models = JSON.parse(configurator.dataset.modelOptions);
    const output = configurator.querySelector('.config-output');
    const status = document.querySelector('#configuration-status');
    const transfer = document.querySelector('#configuration-transfer');
    const retry = document.querySelector('#configuration-retry');
    const preview = document.querySelector('#fence-preview');
    const summary = document.querySelector('#fence-summary');
    let timer;
    let pending;

    function syncMotor() {
        const noGates = fields.sliding.value === '0' && fields.swing.value === '0';
        if (noGates) fields.motor.value = 'none';
        fields.motor.disabled = noGates;
    }

    function syncPath() {
        const rectangle = fields.path_mode.value === 'rectangle';
        for (const key of ['length','basis','corners','segments']) fields.namedItem(key).disabled = rectangle;
        for (const key of ['plot_width','plot_depth']) fields.namedItem(key).disabled = !rectangle;
    }

    function renderDefinitionList(container, entries) {
        container.replaceChildren(...Object.entries(entries).map(([label, value]) => {
            const row = document.createElement('div');
            const term = document.createElement('dt');
            const detail = document.createElement('dd');
            term.textContent = label;
            detail.textContent = value;
            row.append(term, detail);
            return row;
        }));
    }

    function updateDrawing(drawing) {
        const byId = id => document.getElementById('fence-drawing-' + id);
        renderDefinitionList(byId('metrics'), drawing.metrics);
        for (const key of ['layout', 'cuts', 'posts']) byId(key).textContent = drawing[key];
        const sides = byId('sides');
        sides.replaceChildren(...drawing.sides.map(text => {
            const item = document.createElement('li');
            item.textContent = text;
            return item;
        }));
        sides.hidden = !drawing.sides.length;
    }

    async function updateConfigurator(controller) {
        try {
            const payload = await requestEstimate(configurator, true, controller.signal);
            if (pending !== controller) return;
            const scene = new DOMParser().parseFromString(payload.scene, 'image/svg+xml').documentElement;
            if (scene.localName !== 'svg') throw new Error('Nie udało się odczytać podglądu. Przelicz ponownie.');
            preview.replaceChildren(document.importNode(scene, true));
            if (payload.drawing) updateDrawing(payload.drawing);
            output.querySelectorAll('[data-cost]').forEach(item => {
                const cost = payload.costs[item.dataset.cost];
                item.textContent = payload.costs.pending && !cost ? 'Do wyceny' : pln.format(cost / 100);
                if (['foundation', 'access', 'motor'].includes(item.dataset.cost)) item.parentElement.hidden = cost === 0;
            });
            renderDefinitionList(summary, payload.summary);
            configurator.dispatchEvent(new CustomEvent('autofence:estimate', { detail: payload }));
            transfer.disabled = false;
        } catch (error) {
            if (pending !== controller || error.name === 'AbortError') return;
            status.textContent = error.message;
            status.hidden = false;
            retry.hidden = false;
        } finally {
            if (pending === controller) output.removeAttribute('aria-busy');
        }
    }

    function schedule(event) {
        if (event.target === fields.type) {
            const masonry=fields.type.value==='joniec';
            replaceOptions(fields.model, models[fields.type.value], 'standard');
            fields.basis.options[0].textContent=masonry?'Długość bez otworów, ze słupkami':'Długość samych przęseł';
            if(masonry){
                fields.basis.value='total';
                fields.profile.value='80';
                fields.spacing.value='20';
            }
        }
        syncMotor();
        syncPath();
        pending?.abort();
        clearTimeout(timer);
        transfer.disabled = true;
        retry.hidden = true;
        status.hidden = true;
        if (!configurator.checkValidity()) {
            output.removeAttribute('aria-busy');
            status.textContent = 'Sprawdź zakresy pól liczbowych i wybrane opcje.';
            status.hidden = false;
            return;
        }
        output.setAttribute('aria-busy', 'true');
        const controller = new AbortController();
        pending = controller;
        timer = setTimeout(() => updateConfigurator(controller), 120);
    }

    syncMotor();
    syncPath();
    configurator.addEventListener('input', schedule);
    configurator.addEventListener('change', schedule);
}

const gateWidth = document.querySelector('[data-gate-widths]');
if (gateWidth) {
    const gateType = gateWidth.form.elements.gate;
    const widths = JSON.parse(gateWidth.dataset.gateWidths);
    const syncWidth = () => replaceOptions(gateWidth, widths[gateType.value], '400');
    gateType.addEventListener('change', syncWidth);
    syncWidth();
}

const calculatorFoundation=document.querySelector('[data-foundation-joniec]');
if(calculatorFoundation){
    const type=calculatorFoundation.form.elements.type;
    const options={
        standard:JSON.parse(calculatorFoundation.dataset.foundationStandard),
        joniec:JSON.parse(calculatorFoundation.dataset.foundationJoniec),
    };
    type.addEventListener('change',()=>{
        replaceOptions(calculatorFoundation,options[type.value==='joniec'?'joniec':'standard'],'none');
    });
}
