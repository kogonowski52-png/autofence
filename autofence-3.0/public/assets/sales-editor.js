const linkField = document.querySelector('[data-private-path]');
if (linkField?.value.startsWith('/')) linkField.value = new URL(linkField.value, location.origin).href;

const form = document.querySelector('[data-sales-editor]');

const zl = new Intl.NumberFormat('pl-PL', {style:'currency', currency:'PLN'});
const decimal = new Intl.NumberFormat('pl-PL', {maximumFractionDigits:3});
const cash = cents => zl.format(cents / 100);
const count = n => decimal.format(n);
const percentage = n => n == null ? '—' : count(n) + '%';
const node = (tag, text, cls) => {
    const element = document.createElement(tag);
    if (text !== undefined) element.textContent = text;
    if (cls) element.className = cls;
    return element;
};
const button = (text, run, cls='af-quiet') => {
    const element = node('button', text, cls);
    element.type = 'button';
    element.addEventListener('click', run);
    return element;
};
const tidy = (element, ...children) => {
    element.replaceChildren(...children);
    return element;
};

function initEditor(root) {
    const options = JSON.parse(root.querySelector('[data-editor-bootstrap]').content.textContent);
    const draft = options.draft;
    const status = root.querySelector('[data-editor-status]');
    const output = root.querySelector('[data-editor-results]');
    const quote = options.kind === 'offer';
    const production = options.kind === 'production';
    const template = options.kind === 'template';
    let selected = Number(draft.primary || 0);
    let visualFiles = options.visuals || [];
    let busy = false;

    const field = name => root.elements.namedItem(name);
    const value = name => field(name)?.value || '';
    const checked = name => !!field(name)?.checked;
    const find = name => root.querySelector('[' + name + ']');
    const wire = (selector, cb) => find(selector)?.addEventListener('click', cb);
    const notice = (text, warn=false) => {
        status.textContent = text;
        status.classList.toggle('af-editor-error', warn);
    };
    const newLine = (name = '') => ({name, quantity:'1', unit:'szt.', vat:options.vat || '23', rms:[]});
    const newComponent = () => ({name:'', type:'M', norm:'1', unit:'szt.', rate:''});
    const newProfile = () => ({name:'', material:'', section:'rhs', length:'', count:'1', a:'40', b:'40', wall:'2', stock:value('stock'), kg_rate:value('steel_rate')});
    const groups = quote ? draft.variants : [{name:'', lines:draft.lines || []}];

    function readForm(prefix) {
        const input = {};
        for (const element of root.elements) {
            if (!element.name || !element.name.startsWith(prefix + '.')) continue;
            const key = element.name.slice(prefix.length + 1);
            const [group, field] = key.split('.');
            if (field) (input[group] ||= {})[field] = element.value;
            else input[group] = element.value;
        }
        return input;
    }

    function fields(names) {
        return Object.fromEntries(names.map(name => [name, value(name)]));
    }

    function payload(publish = false) {
        if (quote) return {
            id:draft.id, base:draft.base, copy_id:draft.copy_id, quote_id:draft.quote_id, client_id:value('client_id'),
            primary:Number(draft.primary || 0), publish, variants:groups, files:visualFiles.map(item => +item.id),
            customer:readForm('customer'), policy:readForm('policy'), payments:readForm('payments'), schedule:readForm('schedule'),
            warranty_approved:checked('warranty_approved'), ...fields(['title','description','notes','internal_notes','warranty']),
        };
        if (production) return {
            id:draft.id, ...fields(['title','product','width','height','batches','pitch','stock','steel_rate','kerf','counterweight']),
            profiles:draft.profiles, operations:readForm('operations'), approved:checked('approved'),
        };
        return {id:draft.id, ...fields(['title','sector']), lines:groups[0].lines, policy:readForm('policy')};
    }

    async function api(action, data = {}, extra = {}) {
        const body = new FormData();
        body.set('csrf', options.csrf);
        body.set('action', action);
        body.set('kind', options.kind);
        body.set('data', JSON.stringify(data));
        Object.entries(extra).forEach(([name, entry]) => {
            if (Array.isArray(entry)) entry.forEach(item => body.append(name, item));
            else body.set(name, entry);
        });
        const response = await fetch(options.api, {method:'POST', body, credentials:'same-origin'});
        const text = response.headers.get('Content-Type') || '';
        if (!text.includes('application/json')) throw new Error('Sesja panelu wygasła lub serwer odrzucił żądanie. Odśwież stronę po zapisaniu danych.');
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || 'Operacja się nie powiodła.');
        return result;
    }

    async function perform(task, success = '') {
        if (busy) return;
        busy = true;
        root.setAttribute('aria-busy','true');
        notice('Przetwarzanie…');
        try {
            await task();
            notice(success);
        } catch (error) {
            notice(error.message, true);
            status.focus();
        } finally {
            busy = false;
            root.removeAttribute('aria-busy');
        }
    }

    function input(label, data, key, props = {}) {
        const line = node('label',label,props.cls);
        let control;
        if (props.options) {
            control = node('select');
            Object.entries(props.options).forEach(([id,label]) => control.append(new Option(label,id)));
        } else if (props.type === 'textarea') {
            control = node('textarea');
            control.rows = 2;
        } else {
            control = node('input');
            control.type = props.type || 'text';
            if (props.numeric) control.inputMode = 'decimal';
            if (props.list) control.setAttribute('list', props.list);
        }
        control.dataset.field = key;
        if (props.max) control.maxLength = props.max;
        if (props.type === 'checkbox') {
            control.checked = data[key] === true;
            line.classList.add('af-check');
            line.prepend(control);
            control.addEventListener('change', () => { data[key] = control.checked; });
        } else {
            control.value = data[key] ?? '';
            line.append(control);
            control.addEventListener('input', () => { data[key] = control.value; props.oninput?.(control.value); });
        }
        return line;
    }

    const grid = (...children) => {
        const element = node('div', undefined, 'af-form-grid af-four');
        element.append(...children);
        return element;
    };

    const units = node('datalist');
    units.id = 'af-sales-units';
    for (const name of options.units || []) units.append(new Option(name));
    root.append(units);

    function rmsInputs(line) {
        const box = node('div',undefined,'af-rms-inputs');
        const entries = line.rms ||= [];
        const render = () => {
            box.replaceChildren(node('h4','Nakłady jednostkowe RMS'));
            entries.forEach((component,i) => {
                const controls = grid(
                    input('Rodzaj',component,'type',{options:options.rms}),input('Zasób',component,'name',{max:150}),
                    input('Norma na jednostkę',component,'norm',{numeric:true}), input('Jednostka',component,'unit',{list:units.id,max:32}),
                    input('Stawka netto PLN',component,'rate',{numeric:true}),
                    button('Usuń nakład', () => { entries.splice(i,1); render(); })
                );
                box.append(controls);
            });
            box.append(button('Dodaj nakład RMS', () => {
                if (entries.length >= 35) return notice('Limit 35 nakładów na pozycję.', true);
                entries.push(newComponent());
                render();
                box.querySelectorAll('input[data-field="name"]').item(entries.length-1)?.focus();
            }));
        };
        render();
        return box;
    }

    function renderLines(container, group, newIndex=-1) {
        const list = group.lines;
        container.replaceChildren();
        list.forEach((line,i) => {
            const details = node('details', undefined, 'af-line-editor');
            details.open = i === newIndex || (!line.name && newIndex === -1);
            const name = node('strong',line.name || 'Nowa pozycja');
            const summary = node('summary');
            summary.append(node('span',String(i+1),'af-line-number'), name);
            details.append(summary);
            details.append(grid(
                input('Nazwa pozycji',line,'name',{max:180,oninput:value => { name.textContent = value || 'Nowa pozycja'; }}),
                input('Kod produktu',line,'sku',{max:65}),input('Ilość',line,'quantity',{numeric:true}),
                input('Jednostka',line,'unit',{list:units.id,max:32}),
                input('Zestawienie zasobów',line,'resource',{options:options.resources}),
                input('Opis pozycji',line,'description',{type:'textarea',max:1600,cls:'af-wide'}),
                input('Cena sprzedaży netto za jednostkę',line,'sale',{numeric:true}),input('Narzut (%)',line,'markup',{numeric:true}),
                input('Rabat pozycji (%)',line,'discount',{numeric:true}),input('VAT (%)',line,'vat',{numeric:true}),
            ));
            const cost = node('details',undefined,'af-details af-item-costs');
            cost.open = options.kind === 'rms';
            cost.append(node('summary','Wewnętrzne koszty netto za jednostkę'),grid(
                ...Object.entries(options.costs).map(([key,label]) => input(label,line,key,{numeric:true}))
            ),rmsInputs(line));
            details.append(cost);
            const controls = node('div', undefined, 'af-actions');
            controls.append(input('Stawka demonstracyjna',line,'demo',{type:'checkbox'}),input('Pozycja do wyceny',line,'pending',{type:'checkbox'}),
                button('Usuń pozycję', () => { list.splice(i,1); renderLines(container,group); }));
            if (line.review_costs) controls.append(input('Koszty wymagają sprawdzenia',line,'review_costs',{type:'checkbox'}));
            details.append(controls);
            container.append(details);
        });
        if (!list.length) container.append(node('p','Dodaj pozycję lub wczytaj dane.','af-muted'));
        container.append(button('Dodaj pozycję', () => {
            if (list.length >= 100) return notice('Limit 100 pozycji w jednym wariancie.',true);
            list.push(newLine());
            renderLines(container,group,list.length-1);
        }));
        if (newIndex >= 0) container.querySelectorAll('details.af-line-editor')[newIndex]?.querySelector('[data-field="name"]')?.focus();
    }

    function renderVariants() {
        const container = find('data-variants');
        const nav = node('div',undefined,'af-variant-tabs');
        nav.setAttribute('aria-label','Przełącz wariant');
        const item = groups[selected];
        let activeTab;
        groups.forEach((v,i) => {
            const toggle = button(v.name || 'Wariant ' + (i+1), () => { selected = i; renderVariants(); });
            toggle.setAttribute('aria-pressed',String(selected===i));
            if (i===selected) activeTab = toggle;
            nav.append(toggle);
        });
        const panel = node('div',undefined,'af-variant-editor');
        const primary = button(Number(draft.primary)===selected ? 'Wariant główny' : 'Ustaw jako główny', () => {
            draft.primary = selected;
            renderVariants();
        }, Number(draft.primary)===selected ? 'af-selected' : 'af-quiet');
        primary.disabled = Number(draft.primary)===selected;
        const actions = node('div',undefined,'af-actions');
        actions.append(primary,button('Skopiuj wariant', () => {
            if (groups.length>=8) return notice('Jedna oferta może zawierać do ośmiu wariantów.',true);
            const copied=structuredClone(item);
            let name=item.name+' · kopia', index=2;
            while (groups.some(group => group.name===name)) name=item.name+' · kopia '+index++;
            copied.name=name;
            groups.push(copied);
            selected=groups.length-1;
            renderVariants();
        }));
        if (groups.length>1) actions.append(button('Usuń wariant', () => {
            groups.splice(selected,1);
            if (Number(draft.primary)===selected) draft.primary=0;
            else if (Number(draft.primary)>selected) draft.primary--;
            selected=Math.min(groups.length-1,selected);
            renderVariants();
        }));
        const list = node('div');
        panel.append(grid(input('Nazwa wariantu',item,'name',{max:90,oninput:value => { activeTab.textContent=value || 'Wariant '+(selected+1); }}),
            input('Zakres wariantu',item,'scope',{type:'textarea',max:1500,cls:'af-wide'})),actions,list);
        tidy(container,nav,panel);
        renderLines(list,item);
    }

    function table(headers, rows) {
        const box = node('div',undefined,'table-scroll');
        const table = node('table',undefined,'af-table');
        const head = table.createTHead().insertRow();
        for (const title of headers) head.append(node('th',title));
        const tbody = table.createTBody();
        for (const row of rows) {
            const tr = tbody.insertRow();
            for (const value of row) tr.append(node('td',String(value)));
        }
        box.append(table);
        return box;
    }

    function metrics(entries) {
        const box = node('div',undefined,'af-metrics');
        for (const [label,amount,hint] of entries) {
            const item=node('div',undefined,'af-metric');
            item.append(node('span',label),node('strong',amount));
            if (hint) item.append(node('small',hint));
            box.append(item);
        }
        return box;
    }

    function resultVariant(variant) {
        const item = node('article',undefined,'af-result');
        item.append(node('h3',variant.name),metrics([
            ['Przychód netto',cash(variant.net)], ['VAT',cash(variant.vat)], ['Brutto',cash(variant.gross)],
            ['Koszt realizacji',cash(variant.cost)], ['Zysk przed podatkiem',cash(variant.profit)],
            ['Marża',percentage(variant.margin)], ['Narzut',percentage(variant.markup)], ['Rabat',cash(variant.rebate)],
        ]));
        if (variant.below_cost) item.append(node('p','Cena jest niższa od kosztu realizacji.','af-warning'));
        if (variant.below_margin) item.append(node('p','Marża jest poniżej ustawionego minimum.','af-warning'));
        if (variant.review_costs) item.append(node('p','Sprawdź koszty pozycji zaimportowanych przed oceną rentowności.','af-warning'));
        if (variant.demo) item.append(node('p','Ceny demonstracyjne do zatwierdzenia.','af-warning'));
        if (variant.pending) item.append(node('p','Wyceń pozostałe pozycje przed zamknięciem oferty.','af-warning'));
        item.append(table(['Składnik kosztu','Wartość netto'],Object.entries(variant.costs).map(([key,n])=>[options.costs[key] || 'Koszty pośrednie',cash(n)])));
        if (variant.lines.length) item.append(table(['Pozycja','Ilość','Cena netto/j.','Koszt','Netto','Brutto','Zysk'],variant.lines.map(line=>[
            line.name,count(line.quantity/1000)+' '+line.unit,cash(line.unit_price),cash(line.cost),cash(line.net),cash(line.gross),cash(line.profit),
        ])));
        return item;
    }

    function worksheetRms(result) {
        const detail = node('details',undefined,'af-details');
        detail.open = true;
        detail.append(node('summary','Zbiorcze zestawienie RMS'));
        for (const [type,label] of Object.entries(options.rms)) {
            const rows = result.rms[type];
            if (rows.length) detail.append(node('h3',label),table(['Zasób','Ilość','Stawka','Wartość'],rows.map(row=>[
                row.name,count(row.quantity/1000)+' '+row.unit,cash(row.rate),cash(row.amount),
            ])));
        }
        return [resultVariant(result),detail];
    }

    function sheetProduction(result) {
        const t = result.totals;
        const lines = [
            metrics([
                ['Detale',count(t.pieces)],['Odcinki handlowe',count(t.bars)],['Masa detali',count(t.weight)+' kg'],
                ['Masa zakupu',count(t.stock_weight)+' kg'],['Długość detali',count(t.length/10000)+' m'],
                ['Resztki i rzaz',count(t.scrap/10000)+' m / '+count(t.kerf/10000)+' m'],
                ['Odpad łącznie',count((t.waste ?? t.scrap+t.kerf)/10000)+' m'],['Stal',cash(t.steel)],['Koszt wykonania',cash(result.cost)],
            ])
        ];
        if (result.demo) lines.push(node('p','Stawki demonstracyjne do potwierdzenia.','af-warning'));
        for (const profile of result.profiles) {
            const section = node('details',undefined,'af-details');
            section.open=true;
            section.append(node('summary',profile.section+' · '+profile.dimensions),node('p',
                'Zakup '+count(profile.stock_weight)+' kg · '+count(profile.stock/10)+' mm na odcinek · '+cash(profile.steel)));
            section.append(table(['Odcinek','Kolejność cięcia','Resztka','Rzaz'],profile.bars.map((bar,i) => [
                i+1,bar.cuts.map(part=>part.name+' '+count(part.length/10)+' mm').join(' / '),
                count(bar.remaining/10)+' mm',count(bar.kerf/10)+' mm',
            ])));
            lines.push(section);
        }
        lines.push(table(['Operacja','Ilość','Cena jednostkowa','Koszt netto'],Object.values(result.operations).map(op=>[
            op.name,count(op.qty/1000)+' '+op.unit,cash(op.rate),cash(op.cost),
        ])));
        return lines;
    }

    function showResults(result, scroll = false) {
        const view = quote ? result.variants.map(resultVariant) : production ? sheetProduction(result) : worksheetRms(result);
        tidy(output,...view);
        if (scroll) output.scrollIntoView({block:'start',behavior:'smooth'});
    }

    function renderProfiles(index=-1) {
        const box = find('data-production-profiles');
        box.replaceChildren();
        draft.profiles.forEach((item,i) => {
            const section = node('details',undefined,'af-line-editor');
            section.open = i===index || index<0;
            const title = node('summary',item.name || 'Nowy profil');
            section.append(title,grid(
                input('Profil / detal',item,'name',{max:120,oninput:value => { title.textContent=value || 'Nowy profil'; }}),
                input('Materiał lub gatunek',item,'material',{max:60}),input('Przekrój',item,'section',{options:options.sections}),
                input('Wymiar A lub średnica (mm)',item,'a',{numeric:true}),input('Wymiar B (mm)',item,'b',{numeric:true}),
                input('Grubość ścianki (mm)',item,'wall',{numeric:true}),input('Długość detalu (mm)',item,'length',{numeric:true}),
                input('Liczba detali',item,'count',{numeric:true}),input('Odcinek handlowy (mm)',item,'stock',{numeric:true}),
                input('Koszt stali (PLN/kg)',item,'kg_rate',{numeric:true}),
                button('Usuń profil',() => { draft.profiles.splice(i,1);renderProfiles(); })
            ));
            box.append(section);
        });
        if (!draft.profiles.length) box.append(node('p','Wygeneruj profile lub dodaj własny detal.','af-muted'));
        if (index >= 0) box.querySelectorAll('details')[index]?.querySelector('input')?.focus();
    }

    function showVisuals() {
        const box=find('data-editor-visuals');
        box.replaceChildren();
        for (const item of visualFiles) {
            const id=+item.id;
            const caption=node('figcaption',options.visualKinds[item.kind]+' · '+item.label);
            const image=node('img');
            image.alt=caption.textContent;
            image.loading='lazy';
            image.src='/administracja?modul=oferty&plik='+id;
            const figure=node('figure');
            figure.append(image,caption,button('Usuń z wersji', () => {
                visualFiles=visualFiles.filter(item=>+item.id!==id);
                showVisuals();
            }));
            box.append(figure);
        }
    }

    function urls(blob) {
        return new Promise((resolve,reject) => {
            const reader=new FileReader();
            reader.onload=()=>resolve(reader.result);
            reader.onerror=reject;
            reader.readAsDataURL(blob);
        });
    }

    async function raster(item) {
        if (item.mime!=='image/svg+xml') return item;
        try {
            const response=await fetch('/administracja?modul=oferty&plik='+Number(item.id));
            if (!response.ok) return item;
            const image=new Image();
            image.src=await urls(await response.blob());
            await image.decode();
            const scale=Math.min(1.7,2000/Math.max(image.naturalWidth,image.naturalHeight));
            const canvas=node('canvas');
            canvas.width=Math.max(1,Math.round(image.naturalWidth*scale));
            canvas.height=Math.max(1,Math.round(image.naturalHeight*scale));
            const context=canvas.getContext('2d');
            context.fillStyle='#fff';
            context.fillRect(0,0,canvas.width,canvas.height);
            context.drawImage(image,0,0,canvas.width,canvas.height);
            const jpeg=await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',.9));
            if (!jpeg) return item;
            const changed=await api('visual-raster',{}, {id:String(item.id),visual:new File([jpeg],'schemat.jpg',{type:'image/jpeg'})});
            return changed.visuals[0] || item;
        } catch {
            return item;
        }
    }

    async function importItems(data) {
        const group=groups[selected];
        if (group.lines.length + data.lines.length > 100) throw new Error('Wariant może zawierać do 100 pozycji.');
        group.lines.push(...data.lines);
        if (!group.scope && data.scope) group.scope=data.scope;
        for (const item of (data.visuals || []).slice(0,Math.max(0,10-visualFiles.length))) visualFiles.push(await raster(item));
        renderVariants();
        showVisuals();
    }

    if (quote) {
        renderVariants();
        showVisuals();
        wire('data-add-variant', () => {
            if (groups.length>=8) return notice('Jedna oferta może zawierać do ośmiu wariantów.',true);
            const options=['Ekonomiczny','Premium','Materiały bez montażu','Kompleksowo','Z automatyką','Bez automatyki'];
            let name=options.find(name=>!groups.some(group=>group.name===name)) || 'Wariant '+(groups.length+1);
            if (groups.some(group=>group.name===name)) name+=' · nowy';
            groups.push({name,scope:'',lines:[]});
            selected=groups.length-1;
            renderVariants();
        });
        wire('data-import-inquiry', () => perform(async () => importItems(await api('import-inquiry',{id:draft.quote_id})), 'Pozycje zostały wczytane.'));
        wire('data-import-catalog', () => perform(async () => importItems(await api('import-catalog',{
            sku:value('item_sku'),variant:value('item_variant'),group:value('item_group'),tier:value('item_tier'),installation:checked('item_install'),
        })), 'Produkt został dodany.'));
        wire('data-import-template', () => perform(async () => importItems(await api('import-template',{key:value('template')})), 'Szablon został wczytany.'));
        wire('data-import-worksheet', () => perform(async () => {
            const [kind,id]=value('worksheet').split('-');
            await importItems(await api('import-worksheet',{kind,id}));
        }, 'Kosztorys został wczytany.'));
        wire('data-import-customer', () => perform(async () => {
            const result=await api('import-customer',{id:value('client_id')});
            for (const [key,entry] of Object.entries(result.customer)) {
                const control=field('customer.'+key);
                if (control) control.value=entry;
            }
        }, 'Wczytano dane klienta.'));
        wire('data-import-project', () => perform(async () => {
            const file=field('project_file').files[0];
            if (!file || file.size>350000) throw new Error('Wybierz plik projektu JSON do 350 kB.');
            let plan;
            try { plan=JSON.parse(await file.text()); } catch { throw new Error('Plik projektu ma nieprawidłowy format JSON.'); }
            await importItems(await api('import-project', plan));
        }, 'Projekt został wczytany.'));
        wire('data-upload-visual', () => perform(async () => {
            const files=[...field('visual_file').files];
            if (files.length + visualFiles.length > 10) throw new Error('Do jednej wersji można dołączyć maksymalnie dziesięć obrazów.');
            const data=await api('visual-upload', {}, {kind:value('visual_kind'),'visual[]':files});
            visualFiles.push(...data.visuals);
            field('visual_file').value='';
            showVisuals();
        }, 'Wizualizacja została dołączona.'));
    } else if (production) {
        renderProfiles();
        wire('data-generate-profiles', () => perform(async () => {
            const result=await api('profiles',payload());
            draft.profiles=result.profiles;
            renderProfiles();
        }, 'Wygenerowano listę profili. Możesz skorygować długości i ilości.'));
        wire('data-add-profile', () => {
            if (draft.profiles.length>=45) return notice('Limit 45 typów detali.',true);
            draft.profiles.push(newProfile());
            renderProfiles(draft.profiles.length-1);
        });
    } else renderLines(find('data-worksheet-lines'),groups[0]);
    if (options.result) showResults(options.result);

    wire('data-preview-cost', () => perform(async () => {
        const result=await api(quote?'calculate':'worksheet-calculate',payload());
        showResults(result,true);
    }, 'Obliczenia są aktualne.'));
    root.addEventListener('submit', event => {
        if (template) {
            field('lines').value=JSON.stringify(groups[0].lines);
            return;
        }
        event.preventDefault();
        perform(async () => {
            const result=await api(quote?'offer-save':'worksheet-save',payload(event.submitter?.value==='publish'));
            location.assign(options.redirect+'&id='+Number(result.id)+(quote?'':'#af-workshop-editor'));
        });
    });
}

if (form) initEditor(form);
