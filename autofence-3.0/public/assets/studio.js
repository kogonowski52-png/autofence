import {addCart,editingCart} from './sales-state.js?v=1008.5';
import {download, pdfLibrary, saveFile} from './planner-documents.js?v=1008.5';
import {combEditor} from './comb-controls.js?v=1005';
import {initJoniecEditor} from './joniec-controls.js?v=joniec';

const form = document.querySelector('#fence-configurator');
const byId = id => document.getElementById(id);
let current = JSON.parse(byId('initial-design').textContent);
let viewer;
let visible = false;
const variants = [];
const sceneCard = document.querySelector('.scene-card');
const basketButton=byId('studio-add-basket');
const basketEdit=editingCart('design');
if(basketEdit)basketButton.textContent='Zapisz zmiany w koszyku';
basketButton.onclick=()=>{
    if(chosen()&&addCart({kind:'design',fields:current.fields},{editing:basketEdit?.id??''})){
        report(basketEdit?'Zapisano zmiany w koszyku wyceny.':'Zapisano konfigurację w koszyku wyceny.');
    }
};
const detach=byId('catalog-detach');
if(detach)detach.onclick=()=>{
    form.elements.produkt.remove();form.elements.wariant.remove();
    byId('catalog-bound').remove();
    form.dispatchEvent(new Event('change',{bubbles:true}));
};
const amount = value => new Intl.NumberFormat('pl-PL', {style:'currency',currency:'PLN'}).format(value/100);
const report = message => { byId('document-status').textContent=message; };
const chosen = () => !byId('configuration-transfer').disabled;
const model = () => current.model3d;
const costs = () => current.costs;
const summarize = () => {
    const cost = costs();
    if (cost.pending && !cost.total) return ['Indywidualna wycena'];
    return ['Netto '+amount(cost.net), 'VAT '+cost.vat_rate+'% · '+amount(cost.vat), 'Brutto '+amount(cost.total)];
};

function row(container, values, tag='td') {
    const tr=document.createElement('tr');
    for(const text of values){const td=document.createElement(tag);td.textContent=text;tr.append(td);}
    container.append(tr);
}
function refresh() {
    const body=byId('material-rows');
    body.replaceChildren();
    for(const item of costs().items) row(body,[item.label,item.quantity,item.unit,
        item.unpriced?'Do wyceny':item.included?'W cenie':amount(item.price),item.unpriced||item.included?'—':amount(item.amount)]);
    byId('studio-price-pending').hidden=!costs().pending;
    byId('document-totals').replaceChildren(...summarize().map(text=>Object.assign(document.createElement('strong'),{textContent:text})));
    const openingLabel={sliding:'Brama przesuwna',swing:'Brama dwuskrzydłowa',wicket:'Furtka'};
    const openings=model().runs.flatMap(run=>run.bays.filter(bay=>openingLabel[bay.kind]));
    const chooser=byId('studio-opening'), previous=chooser.value;
    chooser.replaceChildren(new Option('Wszystkie',''),...openings.map(bay=>new Option(openingLabel[bay.kind]+(bay.blocked?' (kolizja)':''),bay.id)));
    chooser.value=openings.some(bay=>bay.id===previous)?previous:'';
    byId('gate-motion').hidden=byId('studio-opening-label').hidden=!openings.length;
    const warnings=byId('studio-warnings');
    warnings.replaceChildren(...model().warnings.map(warning=>Object.assign(document.createElement('li'),{textContent:warning})));
    warnings.hidden=!model().warnings.length;
    byId('mobile-design-total').textContent = costs().pending && !costs().total ? 'Indywidualna wycena' : amount(costs().total);
    byId('studio-total-label').textContent = costs().pending ? 'Suma wycenionych pozycji brutto' : 'Razem brutto (orientacyjnie)';
    if(visible) viewer.build(model());
}
function mode(enable) {
    visible=enable;
    byId('scene-mode').textContent=enable?'3D':'2D';
    byId('studio-view-description').textContent=enable?'Widok przestrzenny':'Elewacja i szczegóły otworów';
    sceneCard.closest('.config-output').dataset.view=enable?'3d':'2d';
    byId('fence-webgl').hidden=!enable;
    byId('fence-drawing-panel').hidden=enable;
    byId('camera-tools').hidden=!enable;
    byId('studio-full').hidden=!enable;
    byId('show-3d').textContent=viewer?'Widok 3D':'Uruchom 3D';
    byId('show-3d').setAttribute('aria-pressed',String(enable));
    byId('show-2d').setAttribute('aria-pressed',String(!enable));
}
byId('show-3d').addEventListener('click',async()=>{
    if(visible)return;
    const button=byId('show-3d');
    button.disabled=true;
    byId('studio-status').hidden=true;
    try{
        if(!viewer){
            const {createViewer}=await import('./fence-3d.js?v=1005');
            viewer=createViewer(byId('fence-webgl'));
        }
        mode(true);
        viewer.build(model());
    }catch(error){
        console.warn('AutoFence: WebGL unavailable',error);
        mode(false);
        byId('studio-status').textContent='Nie można uruchomić WebGL. Możesz projektować w widoku 2D.';
        byId('studio-status').hidden=false;
    }finally{button.disabled=false;}
});
byId('show-2d').addEventListener('click',()=>mode(false));
byId('camera-view').addEventListener('change',e=>viewer?.view(e.target.value));
byId('camera-reset').addEventListener('click',()=>{byId('camera-view').value='street';viewer?.fit();});
byId('studio-quality').addEventListener('change',e=>viewer?.quality(e.target.value));
byId('studio-dimensions').addEventListener('change',e=>viewer?.dimensions(e.target.checked));
byId('show-environment').addEventListener('change',e=>viewer?.environment(e.target.checked));
byId('gate-motion').addEventListener('click',()=>{
    const id=byId('studio-opening').value;
    const moved=id?viewer?.toggleGate(id):viewer?.animate();
    byId('studio-status').textContent='Brak miejsca na otwarcie. Sprawdź uwagę pod podglądem.';
    byId('studio-status').hidden=!!moved;
});
function expandStudio(expanded){
    sceneCard.classList.toggle('studio-expanded',expanded);
    document.body.classList.toggle('planner-modal-open',expanded);
    byId('studio-full').textContent=expanded?'Opuść pełny ekran':'Pełny ekran';
}
document.addEventListener('fullscreenchange',()=>{byId('studio-full').textContent=document.fullscreenElement?'Opuść pełny ekran':'Pełny ekran';});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&sceneCard.classList.contains('studio-expanded'))expandStudio(false);});
byId('studio-full').addEventListener('click',async()=>{
    try {
        if(document.fullscreenElement)await document.exitFullscreen();
        else if(sceneCard.classList.contains('studio-expanded'))expandStudio(false);
        else if(sceneCard.requestFullscreen&&document.fullscreenEnabled)await sceneCard.requestFullscreen();
        else expandStudio(true);
    } catch {expandStudio(true);}
});
byId('fence-webgl').addEventListener('webglcontextlost',()=>{
    viewer?.destroy();viewer=null;mode(false);
    byId('studio-status').textContent='WebGL został zatrzymany. Aktywny jest schemat 2D.';
    byId('studio-status').hidden=false;
},true);
form.addEventListener('autofence:estimate',e=>{current=e.detail;refresh();});
refresh();
if (matchMedia('(max-width: 700px)').matches) {
    document.querySelectorAll('.config-controls fieldset').forEach((fieldset,index)=>{
        const wrapper=document.createElement('details'), summary=document.createElement('summary');
        wrapper.className='compact-control-group';wrapper.open=index===0;
        summary.textContent=fieldset.querySelector('legend').textContent.trim();
        fieldset.before(wrapper);wrapper.append(summary,fieldset);
    });
}
const picker=document.querySelector('.family-picker');
picker.hidden=false;
const familySelect=byId('fence-type');
const joniecData=JSON.parse(byId('joniec-catalog').textContent);
const joniecEditor=initJoniecEditor(form.querySelector('[data-joniec-editor]'),joniecData.catalog,joniecData.defaults);
joniecEditor.load(joniecData.initial);
const comb=combEditor(form.querySelector('[data-comb-editor]'),JSON.parse(byId('comb-models').textContent));
function syncComb(){
    const masonry=familySelect.value==='joniec';
    const j=joniecEditor.read();
    comb.show(familySelect.value==='grzebieniowe'||(masonry&&(j.infill==='comb'||(['wall','none'].includes(j.infill)&&j.gate_infill==='comb'))),masonry);
}
familySelect.addEventListener('change',()=>{comb.load(comb.defaults('standard'));syncComb();});
byId('fence-model').addEventListener('change',event=>{if(familySelect.value==='grzebieniowe')comb.load(comb.defaults(event.target.value));});
form.querySelector('[data-joniec-editor]').addEventListener('change',syncComb);
syncComb();
function syncJoniec(){
    const active=familySelect.value==='joniec';
    form.toggleAttribute('data-joniec-active',active);
    joniecEditor.show(active);
}
familySelect.addEventListener('change',syncJoniec);
syncJoniec();
const setFamily=()=>picker.querySelectorAll('button').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.family===familySelect.value)));
familySelect.addEventListener('change',setFamily);
picker.addEventListener('click',event=>{
    const button=event.target.closest('button');
    if(!button)return;
    familySelect.value=button.dataset.family;
    familySelect.dispatchEvent(new Event('change',{bubbles:true}));
});

function guard(action) {
    return async () => {
        if(!chosen()){report('Zaczekaj na poprawną wycenę.');return;}
        try {await action();}
        catch {report('Nie udało się wykonać operacji. Spróbuj ponownie.');}
    };
}
async function rasterize(svg) {
    const source = new XMLSerializer().serializeToString(svg);
    const img=new Image();
    img.src='data:image/svg+xml;charset=utf-8,'+encodeURIComponent(source);
    await img.decode();
    const canvas=Object.assign(document.createElement('canvas'),{width:img.naturalWidth*2,height:img.naturalHeight*2});
    canvas.getContext('2d').drawImage(img,0,0,canvas.width,canvas.height);
    return canvas.toDataURL('image/png');
}

const elevation = () => byId('fence-preview').querySelector('svg');
async function snapshot() {
    return visible&&viewer ? viewer.image() : rasterize(elevation());
}

async function documentImages() {
    if(visible&&viewer)return [viewer.image()];
    const svg=elevation();
    const sheets=Array.from(svg.querySelectorAll(':scope > [data-sheet]'));
    if(!sheets.length)return [await rasterize(svg)];
    const width=svg.viewBox.baseVal.width;
    const images=[];
    for(const sheet of sheets){
        const page=svg.cloneNode(false);
        page.setAttribute('height',sheet.dataset.height);
        page.setAttribute('viewBox',`0 ${sheet.dataset.y} ${width} ${sheet.dataset.height}`);
        page.append(svg.querySelector('defs').cloneNode(true),sheet.cloneNode(true));
        images.push(await rasterize(page));
    }
    return images;
}
byId('download-image').onclick=guard(async()=>download(await snapshot(),'autofence-projekt.png'));
byId('download-materials').onclick=guard(()=>{
    const csv=[['Pozycja','Ilość','Jednostka','Cena netto PLN','Wartość netto PLN'],...costs().items.map(i=>[i.label,i.quantity,i.unit,(i.price/100).toFixed(2),(i.amount/100).toFixed(2)])];
    saveFile('\uFEFF'+csv.map(r=>r.map(v=>'"'+String(v).replaceAll('"','""')+'"').join(';')).join('\r\n'),'text/csv;charset=utf-8','autofence-materialy.csv');
});
byId('save-design').onclick=guard(()=>saveFile(JSON.stringify({version:1,fields:current.fields},null,2),'application/json','autofence-projekt.json'));
function designURL(fields) {return '/konfigurator?'+new URLSearchParams(fields);}
byId('load-design').onchange=async e=>{
    const f=e.target.files[0];
    e.target.value='';
    if(!f)return;
    try{
        if(f.size>10000)throw new Error();
        const d=JSON.parse(await f.text());
        if(d.version!==1||!d.fields||typeof d.fields!=='object')throw new Error();
        const keys=Object.keys(current.fields);
        const fields={advanced:'1'};
        for(const k of keys)if(typeof d.fields[k]==='string'||typeof d.fields[k]==='number')fields[k]=d.fields[k];
        if(d.fields.type==='joniec'){
            for(const k of Object.keys(joniecData.defaults.horizon)){
                const name='j_'+k,value=d.fields[name];
                if(typeof value==='string'||typeof value==='number')fields[name]=value;
            }
            if(!fields.j_system)fields.j_infill='wall';
        }
        const response=await fetch('/api/konfigurator?'+new URLSearchParams({...fields,advanced:'1',scene:'0'}));
        if(!response.ok)throw new Error();
        location.href=designURL({...fields,advanced:'1'});
    }catch{report('Plik projektu jest niepoprawny.');}
};
byId('share-design').onclick=guard(async()=>{
    const url=new URL(designURL(current.fields),location.origin).href;
    try{await navigator.clipboard.writeText(url);report('Skopiowano link do projektu.');}
    catch {
        const input=Object.assign(document.createElement('input'),{value:url,readOnly:true});
        byId('document-status').replaceChildren(input);input.select();
    }
});
byId('compare-design').onclick=guard(()=>{
    if(variants.length>=3){report('Usuń jeden wariant, aby dodać kolejny.');return;}
    variants.push({fields:current.fields,summary:current.summary,cost:costs().total});
    showVariants();
});
function showVariants(){
    const root=byId('variants');root.replaceChildren();
    variants.forEach((v,i)=>{
        const card=document.createElement('div'), label=document.createElement('strong'),link=document.createElement('a'),remove=document.createElement('button');
        label.textContent=`Wariant ${i+1} · ${v.summary.Ogrodzenie} · ${amount(v.cost)} brutto `;
        link.href=designURL(v.fields);link.textContent='Wczytaj';
        remove.type='button';remove.className='studio-button';remove.textContent='Usuń wariant';
        remove.onclick=()=>{variants.splice(i,1);showVariants();};
        card.append(label,link,remove);root.append(card);
    });
}
byId('download-pdf').onclick=guard(async()=>{
    const button=byId('download-pdf');button.disabled=true;
    try {
        const [font, images]=await Promise.all([pdfLibrary(),documentImages()]);
        const doc=new window.jspdf.jsPDF({unit:'mm',format:'a4',compress:true,putOnlyUsedFonts:true});
        doc.addFileToVFS('AutoFence.ttf',font);doc.addFont('AutoFence.ttf','AutoFence','normal');doc.setFont('AutoFence');
        const header=()=>{
            doc.setFillColor(29,35,41);doc.rect(0,0,210,23,'F');doc.setTextColor(255,255,255);doc.setFontSize(18);
            doc.text('Auto',21,15);doc.setTextColor(255,120,40);doc.text('Fence',36,15);
            for(let i=0;i<4;i++){doc.setFillColor(i<2?255:255,i<2?255:120,i<2?255:40);doc.rect(11+i*2,8-(i%2),1.3,9,'F');}
            doc.setTextColor(29,35,41);
        };
        header();doc.setFontSize(15);doc.text('Projekt i kosztorys ogrodzenia',13,34);
        doc.setFontSize(9);doc.text(costs().pending ? 'Stawki dostępne dla wycenionych pozycji · PLN' : 'Wycena orientacyjna · PLN',13,41);
        let y=47;
        for(const image of images){
            const imageSize=doc.getImageProperties(image);
            const scale=Math.min(184/imageSize.width,78/imageSize.height);
            const height=imageSize.height*scale;
            if(y+height>274){doc.addPage();header();y=32;}
            doc.addImage(image,'PNG',13,y,imageSize.width*scale,height);
            y+=height+5;
        }
        for(const [key,value] of Object.entries(current.summary)){
            doc.setFontSize(8);
            const lines=doc.splitTextToSize(key+'  '+value,182);
            if(y+lines.length*5>270){doc.addPage();header();y=35;doc.setFontSize(8);}
            doc.text(lines,13,y);
            y+=lines.length*5;
        }
        doc.setFontSize(8);
        const heading=()=>{
            doc.setFillColor(242,243,244);doc.rect(13,y-4,184,6,'F');
            doc.text('Pozycja',15,y);doc.text('Ilość',115,y);doc.text('Netto / jedn.',145,y);doc.text('Netto',180,y);y+=7;
        };
        if(y>245){doc.addPage();header();y=35;doc.setFontSize(8);} heading();
        for(const item of costs().items){
            if(y>270){doc.addPage();header();y=35;doc.setFontSize(8);heading();}
            doc.text(doc.splitTextToSize(item.label,96),15,y);
            doc.text(item.quantity+' '+item.unit,115,y);
            doc.text(item.unpriced?'Do wyceny':item.included?'W cenie':amount(item.price),169,y,{align:'right'});
            doc.text(item.unpriced||item.included?'—':amount(item.amount),195,y,{align:'right'});y+=6;
        }
        if(y>257){doc.addPage();header();y=35;}
        for(const line of summarize()){doc.setFontSize(10);doc.text(line,195,y+4,{align:'right'});y+=6;}
        doc.save('autofence-kosztorys.pdf');
        document.dispatchEvent(new Event('af-pdf-download'));
        report('Dokument PDF jest gotowy.');
    }finally{button.disabled=false;}
});
