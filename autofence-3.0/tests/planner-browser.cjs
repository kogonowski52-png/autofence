/*
 * Browser and integration checks. Run against a staging URL backed by a test database.
 * Playwright and Chromium are development dependencies only.
 */
const assert=require('node:assert/strict');
const fs=require('node:fs/promises');
const {execFileSync}=require('node:child_process');
const path=require('node:path');
const {chromium}=require(process.env.AF_PLAYWRIGHT||'playwright-core');

const base=process.env.AF_URL||'http://127.0.0.1:3002';
const output=process.env.AF_OUTPUT||'/tmp/autofence-browser-tests';
const planner='/planer-ogrodzenia';
const normalize=s=>s.replace(/\s/gu,'');
const formatted=cents=>normalize(new Intl.NumberFormat('pl-PL',{style:'currency',currency:'PLN'}).format(cents/100));
const chromiumOptions={executablePath:process.env.AF_CHROMIUM||'/usr/bin/chromium',
    args:['--no-sandbox','--enable-unsafe-swiftshader','--use-angle=swiftshader']};
let count=0;
function passed(message){console.log('OK',++count,message);}
function checkMoney(read,expected){assert.ok(normalize(read).includes(formatted(expected)),`Wartość ${formatted(expected)} w ${read}`);}

async function go(page,route){
    const response=await page.goto(base+route);
    assert.equal(response.status(),200,route);
    return response;
}
async function ready(page,text) {
    await page.waitForFunction(()=>document.querySelector('#planner-status')?.textContent.includes('orientacyjny'));
    if(text)assert.ok((await page.locator('#planner-metrics').innerText()).includes(text));
}
async function change(page,id,value) {
    await page.locator(id).fill(String(value));
    await page.locator(id).press('Tab');
}
async function chooseTemplate(page,type,width,depth) {
    await page.locator('#planner-shape').selectOption(type);
    if(type!=='blank')await page.locator('#planner-shape-w').fill(String(width));
    if(!['square','line','blank'].includes(type))await page.locator('#planner-shape-d').fill(String(depth));
    await page.locator('#planner-template').click();
    if(type!=='blank')await ready(page);
}
async function toPixel(page,coords) {
    return await page.locator('#planner-canvas').evaluate((svg,[x,y])=>{
        const position=new DOMPoint(x,y).matrixTransform(svg.getScreenCTM());
        return [position.x,position.y];
    },coords);
}
async function pointerClick(page,point){
    await page.mouse.click(...await toPixel(page,point));
}
async function grab(page,initial,final){
    await page.mouse.move(...await toPixel(page,initial));
    await page.mouse.down();
    await page.mouse.move(...await toPixel(page,final),{steps:5});
    await page.mouse.up();
}
async function save(page,id,file) {
    const event=page.waitForEvent('download',{timeout:30000});
    await page.locator(id).click();
    const download=await event;
    assert.equal(await download.failure(),null);
    const target=path.join(output,file);
    await download.saveAs(target);
    return target;
}
async function openSection(page,selector){
    const section=page.locator(selector);
    if(!await section.evaluate(el=>el.open))await section.locator(':scope > summary').click();
}
async function picture(page,name,selector=null){
    if(!process.env.AF_SCREENSHOTS)return;
    const target=path.join(process.env.AF_SCREENSHOTS,name+'.png');
    await page.evaluate(async()=>{
        document.activeElement?.blur();window.scrollTo(0,0);
        await document.fonts.ready;
    });
    if(selector)await page.locator(selector).screenshot({path:target});
    else await page.screenshot({path:target,fullPage:true,animations:'disabled'});
}
const expectedClientErrors=[];
function monitor(page){page.on('pageerror',error=>expectedClientErrors.push(error.message));}

(async()=>{
    await fs.mkdir(output,{recursive:true});
    const browser=await chromium.launch(chromiumOptions);
    try {
        const page=await browser.newPage({viewport:{width:1510,height:1000},reducedMotion:'reduce'});
        monitor(page);
        const planRequest=project=>page.request.post(base+'/api/planer',{data:project});
        await go(page,'/');
        assert.equal(await page.locator('.planner-promo a').getAttribute('href'),planner);
        const promoImage = page.locator('.planner-promo-image img');
        await promoImage.scrollIntoViewIfNeeded();
        await page.waitForFunction(()=>document.querySelector('.planner-promo-image img')?.naturalWidth > 0);
        await page.locator('.planner-promo a').click();
        await ready(page,'600 m²');
        assert.equal(await page.locator('h1').innerText(),'AutoFence Smart Property Planner');
        assert.ok((await page.locator('link[rel=canonical]').getAttribute('href')).endsWith(planner));
        assert.ok(await page.locator('#planner-canvas [data-hit=point]').count()===4);
        await picture(page,'01-planer-2d');
        passed('Strona główna, autentyczne zdjęcie, wejście do planera, SSR i geometria startowa');

        await page.locator('#planner-mode-3d').click();
        const canvas=page.locator('#planner-webgl canvas');
        await canvas.waitFor();
        assert.equal(await page.locator('#planner-canvas').isVisible(),false);
        await page.locator('#planner-camera').selectOption('perspective');
        await page.locator('#planner-dimensions').check();
        await picture(page,'02-planer-3d');
        await page.locator('#planner-camera').selectOption('detail');
        await page.locator('#planner-dimensions').uncheck();
        await picture(page,'03-detal-3d','#planner-viewport');
        passed('Rzut i render 3D zajmują tę samą przestrzeń roboczą');

        await page.locator('#planner-edge-select').selectOption('0');
        await page.locator('#planner-camera').selectOption('detail');
        const image=()=>canvas.evaluate(el=>el.toDataURL());
        const baseline=await image();
        const gates=await page.locator('#planner-motion option').evaluateAll(options=>options.slice(1).map(o=>o.value));
        assert.equal(gates.length,2);
        await page.locator('#planner-motion').selectOption(gates[0]);
        await page.locator('#planner-toggle-gate').click();
        await page.waitForFunction(before=>document.querySelector('#planner-webgl canvas').toDataURL()!==before,baseline);
        await page.locator('#planner-motion').selectOption(gates[1]);
        const withFirst=await image();
        await page.locator('#planner-toggle-gate').click();
        await page.waitForFunction(before=>document.querySelector('#planner-webgl canvas').toDataURL()!==before,withFirst);
        for(const view of ['top','street','yard','side','perspective']){
            const before=await image();
            await page.locator('#planner-camera').selectOption(view);
            await page.waitForFunction(last=>document.querySelector('#planner-webgl canvas').toDataURL()!==last,before);
        }
        for(const quality of ['low','medium','high','auto']){
            await page.locator('#planner-quality').selectOption(quality);
            const effective=await canvas.getAttribute('data-quality');
            if(quality==='auto')assert.ok(['high','medium'].includes(effective));
            else assert.equal(effective,quality);
        }
        await page.locator('#planner-environment').uncheck();
        await page.locator('#planner-environment').check();
        await page.locator('#planner-fullscreen').click();
        await page.locator('#planner-exit-full').waitFor();
        await page.locator('#planner-exit-full').click();
        await page.locator('#planner-mode-2d').click();
        assert.equal(await canvas.isVisible(),false);
        passed('Niezależna animacja dwóch otworów, kamery, wymiary, otoczenie, 4 ustawienia jakości i pełny ekran');

        for(const [type,points] of [['square',4],['l',6],['u',8],['trapezoid',4],['irregular',6],['line',2],['rectangle',4]]){
            await chooseTemplate(page,type,20,30);
            assert.equal(await page.locator('#planner-canvas [data-hit=point]').count(),points,type);
        }
        passed('Siedem szablonów geometrycznych z wymiarami użytkownika');

        await chooseTemplate(page,'blank');
        await page.locator('#planner-canvas').scrollIntoViewIfNeeded();
        for(const point of [[0,0],[900,0],[900,800],[0,800],[0,0]])await pointerClick(page,point);
        await ready(page,'72 m²');
        assert.equal(await page.locator('#planner-close').textContent(),'Otwórz obwód');
        await grab(page,[900,800],[1000,800]);
        await ready(page,'76 m²');
        await page.locator('#planner-undo').click();
        await ready(page,'72 m²');
        await page.locator('#planner-redo').click();
        await ready(page,'76 m²');
        await page.locator('#planner-close').click();
        await ready(page,'Otwarty przebieg');
        await page.locator('#planner-close').click();
        await ready(page,'76 m²');
        passed('Rysowanie własne, przyciągnięcie narożnika, przesuwanie, otwieranie obwodu, cofanie i ponawianie');

        await chooseTemplate(page,'line',100);
        await change(page,'#planner-edge-length',500);
        await ready(page,'500 m');
        await change(page,'#planner-edge-angle',10);
        await ready(page,'500 m');
        await page.locator('#planner-mode-3d').click();
        await canvas.waitFor();
        await page.locator('#planner-mode-2d').click();
        await page.locator('#planner-delete-selection').click();
        await ready(page,'500 m');
        assert.match(await page.locator('#planner-side-rows').innerText(),/Bez ogrodzenia/);
        await page.locator('#planner-undo').click();
        await ready(page,'500 m');
        passed('Parametryczna edycja długości i kąta, model 500 m, usuwanie i przywracanie ogrodzenia');

        await chooseTemplate(page,'square',20);
        for(const [i,type] of ['palisadowe-poziome','panelowe-3d','betonowe','joniec'].entries()){
            await page.locator('#planner-edge-select').selectOption(String(i));
            await page.locator('[data-side=type]').selectOption(type);
            await page.locator('[data-side=model]').selectOption('premium');
            await ready(page);
        }
        assert.equal(await page.locator('#planner-side-rows tr').count(),4);
        assert.match(await page.locator('#planner-side-rows').innerText(),/Palisada pozioma/);
        assert.match(await page.locator('#planner-side-rows').innerText(),/ROMA Horizon/);
        await page.locator('#planner-edge-select').selectOption('0');
        await page.locator('[data-ral="6005"]').click();
        await page.locator('[data-side=post]').selectOption('80');
        await page.locator('[data-side=module]').selectOption('200');
        await page.locator('[data-side=foundation]').selectOption('stone');
        await page.locator('[data-side=ground]').selectOption('slope');
        await page.locator('#planner-copy-side').click();
        await page.locator('#planner-edge-select').selectOption('1');
        await page.locator('#planner-paste-side').click();
        assert.equal(await page.locator('[data-side=type]').inputValue(),'palisadowe-poziome');
        await page.locator('#planner-apply-all').click();
        await ready(page);
        assert.equal((await page.locator('#planner-side-rows').innerText()).match(/Palisada pozioma/g).length,4);
        passed('Cztery technologie, zmiany RAL, podmurówki, modułu, terenu i kopiowanie parametrów');

        await page.locator('#planner-edge-select').selectOption('0');
        await page.locator('[data-add-opening=sliding]').click();
        await change(page,'#planner-opening-offset',3);
        await page.locator('#planner-opening-direction').selectOption('right');
        await page.locator('#planner-opening-motor').selectOption('standard');
        await ready(page,'76 m');
        await page.locator('#planner-canvas').scrollIntoViewIfNeeded();
        await grab(page,[500,0],[550,0]);
        await ready(page,'76 m');
        assert.equal(Number(await page.locator('#planner-opening-offset').inputValue()),3.5);
        await page.locator('button[data-add-opening=wicket]').click();
        const position=await page.locator('#planner-opening-offset').inputValue();
        await change(page,'#planner-opening-offset',4);
        assert.match(await page.locator('#planner-error').textContent(),/nachodzą/);
        assert.equal(await page.locator('#planner-opening-offset').inputValue(),position);
        await page.locator('#planner-equipment-type').selectOption('lighting');
        await page.locator('#planner-add-equipment').click();
        await ready(page);
        assert.match(await page.locator('#planner-material-rows').textContent(),/Oświetlenie/);
        passed('Bramy, furtki, przenoszenie myszką, blokada kolizji otworów i dodawanie wyposażenia');

        const priorTotal=await page.locator('#planner-total strong').textContent();
        await openSection(page,'.planner-pane details:has(#planner-object-type)');
        await page.locator('#planner-object-type').selectOption('garage');
        await page.locator('#planner-add-object').click();
        await change(page,'[data-object=rotation]',27);
        await change(page,'[data-object=width]',5.2);
        await ready(page);
        assert.equal(await page.locator('#planner-canvas [data-hit=object]').count(),1);
        assert.equal(await page.locator('#planner-total strong').textContent(),priorTotal);
        await page.locator('#planner-variants').click();
        await page.locator('#planner-variant-results').waitFor();
        assert.equal(await page.locator('#planner-variant-results > div').count(),5);
        passed('Obroty i wymiary obiektu bez dopłaty, porównanie pięciu wariantów po stronie PHP');

        await change(page,'#planner-name','Projekt próbny z danymi prywatnymi');
        await change(page,'#planner-distance',12.5);
        await ready(page);
        await openSection(page,'.planner-pane details:has(#planner-library)');
        await page.locator('#planner-save-local').click();
        await page.locator('#planner-duplicate').click();
        await ready(page);
        assert.match(await page.locator('#planner-name').inputValue(),/kopia/);
        const copyId=await page.locator('#planner-library').inputValue();
        await page.reload();
        await ready(page);
        assert.match(await page.locator('#planner-name').inputValue(),/kopia/);
        await openSection(page,'.planner-pane details:has(#planner-library)');
        const values=await page.locator('#planner-library option').evaluateAll(nodes=>nodes.slice(1).map(node=>node.value));
        assert.ok(values.includes(copyId));
        await page.locator('#planner-library').selectOption(values.find(value=>value!==copyId));
        await page.locator('#planner-load-local').click();
        await ready(page);
        assert.equal(await page.locator('#planner-name').inputValue(),'Projekt próbny z danymi prywatnymi');
        await page.locator('#planner-restore').click();
        await ready(page);
        passed('Automatyczny zapis, odczyt po odświeżeniu, biblioteka i duplikat');

        const jsonPath=await save(page,'#planner-export-json','projekt.json');
        const project=JSON.parse(await fs.readFile(jsonPath,'utf8'));
        assert.equal(project.version,1);
        assert.equal(project.objects[0].rotation,27);
        await page.locator('#planner-clear').click();
        assert.equal(await page.locator('#planner-canvas [data-hit=point]').count(),0);
        await page.locator('#planner-import').setInputFiles(jsonPath);
        await ready(page);
        const response=await planRequest(project);
        assert.equal(response.status(),200);
        const quote=await response.json();
        assert.deepEqual(quote.project,project);
        checkMoney(await page.locator('#planner-total strong').textContent(),quote.total);
        passed('Reset, eksport i import JSON oraz zgodność wartości z API');

        const csv=await save(page,'#planner-export-csv','materialy.csv');
        assert.match(await fs.readFile(csv,'utf8'),new RegExp((quote.total/100).toFixed(2).replace('.','\\.')));
        const file2d=await save(page,'#planner-export-2d','rzut-2d.png');
        const file3d=await save(page,'#planner-export-3d','model-3d.png');
        for(const file of [file2d,file3d]){
            const png=await fs.readFile(file);
            assert.equal(png.toString('hex',0,8),'89504e470d0a1a0a');
            assert.ok(png.length>10000);
        }
        const costPdf=await save(page,'#planner-cost-pdf','autofence-kosztorys-dzialki.pdf');
        const fullPdf=await save(page,'#planner-project-pdf','autofence-projekt-dzialki.pdf');
        for(const pdf of [costPdf,fullPdf]){
            const content=execFileSync('pdftotext',['-layout',pdf,'-'],{encoding:'utf8'});
            for(const cents of [quote.net,quote.vat,quote.total])checkMoney(content,cents);
            assert.ok(content.includes('Zestawienie materiałów i robocizny'));
        }
        const pdfImages=execFileSync('pdfimages',['-list',fullPdf],{encoding:'utf8'});
        assert.ok(pdfImages.split(/\r?\n/).filter(line=>/\simage\s/.test(line)).length>=2);
        passed('Eksport CSV, 2 pliki PNG oraz 2 dokumenty PDF z kontrolą sum i obrazów');

        await page.locator('#planner-share').click();
        await page.locator('#planner-share-link').waitFor();
        const url=await page.locator('#planner-share-link').inputValue();
        assert.match(url,/\?projekt=[a-f0-9]{48}$/);
        assert.ok(!url.includes(project.name));
        const other=await browser.newPage();
        monitor(other);
        const share=await other.goto(url);
        assert.equal(share.status(),200);
        assert.match(share.headers()['x-robots-tag'],/noindex, nofollow, noarchive, nosnippet/);
        assert.equal(share.headers()['referrer-policy'],'no-referrer');
        assert.match(share.headers()['cache-control'],/\bno-store\b/);
        await ready(other);
        assert.equal(await other.locator('#planner-name').inputValue(),'Udostępniony projekt');
        checkMoney(await other.locator('#planner-total strong').textContent(),quote.total);
        await other.close();
        assert.equal((await page.request.get(base+planner+'?projekt=unknown')).status(),404);
        passed('Bezpieczny link MySQL działa w nowej sesji i nie ujawnia nazwy ani kontaktu');

        const overlap=structuredClone(project);
        overlap.edges[0].openings[1].offset=overlap.edges[0].openings[0].offset;
        assert.equal((await planRequest(overlap)).status(),422);
        assert.equal((await page.request.get(base+'/api/planer')).status(),405);
        assert.equal((await page.request.post(base+'/api/planer',{data:'invalid'})).status(),415);
        passed('Walidacja HTTP metod, formatów i nakładających się otworów');

        await page.locator('#planner-transfer').click();
        await page.waitForURL('**/wycena');
        const form=page.locator('.quote-form');
        const sent=JSON.parse(await page.locator('input[name=planner_project]').inputValue());
        assert.deepEqual(sent,project);
        checkMoney(await page.locator('main').innerText(),quote.total);
        await picture(page,'05-formularz-z-projektem');
        if(process.env.AF_SEND_TEST_QUOTE==='1'){
            await page.getByLabel('Imię i nazwisko').fill('Test planera AutoFence');
            await page.getByLabel('Adres e-mail').fill('planner1004@example.test');
            await page.getByLabel('Miejscowość lub kod pocztowy').fill('Łomża');
            await page.getByRole('checkbox',{name:/Potwierdzam/}).check();
            assert.ok(await form.locator('input[name=csrf]').inputValue());
            await page.waitForTimeout(2130);
            await page.getByRole('button',{name:'Wyślij zapytanie'}).click();
            await page.waitForURL('**/wycena?wyslano=1',{timeout:10000});
            const reference=await page.locator('.confirmation strong').textContent();
            await fs.writeFile(path.join(output,'quote-test.json'),JSON.stringify({reference,project,net:quote.net,vat:quote.vat,total:quote.total}));
            passed('POST formularza, potwierdzenie i identyfikator zapisu pełnego projektu');
        } else passed('Pełne przekazanie projektu i ceny do formularza');

        const mobile=await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true,deviceScaleFactor:1});
        monitor(mobile);
        await go(mobile,planner);await ready(mobile);
        assert.equal(await mobile.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
        assert.equal(await mobile.locator('.planner-inspector').evaluate(el=>el.open),false);
        await picture(mobile,'04-planer-telefon');
        await mobile.locator('#planner-mode-3d').tap();
        await mobile.locator('#planner-webgl canvas').waitFor();
        await mobile.locator('#planner-mode-2d').tap();
        await mobile.locator('.planner-inspector > summary').tap();
        assert.equal(await mobile.locator('#planner-edge-select').isVisible(),true);
        await mobile.close();
        passed('Telefon 390 px, zwijane panele, obsługa dotyku i przełączanie podglądu');

        assert.deepEqual(expectedClientErrors,[]);
    } finally {await browser.close();}

    const fallback=await chromium.launch({...chromiumOptions,args:['--no-sandbox','--disable-webgl']});
    try{
        const page=await fallback.newPage();
        await go(page,planner);await ready(page);
        await page.locator('#planner-mode-3d').click();
        await page.waitForFunction(()=>document.querySelector('#planner-error').textContent.includes('WebGL 2'));
        assert.ok(await page.locator('#planner-canvas').isVisible());
        await save(page,'#planner-project-pdf','projekt-bez-webgl.pdf');
        assert.match(execFileSync('pdftotext',[path.join(output,'projekt-bez-webgl.pdf'),'-'],{encoding:'utf8'}),/WebGL 2/);
        passed('Bez WebGL działa edytor, kosztorys i projekt PDF z rzutem 2D');
    } finally {await fallback.close();}
    console.log(`${count}/${count} scenariuszy przeglądarkowych`);
})().catch(error=>{console.error(error);process.exitCode=1;});
