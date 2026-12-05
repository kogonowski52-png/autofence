/* Run against a staging installation with migration 1005 and demo catalog enabled. */
const assert=require('node:assert/strict');
const fs=require('node:fs/promises');
const path=require('node:path');
const {execFileSync}=require('node:child_process');
const {chromium}=require(process.env.AF_PLAYWRIGHT||'playwright-core');
const base=process.env.AF_URL||'http://127.0.0.1:3002';
const output=process.env.AF_OUTPUT||'/tmp/autofence-1005-browser';
const adminFile=process.env.AF_ADMIN_JSON;
const onlyEvidence=process.env.AF_EVIDENCE_ONLY==='1';
const viewport={width:1510,height:1040};
const launch={executablePath:process.env.AF_CHROMIUM||'/usr/bin/chromium',args:['--no-sandbox','--enable-unsafe-swiftshader','--use-angle=swiftshader']};
const q=s=>new URLSearchParams(s).toString();
const api=(page,route)=>page.request.get(base+route);
async function go(page,route){const response=await page.goto(base+route);assert.equal(response.status(),200,route);return response;}
async function shot(page,name,selector='main'){
    const locator=page.locator(selector),rect=await locator.boundingBox();
    const originals=page.viewportSize();
    if(rect?.height+100>originals.height)await page.setViewportSize({...originals,height:Math.round(rect.height)+180});
    await locator.evaluate(async node=>{
        for(const img of node.querySelectorAll('img[src]'))img.loading='eager';
        await document.fonts.ready;
        await Promise.all([...node.querySelectorAll('img[src]')].map(img=>img.decode().catch(()=>{})));
        window.scrollTo(0,Math.max(0,node.getBoundingClientRect().top+window.scrollY-80));
    });
    await locator.screenshot({path:path.join(output,name+'.png'),animations:'disabled',scale:'css',timeout:45000});
    await page.setViewportSize(originals);
}
async function saved(page,selector,name){
    const received=page.waitForEvent('download');await page.locator(selector).click();const download=await received;
    const file=path.join(output,name);await download.saveAs(file);assert.equal(await download.failure(),null);return file;
}
function pass(name){console.log('OK',name);}

async function checkCatalog(page){
    await go(page,'/katalog');
    assert.equal(await page.locator('.catalog-card').count(),12);
    const first=page.locator('.catalog-card').first();
    await first.locator('[data-favorite]').click();assert.equal(await first.locator('[data-favorite]').getAttribute('aria-pressed'),'true');
    await page.locator('[data-show-favorites]').click();assert.equal(await page.locator('#sales-dialog').isVisible(),true);
    await page.locator('#sales-dialog h3').filter({hasText:'Grzebień'}).waitFor();
    await page.locator('[data-close-sales]').click();
    await first.locator('[data-quick-view]').click();
    await page.locator('#sales-dialog a').filter({hasText:'Pełna karta produktu'}).waitFor();
    await page.locator('[data-close-sales]').click();
    for(let i=0;i<4;i++)await page.locator('[data-compare]').nth(i).check();
    await page.locator('[data-compare]').nth(4).click();
    assert.equal(await page.locator('[data-compare]:checked').count(),4);
    await shot(page,'01-katalog');
    await go(page,'/porownywarka');
    await page.locator('.comparison-table').waitFor();
    assert.equal(await page.locator('.comparison-table thead th').count(),5);
    const all=await page.locator('.comparison-table tbody tr').count();
    await page.locator('#compare-hide-same').check();await page.waitForFunction(count=>document.querySelectorAll('.comparison-table tbody tr').length<=count,all);
    await shot(page,'03-porownywarka');
    await go(page,'/katalog');
    const search=page.locator('#catalog-query');await search.fill('grzebień');
    await page.locator('#catalog-suggestions a').first().waitFor();
    await search.press('Enter');await page.waitForURL(/q=grzeb/);
    assert.ok(await page.locator('.catalog-card').count()>=8);
    await go(page,'/katalog?kategoria=panelowe-3d&ral=9005&wysokosc=1500');
    assert.equal(await page.locator('.catalog-card').count(),2);
    await go(page,'/katalog?sort=price-asc');
    const raw=await page.locator('.catalog-card-price strong').allTextContents();
    const prices=raw.map(text=>Number(text.replace(/[^\d,]/g,'').replace(',','.'))).filter(amount=>amount>0);
    assert.ok(prices.length>3);assert.deepEqual(prices,[...prices].sort((a,b)=>a-b));
    await go(page,'/katalog?strona=2&widok=lista');assert.equal(await page.locator('.catalog-list .catalog-card').count(),12);
    pass('Katalog, podpowiedzi, wariantowe filtry, sortowanie, paginacja, lista, szybki podgląd, ulubione i porównywarka');
}

async function checkProductAndCart(page){
    await go(page,'/katalog/grzebieniowe/grzebien-premium');
    await page.getByRole('link',{name:'RAL 9005 · czarny',exact:true}).click();
    await page.waitForURL(/wariant=AF-GRZEBIEN-PREMIUM-V1/);
    assert.match(await page.locator('.product-technical').innerText(),/RAL 9005/);
    await page.locator('.product-main-image').click();assert.equal(await page.locator('.catalog-zoom-image').isVisible(),true);
    await page.locator('[data-close-sales]').click();
    await shot(page,'02-karta-produktu');
    await page.locator('.product-sales [data-add-product]').click();
    await go(page,'/katalog/slupki/slupek-60');await page.locator('.product-sales [data-add-product]').click();
    await go(page,'/koszyk-wyceny?zestaw=AF-ZESTAW-MONITORING4');
    await page.locator('.basket-row').nth(4).waitFor();
    assert.match(await page.locator('#basket-pending').innerText(),/4/);
    await page.locator('.basket-row').filter({hasText:'Słupek stalowy'}).locator('input[type=number]').fill('2');
    await page.locator('.basket-row').filter({hasText:'Słupek stalowy'}).locator('input[type=number]').press('Tab');
    await page.waitForFunction(()=>JSON.parse(document.querySelector('#basket-quote-data').value).items.some(item=>item.sku==='AF-SLUPEK-60'&&item.qty==='2'));
    await page.locator('#basket-distance').fill('12');await page.locator('#basket-distance').press('Tab');
    await page.locator('#basket-discount').selectOption('3');
    await page.waitForFunction(()=>document.querySelector('#basket-totals').innerText.includes('Rabat'));
    const data=JSON.parse(await page.locator('#basket-quote-data').inputValue());
    const response=await page.request.post(base+'/api/koszyk',{data});
    const verified=await response.json();
    assert.equal(verified.transport,3720);assert.equal(verified.materials,11600);assert.equal(verified.rebate,348);
    assert.equal(verified.total,18416);assert.equal(verified.pending,4);
    const file=await saved(page,'#basket-pdf','koszyk.pdf');
    const text=execFileSync('pdftotext',['-layout',file,'-'],{encoding:'utf8'});
    assert.match(text,/184,16\s*zł/);assert.match(text,/Wycena indywidualna/);
    await page.reload();await page.locator('.basket-row').nth(4).waitFor();
    await shot(page,'04-koszyk');
    if(adminFile&&!onlyEvidence){
        await page.locator('#basket-transfer').click();await page.waitForURL('**/wycena');
        assert.match(await page.locator('main').innerText(),/184,16/);
        await page.getByLabel('Imię i nazwisko').fill('Test katalogu AutoFence');
        await page.getByLabel('Adres e-mail').fill('katalog1005@example.test');
        await page.getByLabel('Miejscowość lub kod pocztowy').fill('Łomża');
        await page.getByRole('checkbox',{name:/Potwierdzam/}).check();
        await page.waitForTimeout(2130);
        await page.getByRole('button',{name:'Wyślij zapytanie'}).click();
        await page.waitForURL('**/wycena?wyslano=1');
        await fs.writeFile(path.join(output,'receipt.json'),JSON.stringify({reference:await page.locator('.confirmation strong').textContent(),total:verified.total}));
    }
    pass('Karta, wybór wariantu, zdjęcia, koszyk 4 kamer, edycja ilości, rabat, transport, PDF i formularz');
}

async function checkTools(page){
    for(const model of ['standard','premium','filigran','rytm','glebia','miejski','monolit','rezydencja']){
        const response=await api(page,'/api/konfigurator?'+q({type:'grzebieniowe',model,length:'16',sliding:400,wicket:1}));
        assert.equal(response.status(),200,model);
        const data=await response.json();
        assert.ok(data.model3d.runs.every(run=>run.style.style==='comb'));
        assert.match(data.scene,/data-comb-profile/);assert.ok(data.costs.items.some(item=>item.label.startsWith('Profile grzebieniowe')));
        assert.equal(data.costs.net,data.costs.items.reduce((sum,line)=>sum+line.amount,0));
    }
    for(const type of ['panelowe-2d','panelowe-3d','palisadowe-poziome','palisadowe-pionowe','zaluzjowe','betonowe','joniec','frontowe']){
        const r=await api(page,'/api/konfigurator?'+q({type,length:'16',advanced:'1',swing:350}));assert.equal(r.status(),200,type);
        assert.ok((await r.json()).costs.total>0);
    }
    const j=await api(page,'/api/konfigurator?type=joniec&j_infill=comb&length=16&sliding=400');assert.equal(j.status(),200);
    assert.equal((await j.json()).model3d.runs[0].joniec.gate.style,'comb');
    await go(page,'/konfigurator?type=grzebieniowe&model=premium&sliding=400&wicket=1');
    await shot(page,'05-grzebien-2d','#podglad-konfiguratora');
    await page.locator('#show-3d').click();await page.locator('#fence-webgl canvas').waitFor();
    const canvas=page.locator('#fence-webgl canvas'),closed=await canvas.evaluate(node=>node.toDataURL());
    await page.locator('#gate-motion').click();
    await page.waitForFunction(image=>document.querySelector('#fence-webgl canvas').toDataURL()!==image,closed);
    await shot(page,'06-grzebien-3d','#podglad-konfiguratora');
    await page.locator('#studio-add-basket').click();assert.match(await page.locator('#document-status').innerText(),/Zapisano/);
    await go(page,'/planer-ogrodzenia?produkt=AF-GRZEBIEN-PREMIUM');
    await page.locator('#planner-catalog-edge').selectOption('1');await page.locator('#planner-apply-catalog').click();
    await page.waitForFunction(()=>!document.querySelector('#planner-transfer').disabled);
    const project=JSON.parse(await page.locator('#planner-transfer-data').inputValue());
    assert.equal(project.edges[1].type,'grzebieniowe');assert.equal(project.edges[1].catalog_ref.sku,'AF-GRZEBIEN-PREMIUM');
    await shot(page,'07-produkt-na-boku-dzialki','#planner-viewport');
    await page.locator('#planner-add-basket').click();assert.match(await page.locator('#planner-action-message').innerText(),/Zapisano/);
    const designPdf=await saved(page,'#planner-project-pdf','planer.pdf');
    assert.match(execFileSync('pdftotext',[designPdf,'-'],{encoding:'utf8'}),/Grzebieniowe/);
    const allKits=await page.request.get(base+'/katalog/zestawy');assert.equal(allKits.status(),200);
    assert.match(await allKits.text(),/Produkty <span>20/);
    const kit=await go(page,'/konfigurator?type=panelowe-3d&length=100&labor=1');assert.equal(kit.status(),200);
    assert.equal(await page.locator('#fence-length').inputValue(),'100.00');
    pass('Osiem wariantów grzebienia, JONIEC, dotychczasowe rodziny, 3D i ruch, przypisanie do boku, PDF oraz zapis planów w koszyku');
}

const adminLink=(module,extra='')=>'/administracja?modul='+module+extra;
async function submitAdmin(page,selector,button){
    const btn=page.locator(selector).getByRole('button',{name:button,exact:true});
    const received=page.waitForResponse(r=>r.request().method()==='POST'&&r.url().includes('/administracja'));
    await btn.click();
    const response=await received;
    assert.equal(response.status(),303,await response.text().catch(()=>''));
    await page.locator('.admin-module .notice').first().waitFor();
    assert.equal(await page.locator('.admin-module .notice-error').count(),0);
}
async function adminLogin(page){
    await go(page,'/administracja');
    const login=JSON.parse(await fs.readFile(adminFile,'utf8'));
    await page.getByLabel('E-mail',{exact:true}).fill(login.email);
    await page.getByLabel('Hasło',{exact:true}).fill(login.password);
    await page.getByRole('button',{name:'Zaloguj'}).click();
    await page.locator('.admin-sidebar,.af-nav').waitFor();
}
async function checkAdmin(page){
    await adminLogin(page);
    await shot(page,'09-panel-administracyjny');
    if(onlyEvidence)return;
    await go(page,adminLink('galerie'));
    await page.locator('input[name=photo]').setInputFiles(path.resolve('public/assets/product-slat-320.webp'));
    await page.locator('input[name=alt_text]').first().fill('Zdjęcie testowe przęsła');
    await submitAdmin(page,'form[enctype="multipart/form-data"]','Wgraj zdjęcie');
    const img=await page.locator('.admin-media-grid img').first().getAttribute('src');
    assert.match(img,/\/media\/[a-f0-9]{32}\/miniatura/);
    const media=await api(page,img);assert.equal(media.status(),200);assert.match(media.headers()['content-type'],/^image\//);
    await shot(page,'10-biblioteka-mediow');
    const key='QA-1005-WIDTH';
    await go(page,adminLink('produkty','&nowy=1'));
    const form=page.locator('#edytor');
    await form.locator('[name=sku]').fill(key);
    await form.locator('[name=slug]').fill('test-1005-szerokosc');
    await form.locator('[name=name]').fill('QA przęsło grzebieniowe');
    await form.locator('[name=intro]').fill('Pozycja testowa do sprawdzenia geometrii i cennika.');
    await form.locator('[name=description]').fill('Test zapisu technicznego produktu.');
    await form.locator('[name=category]').selectOption('grzebieniowe');
    await form.locator('[name=status]').selectOption('published');
    await form.locator('[name=price_net]').fill('125.50');
    await form.locator('[name=labor_net]').fill('40');
    await form.locator('[name=approved]').check();
    await form.locator('[name=unit]').selectOption('m');
    await form.locator('[name=gallery]').fill(img.replace('/miniatura',''));
    await form.locator('[name=tool]').selectOption('studio');await form.locator('[name=kind]').selectOption('fence');
    await form.locator('details summary').click();await form.locator('[name="params[type]"]').selectOption('grzebieniowe');
    await form.locator('[name="params[c_w]"]').fill('55');
    await submitAdmin(page,'#edytor','Zapisz produkt');
    let r=await api(page,'/api/konfigurator?produkt='+key+'&length=16');let current=await r.json();
    assert.equal(r.status(),200);assert.equal(current.fields.c_w,55);
    assert.equal(current.costs.items.find(item=>item.label==='QA przęsło grzebieniowe').price,12550);
    await go(page,adminLink('warianty','&produkt='+key));
    const variant=page.locator('#wariant-edytor');
    await variant.locator('[name=sku]').fill(key+'-V1');await variant.locator('[name=label]').fill('Szerszy profil QA');
    await variant.locator('[name=price_net]').fill('158.75');await variant.locator('[name="params[c_w]"]').fill('74');
    await submitAdmin(page,'#wariant-edytor','Zapisz wariant');
    current=await (await api(page,'/api/konfigurator?produkt='+key+'&wariant='+key+'-V1&length=16')).json();
    assert.equal(current.fields.c_w,74);assert.ok(current.costs.items.some(item=>item.price===15875));
    const sitemap=await api(page,'/sitemap.xml');
    assert.equal(sitemap.status(),404);
    assert.match(sitemap.headers()['x-robots-tag'],/noindex/);
    const approvedProduct=await api(page,'/katalog/grzebieniowe/test-1005-szerokosc');
    assert.equal(approvedProduct.status(),200);
    assert.match(approvedProduct.headers()['x-robots-tag'],/noindex/);
    await go(page,adminLink('ceny'));
    const rate=page.locator('form').filter({has:page.locator('#admin-rate-key')});
    await rate.locator('#admin-rate-key').selectOption('design_rates.transport');
    const before=await rate.locator('[name=amount]').inputValue();
    await rate.locator('[name=amount]').fill('4.44');await submitAdmin(page,'form:has(#admin-rate-key)','Zapisz stawkę');
    assert.equal((await (await page.request.post(base+'/api/koszyk',{data:{items:[{kind:'product',sku:'AF-SLUPEK-60',qty:'1'}],distance:'10'}})).json()).transport,4440);
    await rate.locator('#admin-rate-key').selectOption('design_rates.transport');await rate.locator('[name=amount]').fill(before);
    await submitAdmin(page,'form:has(#admin-rate-key)','Zapisz stawkę');
    await go(page,adminLink('import'));
    const exported=await saved(page,'a[href*="export=1"]','katalog.csv');
    const csv=await fs.readFile(exported,'utf8');
    const headers=csv.split('\n')[0].replace(/^\uFEFF/,'').trim();
    const columns=headers.split(';');
    const make=values=>columns.map(name=>'"'+String(values[name]??'').replaceAll('"','""')+'"').join(';');
    const row={record:'product',sku:'QA-CSV-1005',slug:'test-csv-1005',category:'akcesoria',brand:'autofence',name:'Test importu CSV',status:'demo',intro:'Pozycja dodana przez import CSV.',unit:'szt.',price_net:'41.20',spec:'{}',gallery:'[]'};
    const input=path.join(output,'import.csv');
    await fs.writeFile(input,headers+'\n'+make(row)+'\n'+make(row)+'\n'+make({...row,sku:'QA-CSV-KOPIA',name:'Zajęty slug'})+'\n');
    await page.locator('input[name=csv]').setInputFiles(input);
    await submitAdmin(page,'form[enctype="multipart/form-data"]','Sprawdź plik przed importem');
    assert.match(await page.locator('.admin-module').innerText(),/Powtórzony kod SKU/);
    await submitAdmin(page,'form:has(button:has-text("Zapisz następną partię"))','Zapisz następną partię (do 25 wierszy)');
    assert.match(await page.locator('.admin-module').innerText(),/zapisane 1|Odrzucone pozycje: 2/);
    assert.equal((await api(page,'/katalog/akcesoria/test-csv-1005')).status(),200);
    await shot(page,'11-import-csv');
    pass('Logowanie i panel, upload, produkt, wariant, ceny w kalkulacji, sitemap, CSV, duplikaty i zapis partii');
}

(async()=>{
    await fs.mkdir(output,{recursive:true});
    const b=await chromium.launch(launch);
    try{
        const page=await b.newPage({viewport,reducedMotion:'reduce'}),errors=[];
        page.on('pageerror',err=>errors.push(err.message));
        await checkCatalog(page);await checkProductAndCart(page);await checkTools(page);
        const mobile=await b.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true,deviceScaleFactor:1,reducedMotion:'reduce'});
        await go(mobile,'/katalog/grzebieniowe');await mobile.locator('.catalog-card img').first().waitFor();
        assert.equal(await mobile.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
        await shot(mobile,'08-katalog-mobilny');await mobile.close();
        if(adminFile)await checkAdmin(await b.newPage({viewport,reducedMotion:'reduce'}));
        assert.deepEqual(errors,[]);
        pass('Mobilny katalog bez przewijania poziomego i brak błędów JavaScript');
    }finally{await b.close();}
})().catch(err=>{console.error(err);process.exit(1);});
