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
    assert.equal(response.status(), 200, url);
    await ready(page);
}
async function ready(page) {
    const main = await page.locator('main').innerText();
    assert.doesNotMatch(main, /(?:Uncaught|Fatal error|SQLSTATE|Warning:)/);
}
async function submit(page, name) {
    const navigation = page.waitForNavigation();
    await page.getByRole('button', {name, exact: true}).click();
    assert.equal((await navigation).status(), 200);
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
    assert.equal(await page.locator('.erp-trend li').count(),4);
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
        await crm(page,browser,credentials);
        assert.deepEqual(errors,[]);
        console.log('OK dashboard, CRM, Kanban myszą i na telefonie, zadanie i kontrola CSRF');
    } finally { await browser.close(); }
}

run().catch(error=>{console.error(error);process.exitCode=1;});
