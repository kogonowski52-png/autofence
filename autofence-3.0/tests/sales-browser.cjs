/* Run on an isolated AutoFence installation with demo data and a loopback SMTP inbox. */
const assert=require('node:assert/strict');
const fs=require('node:fs/promises');
const path=require('node:path');
const {execFileSync}=require('node:child_process');
const {chromium}=require(process.env.AF_PLAYWRIGHT||'playwright-core');

const base=process.env.AF_URL||'http://127.0.0.1:3002';
const output=process.env.AF_OUTPUT||'/tmp/autofence-1006-browser';
const adminFile=process.env.AF_ADMIN_JSON;
const mailbox=process.env.AF_SMTP_INBOX;
const sqlDemo=process.env.AF_PREVIEW_SMOKE==='1';
const testEmail='projekt-1006'+(process.env.AF_CASE?'-'+process.env.AF_CASE:'')+'@example.test';
const viewport={width:1510,height:1040};
const admin=(module,params={})=>base+'/administracja?'+new URLSearchParams({modul:module,...params});
const route=(address)=>new URL(address).pathname+new URL(address).search;
const config='/konfigurator?type=palisadowe-poziome&model=premium&length=16&sliding=400&wicket=1';
const pass=message=>console.log('OK '+message);

async function goto(page,url) {
    const response=(await page.goto(new URL(url,base).href)) || await page.reload();
    assert.equal(response.status(),200,url);
    return response;
}
async function shot(page,name) {
    await page.evaluate(async () => {
        await document.fonts.ready;
        for (const image of document.images) image.loading='eager';
        await Promise.all([...document.images].map(img=>img.decode().catch(()=>{})));
    });
    await page.screenshot({path:path.join(output,name+'.png'),fullPage:true,animations:'disabled',timeout:45000});
}
const by=(page,name)=>page.locator('[name="'+name+'"]');
const click=(page,label)=>page.getByRole('button',{name:label,exact:true}).click();
async function fill(page,fields) {
    for (const [field,value] of Object.entries(fields)) await by(page,field).fill(value);
}
const docText=file=>execFileSync('pdftotext',['-layout',file,'-'],{encoding:'utf8'});

async function fetchFile(page,url,name,contentType) {
    const response=await page.request.get(url);
    assert.equal(response.status(),200,url);
    assert.ok(response.headers()['content-type'].includes(contentType));
    const file=path.join(output,name);
    await fs.writeFile(file,await response.body());
    return file;
}
async function auth(page) {
    await goto(page,'/administracja');
    const login=JSON.parse(await fs.readFile(adminFile,'utf8'));
    await fill(page,{email:login.email,password:login.password});
    await click(page,'Zaloguj');
    await page.getByRole('heading',{name:'Centrum sprzedaży',exact:true}).waitFor();
}
async function postForm(page,address,action,fields) {
    const csrf=await by(page,'csrf').first().inputValue();
    const response=await page.request.post(address,{form:{action,csrf,...fields},maxRedirects:0});
    assert.equal(response.status(),303,[action,response.status(),(await response.text()).match(/af-warning[^>]*>[^<]+/g)]);
    const location=response.headers().location;
    await goto(page,location);
    return location;
}
async function editorApi(page,module,action,data,kind='offer') {
    const token=await page.locator('[data-editor-bootstrap]').evaluate(el=>JSON.parse(el.content.textContent).csrf);
    const response=await page.request.post(admin(module,{api:1}),{multipart:{csrf:token,action,kind,data:JSON.stringify(data)}});
    const result=await response.json();
    assert.equal(response.status(),200,result.error||action);
    return result;
}
async function setLine(list,index,values,open=true) {
    const row=list.locator('.af-line-editor').nth(index);
    if (open&&(await row.getAttribute('open'))===null) await row.locator(':scope > summary').click();
    for (const [key,value] of Object.entries(values)) {
        const input=row.locator('[data-field="'+key+'"]').first();
        if (typeof value==='boolean') await input.setChecked(value);
        else await input.fill(String(value));
    }
}
async function inquiry(page,visual) {
    await goto(page,config);
    if(!sqlDemo) {
        await click(page,'Uruchom 3D');
        await page.locator('#fence-webgl canvas').waitFor();
        await page.waitForTimeout(500);
        await page.locator('#fence-webgl canvas').screenshot({path:visual});
    }
    await page.locator('#configuration-transfer').click();
    await page.locator('#quote-form').waitFor();
    assert.equal(await by(page,'quote_source').inputValue(),'studio');
    await fill(page,{full_name:'Joanna Przykładowa',email:testEmail,phone:'',locality:'Łomża',message:'Proszę o wycenę palisady z bramą i furtką.'});
    await by(page,'privacy').check();
    if (!sqlDemo) await by(page,'attachments[]').setInputFiles(visual);
    await page.waitForTimeout(2150);
    await click(page,'Wyślij zapytanie');
    await page.getByRole('heading',{name:'Zapytanie zostało zapisane'}).waitFor();
    const number=await page.locator('.confirmation strong').textContent();
    assert.match(number,/^[0-9A-F]{16}$/);
    return number;
}
async function makeClient(page,id) {
    await goto(page,admin('klienci',{nowy:1,zapytanie:id}));
    assert.equal(await by(page,'name').inputValue(),'Joanna Przykładowa');
    await by(page,'site_address').fill('Łomża');
    await click(page,'Zapisz klienta');
    await page.waitForURL(/modul=klienci&id=\d+/);
    const clientId=new URL(page.url()).searchParams.get('id');
    await page.getByRole('link',{name:/^[A-F0-9]{16}$/}).first().waitFor();
    await goto(page,admin('klienci',{q:testEmail}));
    assert.ok(await page.getByRole('link',{name:'Joanna Przykładowa',exact:true}).count()>0);
    return clientId;
}
async function production(page,type,title,file) {
    await goto(page,admin('produkcja'));
    await page.locator('[data-production-profiles]').waitFor();
    await fill(page,{title,width:type==='sliding'?'4000':'2500',height:'1500',steel_rate:'5.25',kerf:'3.2',
        'operations.cutting.qty':'24','operations.cutting.unit':'szt.','operations.cutting.rate':'4',
        'operations.welding.qty':'3','operations.welding.unit':'roboczogodzina','operations.welding.rate':'85',
        'operations.coating.qty':'1','operations.coating.unit':'kpl.','operations.coating.rate':'420',
        'operations.installation.qty':'1','operations.installation.unit':'usługa','operations.installation.rate':'870'});
    await by(page,'product').selectOption(type);
    await click(page,'Wygeneruj listę profili');
    await page.locator('[data-production-profiles] .af-line-editor').nth(2).waitFor();
    await page.locator('[data-production-profiles] .af-line-editor').first().locator('[data-field="stock"]').fill('6200');
    await click(page,'Przelicz kosztorys');
    await page.getByText('Resztki i rzaz',{exact:true}).waitFor();
    assert.match(await page.locator('[data-editor-results]').innerText(),/Koszt wykonania/);
    await click(page,'Zapisz kosztorys');
    await page.waitForURL(/modul=produkcja&id=\d+/);
    if (file) {
        const key={id:new URL(page.url()).searchParams.get('id')};
        const saved=await fetchFile(page,admin('produkcja',{...key,format:'pdf',szablon:'production'}),file,'application/pdf');
        const text=docText(saved);
        assert.match(text,/Kosztorys produkcji|kosztorys produkcji/);
        assert.match(text,/rzaz/i);
        assert.match(text,/Strona \d+ \/ \d+/);
    }
}
async function rms(page) {
    await goto(page,admin('rms'));
    await by(page,'title').fill('Ogrodzenie panelowe · roboty montażowe');
    await click(page,'Dodaj pozycję');
    const list=page.locator('[data-worksheet-lines]');
    await setLine(list,0,{name:'Montaż przęseł 3D',quantity:'26.5',unit:'mb.',vat:'23',markup:'25',demo:true});
    const line=list.locator('.af-line-editor').first();
    for (const [index,type,name,unit,norm,rate] of [
        [0,'R','Robocizna montera','roboczogodzina','0.35','95'],
        [1,'M','Beton montażowy','m³','0.04','580'],
        [2,'S','Wiertnica','maszynogodzina','0.10','153'],
    ]) {
        await line.getByRole('button',{name:'Dodaj nakład RMS'}).click();
        const item=line.locator('.af-rms-inputs > div').nth(index);
        await item.locator('[data-field="type"]').selectOption(type);
        for (const [key,value] of Object.entries({name,unit,norm,rate})) await item.locator('[data-field="'+key+'"]').fill(value);
    }
    await click(page,'Przelicz kosztorys');
    await page.getByText('Zbiorcze zestawienie RMS',{exact:true}).waitFor();
    assert.match(await page.locator('[data-editor-results]').innerText(),/Wiertnica/);
    await click(page,'Zapisz kosztorys');
    await page.waitForURL(/modul=rms&id=\d+/);
    const id=new URL(page.url()).searchParams.get('id');
    for (const [mode,filename] of [['detail','Kosztorys-RMS-szczegolowy.pdf'],['simple','Kosztorys-RMS-uproszczony.pdf'],['summary','Zestawienie-RMS.pdf']]) {
        const file=await fetchFile(page,admin('rms',{id,format:'pdf',szablon:'rms',tryb:mode}),filename,'application/pdf');
        assert.match(docText(file),/Zestawienie zasobów/);
    }
    await shot(page,'07-warsztat-rms');
}
async function full() {
    await fs.mkdir(output,{recursive:true});
    const browser=await chromium.launch({executablePath:process.env.AF_CHROMIUM||'/usr/bin/chromium',
        args:['--no-sandbox','--enable-unsafe-swiftshader','--use-angle=swiftshader']});
    const staff=await browser.newContext({viewport,acceptDownloads:true});
    const visitors=await browser.newContext({viewport,acceptDownloads:true});
    const page=await staff.newPage(), citizen=await visitors.newPage();
    page.on('pageerror',error=>console.error('Błąd interfejsu:',error.message));
    try {
        await auth(page);
        assert.equal((await citizen.request.get(admin('zapytania',{format:'csv'}))).headers()['content-type'].includes('text/csv'),false);
        if (!sqlDemo) {
            await goto(page,admin('sprzedaz-ustawienia'));
            await postForm(page,admin('sprzedaz-ustawienia'),'smtp-save',{host:'127.0.0.1',port:process.env.AF_SMTP_PORT||'2526',security:'none',
                from:'autofence@example.test',from_name:'AutoFence – test',notifications:'powiadomienia@example.test',notify_inquiry:'1',notify_reply:'1'});
            await postForm(page,admin('sprzedaz-ustawienia'),'smtp-test',{});
            await page.getByText('Połączenie SMTP działa.',{exact:true}).waitFor();
            await postForm(page,admin('sprzedaz-ustawienia'),'smtp-send-test',{recipient:'kontrola@example.test'});
            await page.getByText('Wysłano wiadomość testową.',{exact:true}).waitFor();
            const r=await citizen.request.get(base+'/config/smtp.local.php');
            assert.ok(r.status()===403||r.status()===404);
        }
        const render=path.join(output,'podglad-3d.png');
        const num=await inquiry(citizen,render);
        await goto(page,admin('zapytania',{q:sqlDemo?num:'AF1006LEGACY0001'}));
        await page.getByRole('link',{name:sqlDemo?num:'AF1006LEGACY0001',exact:true}).waitFor();
        await goto(page,admin('zapytania',{q:num}));
        await shot(page,'02-zapytania');
        await page.getByRole('link',{name:num,exact:true}).click();
        const id=new URL(page.url()).searchParams.get('id');
        if (!sqlDemo) assert.equal((await page.request.get(await page.getByRole('link',{name:'Pobierz podglad-3d.png'}).getAttribute('href').then(v=>base+v))).status(),200);
        const clientId=sqlDemo?'':await makeClient(page,id);
        await goto(page,admin('oferty',{nowa:1,zapytanie:id}));
        if (clientId) assert.equal(await by(page,'client_id').inputValue(),clientId);
        await by(page,'title').fill('Palisada z bramą przesuwną · Łomża');
        await by(page,'description').fill('Front posesji: przęsła stalowe, brama przesuwna i furtka.');
        await click(page,'Wczytaj pozycje i podgląd zgłoszenia');
        await page.locator('.af-gallery img').first().waitFor();
        await page.getByText('Pozycje zostały wczytane.',{exact:true}).waitFor();
        const list=page.locator('[data-variants]');
        assert.ok(await list.locator('.af-line-editor').count()>4);
        const signed=await editorApi(page,'oferty','import-catalog',{sku:'AF-SLUPEK-60',variant:'',group:'standard',tier:'retail'});
        assert.ok(signed.lines[0].name.includes('Słupek'));
        await by(page,'item_sku').fill('AF-SLUPEK-60');
        await click(page,'Dodaj produkt z katalogu');
        await page.getByText('Produkt został dodany.',{exact:true}).waitFor();
        const first=list.locator('.af-line-editor').first();
        await setLine(list,0,{description:'Zabezpieczenie antykorozyjne i dopasowanie na miejscu.'});
        await first.getByText('Wewnętrzne koszty netto za jednostkę',{exact:true}).click();
        await first.locator('[data-field="material"]').fill('110.00');
        await first.locator('[data-field="production"]').fill('42.10');
        await first.locator('[data-field="review_costs"]').uncheck();
        await click(page,'Skopiuj wariant');
        await list.locator('[data-field="name"]').first().fill('Premium');
        await list.locator('[data-field="scope"]').first().fill('Palisada, automatyka i kompleksowy montaż.');
        await setLine(list,0,{sale:'420.75'});
        await by(page,'policy.discount').fill('2');
        await by(page,'payments.advance.mode').selectOption('percent');
        await by(page,'payments.advance.value').fill('20');
        await by(page,'schedule.installation').fill('Po uzgodnieniu terminu');
        await by(page,'internal_notes').fill('TAJNY_KOSZT_TEST Źródło ceny zakupu');
        await by(page,'warranty').fill('NIEZATWIERDZONA_GWARANCJA');
        if (!sqlDemo) {
            await by(page,'visual_kind').selectOption('render');
            await by(page,'visual_file').setInputFiles(render);
            await click(page,'Dołącz wizualizację');
            await page.getByText('Wizualizacja została dołączona.',{exact:true}).waitFor();
            await by(page,'visual_kind').selectOption('photo');
            await by(page,'visual_file').setInputFiles(path.resolve('public/assets/real-palisada-murek-jasny-640.webp'));
            await click(page,'Dołącz wizualizację');
            await page.locator('.af-gallery img').nth(2).waitFor();
        }
        await click(page,'Przelicz wszystkie warianty');
        await page.getByText('Obliczenia są aktualne.',{exact:true}).waitFor();
        assert.equal(await page.locator('.af-result').count(),2);
        await shot(page,'03-kreator-oferty');
        await click(page,'Zapisz gotową wersję');
        await page.waitForURL(/modul=oferty&id=\d+/);
        const offerId=new URL(page.url()).searchParams.get('id');
        const offerUrl=admin('oferty',{id:offerId});
        await page.getByRole('heading',{name:/AF\/\d{4}\/\d+ · Palisada/}).waitFor();
        const archived=(await (await page.request.get(admin('oferty',{id:offerId,format:'json'}))).json()).variants.map(v=>v.gross);
        await shot(page,'04-rentownosc-i-wersje');
        const types=sqlDemo?['premium']:['standard','premium','simple','business','contractor','compare','detailed','rms','materials'];
        for (const type of types) {
            const file=await fetchFile(page,admin('oferty',{id:offerId,format:'pdf',szablon:type}),'Oferta-'+type+'.pdf','application/pdf');
            const text=docText(file);
            assert.match(text,/Strona 1 \/ \d+/);
            assert.match(text,/Łomża/);
            if (['standard','premium','simple','business','contractor','compare'].includes(type)) {
                assert.match(text,/Razem brutto/);
                assert.doesNotMatch(text,/TAJNY_KOSZT_TEST|NIEZATWIERDZONA_GWARANCJA|Zakup materiałów|Przewidywany zysk/);
            }
            if (type==='premium'&&!sqlDemo) assert.match(text,/Wizualizacja 2D|Elewacja ogrodzenia/);
        }
        await click(page,'Utwórz prywatny link');
        await page.locator('#af-private-link').waitFor();
        const share=route(await page.locator('#af-private-link').inputValue());
        const response=await goto(citizen,share);
        assert.match(response.headers()['x-robots-tag'],/noindex/);
        assert.match(response.headers()['cache-control'],/no-store/);
        assert.equal(response.headers()['referrer-policy'],'no-referrer');
        assert.equal(await citizen.locator('.af-option').count(),2);
        assert.doesNotMatch(await citizen.locator('body').innerText(),/TAJNY_KOSZT_TEST|NIEZATWIERDZONA_GWARANCJA|Narzut|Przewidywany zysk/);
        assert.equal((await citizen.request.get(base+share+'/pdf?szablon=rms')).status(),404);
        assert.equal((await citizen.request.get(base+share+'/plik/999999999')).status(),404);
        assert.equal((await citizen.request.post(base+share,{form:{reply:'interest',variant:'1',csrf:'brak'}})).status(),403);
        await shot(citizen,'05-oferta-online');
        await citizen.setViewportSize({width:390,height:844});
        await shot(citizen,'06-oferta-mobilna');
        assert.equal(await citizen.evaluate(()=>document.documentElement.scrollWidth),390);
        await by(citizen,'variant').selectOption('1');
        await by(citizen,'reply').selectOption('change');
        await by(citizen,'message').fill('Proszę o zmianę terminu i dodanie osłony.');
        await click(citizen,'Prześlij odpowiedź');
        await citizen.getByText('Twoja odpowiedź została zapisana.',{exact:true}).waitFor();
        await goto(page,offerUrl);
        await page.getByText('Proszę o zmianę terminu i dodanie osłony.',{exact:true}).waitFor();
        if (sqlDemo) {
            pass('Port podglądu: konfigurator, MariaDB, oferta z wariantami, PDF i odpowiedź klienta');
            return;
        }
        await page.locator('input[name=with_link]').check();
        await by(page,'document').selectOption('premium');
        await click(page,'Wyślij e-mail');
        await page.getByText('Wiadomość została wysłana.',{exact:true}).waitFor();
        page.once('dialog',dialog=>dialog.accept());
        await page.getByRole('button',{name:'Unieważnij',exact:true}).last().click();
        assert.equal((await citizen.request.get(base+share)).status(),404);
        await goto(page,admin('cenniki'));
        await postForm(page,admin('cenniki'),'rate-save-sales',{sku:'AF-SLUPEK-60',group:'standard',purchase:'43',retail:'123.45',
            wholesale:'95',contractor:'88',install:'33',labor:'22',approved:'1'});
        const frozen=(await (await page.request.get(admin('oferty',{id:offerId,format:'json'}))).json()).variants.map(v=>v.gross);
        assert.deepEqual(frozen,archived);
        await goto(page,admin('oferty',{id:offerId,edytuj:1}));
        const changed=await editorApi(page,'oferty','import-catalog',{sku:'AF-SLUPEK-60',variant:'',group:'standard',tier:'wholesale'});
        assert.equal(changed.lines[0].sale,'95.00');
        assert.equal(changed.lines[0].material,'43.00');
        const csv=await page.request.get(admin('klienci',{format:'csv'}));assert.equal(csv.status(),200);
        await by(page,'title').fill('Palisada z bramą przesuwną · korekta');
        await click(page,'Zapisz roboczą');
        await page.waitForURL(new RegExp('modul=oferty&id='+offerId+'$'));
        const history=await page.request.get(admin('oferty',{id:offerId,rewizja:1,format:'json'}));
        assert.deepEqual((await history.json()).variants.map(v=>v.gross),archived);
        pass('Zapytanie ze zdjęciem, CRM, katalog, warianty, dziewięć PDF, odpowiedź, cofnięcie linku i ceny historyczne');
        await rms(page);
        await production(page,'sliding','Brama przesuwna · rozkrój i koszt','Produkcja-bramy-przesuwnej.pdf');
        await shot(page,'08-produkcja-bramy');
        await production(page,'horizontal','Palisada pozioma · rozkrój i koszt','Produkcja-ogrodzenia-palisadowego.pdf');
        await shot(page,'09-produkcja-ogrodzenia');
        pass('RMS w trzech trybach oraz plany cięcia i PDF bramy i palisady');
        await goto(page,admin('dashboard'));
        await shot(page,'01-dashboard');
        await goto(page,admin('sprzedaz-ustawienia'));
        await shot(page,'10-historia-smtp');
        if (mailbox) {
            const files=await fs.readdir(mailbox);
            assert.ok(files.length>=4);
            const bodies=await Promise.all(files.map(name=>fs.readFile(path.join(mailbox,name),'utf8')));
            assert.ok(bodies.some(message=>message.includes('application/pdf')&&message.includes(testEmail)));
            assert.ok(bodies.filter(message=>message.includes('powiadomienia@example.test')).length>=2);
        }
        pass('SMTP lokalny, test połączenia, testowa wysyłka, PDF i powiadomienia');
    } finally { await browser.close(); }
}
full().catch(error=>{console.error(error);process.exitCode=1;});
