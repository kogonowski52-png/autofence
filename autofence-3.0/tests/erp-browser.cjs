/* Run against a private AutoFence demo database and its generated admin login. */
const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const { chromium } = require(process.env.AF_PLAYWRIGHT || 'playwright-core');

const base = process.env.AF_URL || 'http://127.0.0.1:3000';
const loginFile = process.env.AF_ADMIN_JSON;
const output = process.env.AF_OUTPUT || '/tmp/autofence-1007-browser';
const admin = (module, values = {}) => base + '/administracja?' + new URLSearchParams({modul: module, ...values});
const field = (page, name) => page.locator(`[name="${name}"]`);
const idFrom = (url) => new URL(url, base).searchParams.get('id');

async function go(page, url) {
    const response = await page.goto(new URL(url, base).href);
    assert.equal(response.status(), 200, url.replace(/\/klient\/[a-f0-9]{64}/g,'/klient/[token]'));
    await ready(page);
}
async function ready(page) {
    const main = await page.locator('main').innerText();
    assert.doesNotMatch(main, /(?:Uncaught|Fatal error|SQLSTATE|Warning:)/);
}
async function submit(page, name) {
    const [navigation] = await Promise.all([
        page.waitForNavigation(),
        page.getByRole('button', {name, exact: true}).click(),
    ]);
    assert.equal(navigation.status(), 200);
    await ready(page);
}
async function post(page, module, action, values, params = {}) {
    const csrf = await field(page, 'csrf').first().inputValue();
    const response = await page.request.post(admin(module, params), {form: {action,csrf,...values}, maxRedirects:0});
    assert.equal(response.status(), 303, `${action}: ${(await response.text()).match(/af-warning[^>]*>[^<]+/g)}`);
    return response.headers().location;
}
async function shot(page, name) {
    await page.evaluate(() => document.fonts.ready);
    await page.screenshot({path: path.join(output,name+'.png'), fullPage:true, animations:'disabled'});
}
async function fill(page, values) {
    for (const [name,value] of Object.entries(values)) await field(page, name).fill(value);
}
async function auth(page, credentials) {
    await go(page, '/administracja');
    await fill(page, credentials);
    await submit(page,'Zaloguj');
    assert.equal(await page.getByRole('heading', {name:'Centrum sprzedaży',exact:true}).count(),1);
}

async function crm(page, browser, credentials) {
    const ref = Date.now().toString(36);
    const name = 'Test CRM ' + ref;
    await go(page, admin('zapytania',{nowe:1}));
    const quoteUrl = await post(page,'zapytania','inquiry-create',{
        full_name:name,email:`crm-${ref}@example.test`,locality:'Łomża',project_type:'dom',message:'Pomiar i wymiana ogrodzenia od ulicy.',amount:'1200',
    }, {nowe:1});
    const quote = idFrom(quoteUrl);
    assert.ok(quote);
    await go(page, admin('klienci',{nowy:1,zapytanie:quote}));
    assert.equal(await field(page,'name').inputValue(),name);
    await submit(page,'Zapisz klienta');
    const client = idFrom(page.url());
    assert.ok(client);
    await page.getByRole('heading',{name:'Historia zapytań'}).waitFor();
    await go(page, await post(page,'klienci','erp-client-tags',{id:client,tags:'Pomiar, CRM test'},{id:client}));
    assert.equal(await field(page,'tags').inputValue(),'CRM test, Pomiar');
    await shot(page,'02-karta-klienta');

    await go(page, admin('lejek',{q:name}));
    const card = page.locator(`[data-deal="${quote}"]`);
    await card.dragTo(page.locator('[data-stage="contact"]'),{targetPosition:{x:50,y:95}});
    await page.waitForURL(/modul=lejek$/);
    await card.waitFor();
    assert.equal(await card.evaluate(node=>node.closest('[data-stage]').dataset.stage),'contact');
    await shot(page,'03-lejek');
    await card.getByRole('link',{name}).click();
    await page.waitForURL(/modul=lejek&id=/);
    const edit = page.locator('form').filter({has:page.getByRole('button',{name:'Zapisz szczegóły',exact:true})});
    await edit.locator('[name="priority"]').selectOption('high');
    await edit.locator('[name="due_at"]').fill('2027-01-21T11:30');
    await submit(page,'Zapisz szczegóły');
    await field(page,'stage').selectOption('measurement');
    await submit(page,'Zmień etap');
    assert.match(await page.getByRole('heading',{name:'Historia zmian'}).locator('..').innerText(),/Do kontaktu → Umówiony pomiar/);
    await shot(page,'04-karta-lejka');

    await go(page, admin('zadania',{nowe:1,zapytanie:quote}));
    await fill(page,{title:'Pomiar odcinka '+ref,due_at:'2027-01-26T14:00',reminder_at:'2026-11-30T12:00',checklist:'Potwierdzić dostęp do posesji'});
    await field(page,'kind').selectOption('measurement');
    await field(page,'frequency').selectOption('weekly');
    await submit(page,'Zapisz zadanie');
    const task = idFrom(page.url());
    assert.ok(task);
    const csrfFailure = await page.request.post(admin('zadania',{id:task}),{form:{action:'erp-task-complete',id:task,version:1}});
    assert.equal(csrfFailure.status(),403);
    await page.getByRole('checkbox',{name:'Potwierdzić dostęp do posesji',exact:true}).check();
    await submit(page,'Zapisz zadanie');
    await submit(page,'Zakończ zadanie');
    assert.match(await page.locator('main').innerText(),/Następne wystąpienie/);
    await shot(page,'05-zadanie-cykliczne');
    await go(page,admin('dashboard',{okres:'kwartal'}));
    assert.equal(await page.locator('.erp-trend').first().locator('li').count(),4);
    await shot(page,'01-dashboard');

    const mobile = await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true});
    try {
        await auth(mobile,credentials);
        await go(mobile,admin('lejek',{etap:'measurement',q:name}));
        const mobileCard = mobile.locator(`[data-deal="${quote}"]`);
        await mobileCard.locator('[name="stage"]').selectOption('pricing');
        const move = mobile.waitForNavigation();
        await mobileCard.getByRole('button',{name:'Przenieś',exact:true}).click();
        assert.equal((await move).status(),200);
        await go(mobile,admin('lejek',{etap:'pricing',q:name}));
        await mobileCard.waitFor();
        assert.ok(await mobile.evaluate(() => document.documentElement.scrollWidth <= innerWidth+1), 'Mobile page overflows horizontally.');
        await shot(mobile,'06-lejek-mobilny');
    } finally { await mobile.close(); }
    return {quote,client,ref};
}

async function operations(page,browser,fixture) {
    const {quote,client,ref}=fixture;
    await go(page,admin('pomiary',{nowy:1,zapytanie:quote}));
    await fill(page,{title:'Pomiar posesji '+ref,address:'Testowa 2, Łomża',measured_at:'2027-01-21T11:30',
        'segments[0][length]':'20000','segments[0][height]':'1500',ground:'Glina',power:'Skrzynka przed bramą'});
    await page.getByRole('button',{name:'Dodaj odcinek',exact:true}).click();
    await fill(page,{'segments[1][label]':'Bok','segments[1][length]':'15000','segments[1][height]':'1600','segments[1][bearing]':'90'});
    await page.getByRole('button',{name:'Dodaj bramę lub furtkę',exact:true}).click();
    await fill(page,{'holes[0][segment]':'1','holes[0][offset]':'8000','holes[0][width]':'4000','holes[0][height]':'1600'});
    await field(page,'photos[]').setInputFiles(path.resolve('public/assets/product-slat-320.webp'));
    await submit(page,'Zapisz pomiar');
    const measure=idFrom(page.url());
    assert.ok(measure);
    const attachment=await page.getByRole('link',{name:'product-slat-320.webp'}).getAttribute('href');
    // Use the attachment URL only against the private demo origin.
    assert.equal((await page.request.get(new URL(attachment,base).href)).headers()['content-type'],'image/webp');
    const pdf=await page.request.get(admin('pomiary',{id:measure,format:'pdf'}));
    assert.equal(pdf.status(),200);
    assert.ok((await pdf.body()).subarray(0,5).equals(Buffer.from('%PDF-')));
    await fs.writeFile(path.join(output,'protokol-pomiarowy.pdf'),await pdf.body());
    await shot(page,'07-protokol-pomiarowy');
    await submit(page,'Otwórz odcinki w planerze');
    assert.equal(await page.locator('#planner-name').inputValue(),'Pomiar #'+measure);
    await shot(page,'08-pomiar-w-planerze');

    await go(page,admin('ekipy',{typ:'pracownik',nowy:1}));
    const installer={email:`monter-${ref}@example.test`,password:'test-montaz-'+ref+'-1007'};
    const employeeUrl=await post(page,'ekipy','erp-employee-save',{name:'Monter testowy '+ref,email:installer.email,kind:'employee',active:1,rate:'88'});
    const employee=idFrom(employeeUrl);
    await go(page,employeeUrl);
    await field(page,'password').fill(installer.password);
    await submit(page,'Utwórz konto montera');
    await go(page,admin('ekipy',{typ:'ekipa',nowy:1}));
    const crewUrl=await post(page,'ekipy','erp-crew-save',{name:'Ekipa testowa '+ref,active:1,'members[]':employee});
    const crew=idFrom(crewUrl);
    assert.ok(crew);
    await go(page,crewUrl);
    await shot(page,'09-ekipa');

    await go(page,admin('oferty',{nowa:1,klient:client,zapytanie:quote}));
    const csrf=await field(page,'csrf').first().inputValue();
    const saved=await page.request.post(admin('oferty',{api:1}),{form:{csrf,action:'offer-save',data:JSON.stringify({
        quote_id:quote,client_id:client,title:'Ogrodzenie z montażem '+ref,publish:true,
        customer:{name:'Klient demonstracyjny',site_address:'Testowa 2, Łomża'},
        variants:[{name:'Standard',scope:'Front i brama',lines:[{name:'Przęsło stalowe',quantity:'4',unit:'szt.',vat:'23',sale:'500',material:'300'}]}],
    })}});
    const offer=await saved.json();
    assert.equal(saved.status(),200,offer.error);
    await go(page,admin('oferty',{id:offer.id}));
    await go(page,await post(page,'oferty','offer-state',{id:offer.id,version:offer.revision,status:'accepted',variant:0}));
    await submit(page,'Utwórz realizację');
    const job=idFrom(page.url());
    assert.ok(job);
    await field(page,'crew_id').selectOption(crew);
    await field(page,'status').selectOption('installation');
    await fill(page,{progress:'30',measurement_id:measure});
    await submit(page,'Zapisz realizację');
    await shot(page,'10-realizacja');
    await page.getByRole('link',{name:'Dodaj termin',exact:true}).click();
    await fill(page,{title:'Montaż frontu '+ref,starts_at:'2027-01-21T08:30',ends_at:'2027-01-21T12:15'});
    await submit(page,'Zapisz termin');
    assert.ok(idFrom(page.url()));
    await go(page,admin('kalendarz',{widok:'tydzien',dzien:'2027-01-21',ekipa:crew}));
    await page.getByRole('link',{name:new RegExp('Montaż frontu '+ref)}).waitFor();
    assert.match(await (await page.request.get(admin('kalendarz',{widok:'dzien',dzien:'2027-01-21',ekipa:crew,format:'ics'}))).text(),/DTSTART:20270121T073000Z/);
    await shot(page,'11-harmonogram');

    const worker=await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true});
    try {
        await go(worker,'/administracja');
        await fill(worker,installer);
        await submit(worker,'Zaloguj');
        await worker.getByRole('heading',{name:'Mój montaż',exact:true}).waitFor();
        assert.equal((await worker.request.get(admin('klienci',{id:client}))).status(),403);
        assert.equal((await worker.request.get(admin('montaz',{id:999999}))).status(),404);
        await go(worker,admin('montaz',{id:job}));
        assert.doesNotMatch(await worker.locator('main').innerText(),/Koszt|Marża|Rentowność|Planowany zysk/);
        await field(worker,'kind').selectOption('work');
        await fill(worker,{minutes:'70',body:'Zamontowano słupki frontu.'});
        await submit(worker,'Dodaj wpis');
        assert.match(await worker.locator('main').innerText(),/Zamontowano słupki frontu/);
        await shot(worker,'12-panel-montera');
    } finally { await worker.close(); }
    return {...fixture,measure,crew,employee,job};
}

async function stockAndPurchasing(page,fixture) {
    const {job,ref}=fixture;
    await go(page,admin('magazyn',{nowy:1}));
    const itemUrl=await post(page,'magazyn','erp-stock-save',{
        sku:'QA-PROFIL-'+ref,name:'Profil do realizacji testowej',category:'steel',unit:'szt.',minimum_qty:'6',unit_cost:'74.00',active:1,
    });
    const item=idFrom(itemUrl);
    await go(page,itemUrl);
    const key=await field(page,'request_key').inputValue();
    await go(page,await post(page,'magazyn','erp-stock-move',{id:item,kind:'receipt',quantity:'2',request_key:key},{id:item}));
    await go(page,await post(page,'magazyn','erp-stock-move',{id:item,kind:'receipt',quantity:'2',request_key:key},{id:item}));
    assert.equal(await page.locator('tbody').getByText('Przyjęcie',{exact:true}).count(),1);
    await shot(page,'13-magazyn');

    const csrf=await field(page,'csrf').first().inputValue();
    const sheet=await page.request.post(admin('produkcja',{api:1}),{form:{csrf,kind:'production',action:'worksheet-save',
        data:JSON.stringify({title:'Pilotaż rozkroju '+ref,product:'custom',profiles:[
            {name:'Profil ramy',section:'rhs',a:'60',b:'40',wall:'3',length:'1800',stock:'6000',count:'4',kg_rate:'5',material:'Stal'}]})}});
    const calc=await sheet.json();
    assert.equal(sheet.status(),200,calc.error);
    const workUrl=await post(page,'warsztat','erp-workshop-create',{job_id:job,worksheet_id:calc.id,fittings:'Zawiasy 4 szt.'});
    const work=idFrom(workUrl);
    await go(page,workUrl);
    const prod=await page.request.get(admin('warsztat',{id:work,format:'pdf'}));
    assert.equal(prod.status(),200);
    await fs.writeFile(path.join(output,'karta-produkcyjna.pdf'),await prod.body());
    await shot(page,'14-produkcja');

    await go(page,admin('zlecenia',{id:job,zrodlo:'production',dokument:work}));
    assert.match(await page.locator('#materialy').innerText(),/60 × 40 × 3/);
    await go(page,await post(page,'zlecenia','erp-job-material',{id:job,item_id:item,source:'production',source_id:work,line:1,use_source:1},{id:job}));
    await go(page,await post(page,'zlecenia','erp-job-material',{id:job,item_id:item,source:'manual',quantity:'3'},{id:job}));
    await shot(page,'15-zapotrzebowanie');

    await go(page,admin('dostawcy',{nowy:1}));
    const supplierUrl=await post(page,'dostawcy','erp-supplier-save',{name:'Hurtownia demonstracyjna '+ref,email:'hurtownia@example.test',active:1,terms:'Przykładowe warunki dostawy.'});
    const supplier=idFrom(supplierUrl);
    await go(page,supplierUrl);
    await go(page,await post(page,'dostawcy','erp-supplier-price',{id:supplier,item_id:item,unit_price:'100',discount:'10',lead_days:3},{id:supplier}));
    await shot(page,'16-dostawca');
    const orderUrl=await post(page,'zamowienia','erp-purchase-create',{supplier_id:supplier,source:'job',job_id:job,delivery_due:'2027-01-21'});
    const purchase=idFrom(orderUrl);
    await go(page,orderUrl);
    const orderPdf=await page.request.get(admin('zamowienia',{id:purchase,format:'pdf'}));
    assert.equal(orderPdf.status(),200);
    await fs.writeFile(path.join(output,'zamowienie-materialow.pdf'),await orderPdf.body());
    await go(page,await post(page,'zamowienia','erp-purchase-status',{id:purchase,version:1,status:'approved'},{id:purchase}));
    await shot(page,'17-zamowienie');
    if (process.env.AF_ERP_SMTP_PORT) {
        await go(page,admin('sprzedaz-ustawienia'));
        await post(page,'sprzedaz-ustawienia','smtp-save',{host:'127.0.0.1',port:process.env.AF_ERP_SMTP_PORT,security:'none',
            from:'autofence@example.test',from_name:'AutoFence test'});
        await go(page,orderUrl);
        await submit(page,'Wyślij zatwierdzony PDF przez SMTP');
        assert.match(await page.locator('main').innerText(),/Wysłano zamówienie z PDF/);
        await go(page,await post(page,'zamowienia','erp-purchase-status',{id:purchase,version:4,status:'received'},{id:purchase}));
    } else {
        await go(page,await post(page,'zamowienia','erp-purchase-status',{id:purchase,version:2,status:'ordered'},{id:purchase}));
        await go(page,await post(page,'zamowienia','erp-purchase-status',{id:purchase,version:3,status:'received'},{id:purchase}));
    }
    await go(page,itemUrl);
    assert.match(await page.locator('main').innerText(),/Odbiór zamówienia/);
    await shot(page,'18-przyjecie-dostawy');
    return {...fixture,item,work,purchase};
}

async function financeAndPaperwork(page,fixture) {
    const {job}=fixture;
    await go(page,admin('finanse',{id:job}));
    const date=await field(page,'entry_date').inputValue();
    const add=async (fields) => {
        await go(page,await post(page,'finanse','erp-finance-save',{id:job,entry_date:date,
            request_key:await field(page,'request_key').inputValue(),...fields},{id:job}));
    };
    await add({kind:'due',category:'advance',title:'Zaliczka umowna',net:'600',gross:'738'});
    const due=(await page.locator('tbody').getByText(/Zaliczka umowna/).innerText()).match(/^#(\d+)/)[1];
    await add({kind:'receipt',category:'advance',title:'Przelew bankowy',net:'500',gross:'615',due_id:due});
    await add({kind:'cost',category:'transport',title:'Transport profili',net:'125',gross:'153.75'});
    assert.match(await page.locator('tbody').innerText(),/Pozostało 123[,.]00/);
    await shot(page,'19-finanse-i-rentownosc');
    await go(page,admin('dokumenty',{typ:'odbior',id:job}));
    await fill(page,{title:'Protokół odbioru ogrodzenia',heading:'Uwagi z odbioru',intro:'Sprawdzenie odcinka przy wjeździe.'});
    await submit(page,'Zapisz szablon');
    await field(page,'notes').fill('Potwierdzono swobodny ruch bramy.');
    await submit(page,'Zapisz ustalenia');
    for (const [type,name] of [['odbior','protokol-odbioru.pdf'],['rozliczenie','rozliczenie-inwestycji.pdf']]) {
        const pdf=await page.request.get(admin('dokumenty',{id:job,typ:type,format:'pdf'}));
        assert.equal(pdf.status(),200);
        assert.equal((await pdf.body()).subarray(0,5).toString(),'%PDF-');
        await fs.writeFile(path.join(output,name),await pdf.body());
    }
    await shot(page,'20-szablony-dokumentow');
    return fixture;
}

async function aftercare(page,browser,fixture) {
    const {job,ref}=fixture;
    await go(page,admin('zlecenia',{id:job}));
    const csrf=await field(page,'csrf').first().inputValue();
    const log=await page.request.post(admin('zlecenia',{id:job}),{multipart:{csrf,action:'erp-job-log',id:job,kind:'note',
        entry_date:new Date().toISOString().slice(0,10),body:'Wewnętrzne ustalenia wykonawcze',
        'documents[]':{name:'widok-frontu.webp',mimeType:'image/webp',buffer:await fs.readFile('public/assets/product-slat-320.webp')}},
        maxRedirects:0});
    assert.equal(log.status(),303);
    await go(page,admin('zlecenia',{id:job}));
    const file=await field(page,'file_id').last().inputValue();
    await submit(page,'Utwórz link dla klienta');
    const customerUrl=new URL(await page.locator('#af-private-link').inputValue(),base).pathname;
    assert.ok(/^\/klient\/[a-f0-9]{64}$/.test(customerUrl));
    const visitor=await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true});
    try {
        await go(visitor,customerUrl);
        const headers=(await visitor.request.get(new URL(customerUrl,base).href)).headers();
        assert.match(headers['x-robots-tag'],/noindex/);
        assert.match(headers['cache-control'],/no-store/);
        assert.doesNotMatch(await visitor.locator('main').innerText(),/Koszt|Marża|Wewnętrzne ustalenia/);
        assert.equal((await visitor.request.get(new URL(customerUrl+'/plik/'+file,base).href)).status(),404);
        await submit(page,'Udostępnij klientowi');
        await go(visitor,customerUrl);
        assert.equal(await visitor.getByRole('link',{name:'widok-frontu.webp',exact:true}).count(),1);
        await field(visitor,'category').selectOption('service');
        await field(visitor,'device').selectOption('motor');
        await fill(visitor,{subject:'Zgłoszenie napędu '+ref,body:'Napęd zatrzymuje się podczas pracy.'});
        await submit(visitor,'Przekaż wiadomość');
        await shot(visitor,'21-strefa-klienta');
        await go(page,admin('serwis',{q:ref}));
        await page.getByRole('link',{name:'Zgłoszenie napędu '+ref,exact:true}).click();
        const ticket=idFrom(page.url());
        await fill(page,{maker:'Producent demonstracyjny',model:'Model próbny',serial_number:'AF-DEMO-'+ref});
        await submit(page,'Zapisz zgłoszenie');
        await fill(page,{work_done:'Wykonano próbny przegląd',materials:'Przewód testowy',cost:'42'});
        await submit(page,'Zapisz naprawę');
        const pdf=await page.request.get(admin('serwis',{id:ticket,format:'pdf'}));
        assert.equal(pdf.status(),200);
        await fs.writeFile(path.join(output,'karta-serwisowa.pdf'),await pdf.body());
        await shot(page,'22-serwis');
        await go(page,admin('zlecenia',{id:job}));
        page.once('dialog',dialog=>dialog.accept());
        await submit(page,'Unieważnij');
        assert.equal((await visitor.request.get(new URL(customerUrl,base).href)).status(),404);
    } finally { await visitor.close(); }

    await go(page,admin('przetargi',{nowy:1}));
    await fill(page,{title:'Modernizacja ogrodzenia '+ref,buyer:'Zamawiający demonstracyjny',locality:'Łomża',deadline:'2027-02-02T10:00',
        quote_net:'35000',quote_gross:'43050',expected_cost:'27000',scope:'Budowa bramy i ogrodzenia.',checklist:'Potwierdzenie dostawy'});
    await field(page,'status').selectOption('won');
    await submit(page,'Zapisz postępowanie');
    await shot(page,'23-przetargi');
    await submit(page,'Utwórz realizację');
    assert.match(await page.url(),/modul=zlecenia&id=\d+/);
    return fixture;
}

async function rolesAndNotifications(page,browser,fixture) {
    await go(page,admin('uzytkownicy',{nowy:1}));
    const email='magazyn-'+fixture.ref+'@example.test';
    const password='haslo-demo-magazyn-'+fixture.ref;
    await fill(page,{email,password});
    await field(page,'role').selectOption('warehouse');
    await submit(page,'Zapisz konto');
    await go(page,admin('uzytkownicy'));
    await page.getByRole('link',{name:email,exact:true}).waitFor();
    await shot(page,'24-uzytkownicy');
    const storage=await browser.newPage({viewport:{width:1280,height:900}});
    try {
        await go(storage,'/administracja');
        await fill(storage,{email,password});
        await submit(storage,'Zaloguj');
        await go(storage,admin('magazyn'));
        assert.equal((await storage.request.get(admin('finanse',{id:fixture.job}))).status(),403);
        assert.equal((await storage.request.get(admin('uzytkownicy'))).status(),403);
        const csrf=await field(storage,'csrf').first().inputValue();
        const forbidden=await storage.request.post(admin('magazyn',{api:1}),{form:{csrf,action:'offer-save',data:'{}'}});
        assert.equal(forbidden.status(),403);
        assert.equal((await storage.request.get(admin('magazyn',{plik:1}))).status(),404);
    } finally { await storage.close(); }
    await go(page,admin('szukaj',{q:fixture.ref}));
    assert.match(await page.locator('main').innerText(),/Oferty|Realizacje/);
    await page.getByRole('button',{name:'Ciemny motyw',exact:true}).click();
    assert.equal(await page.locator('.af-backoffice').getAttribute('data-theme'),'dark');
    await page.reload();
    assert.equal(await page.locator('.af-backoffice').getAttribute('data-theme'),'dark');
    await shot(page,'25-wyszukiwarka-ciemna');
    await page.getByRole('button',{name:'Jasny motyw',exact:true}).click();
    await go(page,admin('powiadomienia'));
    await submit(page,'Odśwież');
    assert.match(await page.locator('main').innerText(),/Centrum powiadomień/);
    await shot(page,'26-powiadomienia');
}

async function run() {
    await fs.mkdir(output,{recursive:true});
    assert.ok(loginFile, 'Set AF_ADMIN_JSON to the demo login.');
    const credentials = JSON.parse(await fs.readFile(loginFile,'utf8'));
    const browser = await chromium.launch({executablePath:process.env.AF_CHROMIUM || '/usr/bin/chromium', args:['--no-sandbox']});
    try {
        const page = await browser.newPage({viewport:{width:1450,height:960}});
        const errors = [];
        page.on('pageerror',error=>errors.push(error.message));
        await auth(page,credentials);
        const stageOne=await crm(page,browser,credentials);
        const stageTwo=await operations(page,browser,stageOne);
        const stageThree=await stockAndPurchasing(page,stageTwo);
        const stageFour=await financeAndPaperwork(page,stageThree);
        await aftercare(page,browser,stageFour);
        await rolesAndNotifications(page,browser,stageFour);
        assert.deepEqual(errors,[]);
        console.log('OK CRM–ERP, portal klienta, serwis, przetargi, uprawnienia tras i API, wyszukiwanie i powiadomienia');
    } finally { await browser.close(); }
}

run().catch(error=>{console.error(error);process.exitCode=1;});
