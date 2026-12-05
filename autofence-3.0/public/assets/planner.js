import {addCart,editingCart,element} from './sales-state.js?v=1008.5';
import {endpoints, extent, fittedBox, localError, meters, plannerSide, renderPlannerCanvas, templateProject} from './planner-canvas.js?v=joniec';
import {download, exportPdf, materialCsv, planImage, saveFile} from './planner-documents.js?v=1008.5';
import {combEditor} from './comb-controls.js?v=1005';
import {initJoniecEditor} from './joniec-controls.js?v=joniec';

const settings=JSON.parse(document.querySelector('#planner-data').textContent);
const by=id=>document.getElementById(id);
const root=by('property-planner'), canvas=by('planner-canvas'), viewport=by('planner-viewport');
const joniec=initJoniecEditor(root.querySelector('[data-joniec-editor]'),settings.joniec.catalog,settings.joniec.defaults,
    value=>edit(draft=>{const side=draft.edges[activeEdge()];side.joniec=value;delete side.catalog_ref;}));
const currency=new Intl.NumberFormat('pl-PL',{style:'currency',currency:'PLN'});
const comb=combEditor(root.querySelector('[data-comb-editor]'),settings.comb,value=>edit(draft=>{const side=draft.edges[activeEdge()];side.comb=value;delete side.catalog_ref;}));
const number=new Intl.NumberFormat('pl-PL',{maximumFractionDigits:3});
const money=cents=>currency.format(cents/100);
const lastKey='autofence.property.last.v1', libraryKey='autofence.property.projects.v1';
const clone=structuredClone;
function readStorage(key,fallback) {
    try { return JSON.parse(localStorage.getItem(key))??fallback; }
    catch {return fallback;}
}
function writeStorage(key,value) {
    try { localStorage.setItem(key,JSON.stringify(value)); return true; }
    catch {return false;}
}
const recent=readStorage(lastKey,null);
const basketEdit=editingCart('plan');
let project=clone(basketEdit?.project??(!settings.shared&&!settings.preset&&recent?.version===1&&Array.isArray(recent.points)&&Array.isArray(recent.edges)?recent:settings.starter));
let history=[clone(project)], cursor=0;
let estimate=null, request, requestTimer, revision=0, calculating=false;
let selected=project.edges.length?{kind:'edge',index:0}:null, tool='select', clipboard=null;
let view=fittedBox(project,800,550), fitOnResize=true;
let viewer=null, in3d=false, loading3d=false;
const actions = ['planner-add-basket','planner-project-pdf','planner-cost-pdf','planner-export-csv','planner-export-3d','planner-export-json','planner-export-2d','planner-variants','planner-share'];
const alertText=message=>{by('planner-error').textContent=message;by('planner-error').hidden=!message;};
const actionMessage=message=>{by('planner-action-message').textContent=message;};
const activeEdge=()=>selected?.kind==='edge'?selected.index:selected?.edge;
const readMeters=input=>input.value!==''&&input.checkValidity()?Math.round(Number(input.value)*100):NaN;

function optionEntries(select,entries,value) {
    select.replaceChildren(...entries.map(([key,label])=>new Option(label,key)));
    if(value!==undefined)select.value=String(value);
}
function setValue(id,value) { by(id).value=value; }
function sceneData(value) {
    return {runs:value.layout.runs,boundary:value.project.points,closed:value.project.closed,objects:value.project.objects};
}
function angle(a,b) { return Math.atan2(b[1]-a[1],b[0]-a[0])*180/Math.PI; }
function bindClick(id,handler) {by(id).addEventListener('click',handler);}
function bindChange(id,handler) {by(id).addEventListener('change',handler);}

function redraw(draft=project) {
    if(in3d)return;
    const scale=renderPlannerCanvas(canvas,draft,view,view.w/(canvas.clientWidth||800),settings,selected,draft===project?estimate:null);
    by('planner-scale').textContent='Odstęp linii siatki '+meters(scale);
    by('planner-empty').textContent='Wybierz szablon lub zacznij rysować punkty.';
    by('planner-empty').hidden=!!draft.points.length;
}

function fit(draw=true) {
    view=fittedBox(project,canvas.clientWidth||viewport.clientWidth||800,canvas.clientHeight||530);
    fitOnResize=true;
    if(draw)redraw();
    if(in3d&&viewer){
        lastCamera='perspective';
        setValue('planner-camera',lastCamera);
        viewer.fit();
    }
}
function renderSelection() {
    const idx=activeEdge(), side=project.edges[idx];
    const applyCatalog=by('planner-catalog-edge');
    if(applyCatalog)optionEntries(applyCatalog,project.edges.map((edge,i)=>[i,'Odcinek '+(i+1)]),applyCatalog.value!==''?applyCatalog.value:idx??0);
    if(selected?.kind==='point'&&!project.points[selected.index])selected=null;
    if(selected?.kind==='edge'&&!project.edges[selected.index])selected=null;
    if(selected?.kind==='opening'&&!side?.openings[selected.index])selected=null;
    if(selected?.kind==='equipment'&&!side?.equipment[selected.index])selected=null;
    if(selected?.kind==='object'&&!project.objects[selected.index])selected=null;
    optionEntries(by('planner-edge-select'),[['','Wybierz…'],...project.edges.map((edge,i)=>[i,`Odcinek ${i+1} · ${meters(extent(...endpoints(project,i)))}`])],side?idx:'');
    for(const kind of ['edge','point','opening','equipment','object'])by('planner-'+kind+'-fields').hidden=selected?.kind!==kind;
    by('planner-inspector-empty').hidden=!!selected;
    by('planner-selection-actions').hidden=!selected;
    by('planner-selection-title').textContent='';
    if(!selected)return;
    const {kind,index}=selected;
    if(kind==='edge'&&side) {
        const [a,b]=endpoints(project,idx);
        by('planner-selection-title').textContent='Odcinek '+(idx+1);
        setValue('planner-edge-length',extent(a,b)/100);
        setValue('planner-edge-angle',Number(angle(a,b).toFixed(1)));
        optionEntries(root.querySelector('[data-side="model"]'),Object.entries(settings.models[side.type]),side.model);
        const masonry=side.type==='joniec';
        by('planner-edge-fields').toggleAttribute('data-joniec-active',masonry);
        joniec.show(masonry);
        if(masonry)joniec.load(side.joniec??{...settings.joniec.defaults.horizon,infill:'wall'});
        const mixed=side.joniec&&[side.joniec.infill,side.joniec.gate_infill].includes('comb');
        comb.show(side.type==='grzebieniowe'||masonry&&mixed,masonry);
        comb.load(side.comb??comb.defaults(side.model));
        for(const input of root.querySelectorAll('[data-side]')){
            const value=side[input.dataset.side]??40;
            if(input.type==='checkbox')input.checked=!!value;
            else input.value=String(value);
        }
        root.querySelectorAll('[data-ral]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.ral===side.color)));
        by('planner-paste-side').disabled=!clipboard;
        const extras=by('planner-catalog-extras');
        extras.hidden=!side.extras?.length;
        extras.replaceChildren(element('strong','Dodatki katalogowe'));
        for(const [index,item] of (side.extras??[]).entries()){
            const row=element('div','',{class:'planner-inline'});
            const qty=element('input','',{type:'number',min:1,max:1000,step:1,value:item.qty,'aria-label':'Ilość '+item.sku});
            qty.onchange=()=>{if(qty.reportValidity())edit(draft=>{draft.edges[idx].extras[index].qty=Number(qty.value);});};
            const remove=element('button','Usuń',{type:'button',class:'studio-button','aria-label':'Usuń '+item.sku});
            remove.onclick=()=>edit(draft=>{draft.edges[idx].extras.splice(index,1);});
            row.append(element('label',item.sku),qty,remove);extras.append(row);
        }
    } else if(kind==='point') {
        by('planner-selection-title').textContent='Punkt '+(index+1);
        setValue('planner-point-x',project.points[index][0]/100);
        setValue('planner-point-y',project.points[index][1]/100);
    } else if(kind==='opening') {
        const hole=side.openings[index];
        const actual=estimate?.layout.runs[idx]?.bays.find(b=>b.kind===hole.kind&&b.requested_offset===hole.offset);
        const offsetNote=by('planner-joniec-offset');
        offsetNote.hidden=!actual?.from_mm;
        if(actual?.from_mm)offsetNote.textContent='Początek światła po uwzględnieniu słupków · '+meters(actual.offset);
        by('planner-selection-title').textContent=settings.openings[hole.kind];
        setValue('planner-opening-offset',hole.offset/100);
        by('planner-opening-width').parentElement.hidden=hole.kind==='gap';
        by('planner-gap-width-label').hidden=hole.kind!=='gap';
        setValue('planner-gap-width',hole.width/100);
        optionEntries(by('planner-opening-width'),settings.widths[hole.kind].map(cm=>[cm,meters(cm)]),hole.width);
        optionEntries(by('planner-opening-direction'),hole.kind==='sliding'?[['left','W lewo'],['right','W prawo']]:[['inside','Do posesji'],['outside','Na zewnątrz']],hole.direction);
        by('planner-opening-direction-label').hidden=!['sliding','swing','wicket'].includes(hole.kind);
        by('planner-opening-motor-label').hidden=!['sliding','swing'].includes(hole.kind);
        setValue('planner-opening-motor',hole.motor);
    } else if(kind==='equipment') {
        const item=side.equipment[index];
        by('planner-selection-title').textContent=settings.equipment[item.kind];
        setValue('planner-equipment-offset',item.offset/100);
    } else {
        const o=project.objects[index];
        by('planner-selection-title').textContent=settings.objects[o.kind];
        root.querySelectorAll('[data-object]').forEach(input=>{input.value=o[input.dataset.object]/(input.dataset.object==='rotation'?1:100);});
    }
}
function select(item,{reveal=false}={}) {
    selected=item;
    if(reveal&&item&&matchMedia('(max-width: 810px)').matches) root.querySelector('.planner-inspector').open=true;
    renderSelection();redraw();
    if(in3d&&by('planner-camera').value==='side')viewer.view('side',activeEdge());
}

function showProject() {
    by('planner-undo').disabled=cursor===0;
    by('planner-redo').disabled=cursor===history.length-1;
    setValue('planner-name',project.name);
    setValue('planner-distance',project.distance/100);
    by('planner-close').textContent=project.closed?'Otwórz obwód':'Zamknij obwód';
    by('planner-close').disabled=project.points.length<3;
    renderSelection();redraw();recalculate();
}
function commit(candidate,newSelection=selected,fitNew=false) {
    const problem=localError(candidate,settings.limits.span);
    if(problem) { alertText(problem);renderSelection();redraw();return false; }
    project=candidate;selected=newSelection;
    history=history.slice(0,cursor+1);
    history.push(clone(project));
    if(history.length>60)history.shift();
    cursor=history.length-1;
    alertText('');
    writeStorage(lastKey,project);
    if(fitNew)fit(false);
    showProject();
    return true;
}
function edit(apply,newSelection=selected) {
    const draft=clone(project);
    apply(draft);
    return commit(draft,newSelection);
}
function restoreFromHistory(step) {
    if(!history[cursor+step])return;
    cursor+=step;project=clone(history[cursor]);selected=null;
    alertText('');writeStorage(lastKey,project);showProject();
}
function setTool(value) {
    tool=value;canvas.dataset.tool=value;
    root.querySelectorAll('[data-tool]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.tool===value)));
    by('planner-hint').textContent={select:'Wybierz bok albo przeciągnij jego narożnik.',draw:'Kliknij, aby dodać punkt. Przyciągnięcie do pierwszego zamyka obwód.',pan:'Przeciągnij, aby przesunąć rzut działki.'}[value];
}

async function api(path,data,signal) {
    const response=await fetch(path,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data),signal});
    const result=await response.json();
    if(!response.ok)throw new Error(result.error||'Nie udało się przeliczyć projektu.');
    return result;
}
function status(text){by('planner-status').textContent=text;}
function setExportState(ready) {
    actions.forEach(id=>{by(id).disabled=!ready;});
    by('planner-transfer').disabled=!ready||!estimate?.items.length;
}
function recalculate() {
    revision++;
    const version=revision;
    clearTimeout(requestTimer);request?.abort();
    by('planner-variant-results').hidden=true;
    by('planner-share-label').hidden=true;
    estimate=null;calculating=true;setExportState(false);
    if(in3d){by('planner-empty').textContent='Przeliczam model…';by('planner-empty').hidden=false;}
    by('planner-total').querySelector('strong').textContent='—';
    by('planner-warnings').hidden=true;
    for(const id of ['planner-metrics','planner-breakdown','planner-counts','planner-side-rows','planner-material-rows'])by(id).replaceChildren();
    if(project.edges.length===0) {calculating=false;if(in3d)toggle3d(false);status('Dodaj co najmniej jeden odcinek.');return;}
    status('Obliczam geometrię i koszty…');
    requestTimer=setTimeout(async()=>{
        const controller=new AbortController();
        request=controller;
        try {
            const response=await api('/api/planer',project,controller.signal);
            if(version!==revision)return;
            estimate=response;calculating=false;
            renderQuote();redraw();
            if(viewer&&in3d){viewer.build(sceneData(estimate));renderMotion();by('planner-empty').hidden=true;}
        } catch(error) {
            if(version!==revision||error.name==='AbortError')return;
            calculating=false;if(in3d)toggle3d(false);status(error.message);alertText(error.message);
        }
    },130);
}
function boxes(container,pairs) {
    container.replaceChildren(...pairs.map(([label,value])=>{
        const div=document.createElement('div'),strong=document.createElement('strong'),span=document.createElement('span');
        strong.textContent=value;span.textContent=label;div.append(strong,span);return div;
    }));
}
function table(container,rows) {
    const fragment=document.createDocumentFragment();
    for (const cells of rows) {
        const tr=document.createElement('tr');
        for(const label of cells){const td=document.createElement('td');td.textContent=label;tr.append(td);}
        fragment.append(tr);
    }
    container.replaceChildren(fragment);
}
const groupNames={materials:'Przęsła, słupki i mocowania',foundation:'Podmurówki',access:'Bramy, furtki i szlabany',
    motor:'Napędy',equipment:'Wyposażenie',labor:'Robocizna',prep:'Przygotowanie terenu',transport:'Transport'};
const countsNames={spans:'Przęsła i panele',cuts:'Docinki',start:'Słupki początkowe',end:'Słupki końcowe',corner:'Słupki narożne',
    intermediate:'Słupki pośrednie',gate:'Słupki przy otworach',foundations:'Podmurówki',connectors:'Łączniki',clamps:'Obejmy',
    concrete:'Beton (m³)',blocks:'Bloczki',sliding:'Bramy przesuwne',swing:'Bramy dwuskrzydłowe',wicket:'Furtki',motor:'Napędy',
    comb_profiles:'Profile grzebieniowe',intercom:'Wideodomofony',photocells:'Fotokomórki',lighting:'Oświetlenie',barrier:'Szlabany'};
const masonryCounts={post_blocks:'Bloczki słupkowe',base_blocks:'Bloczki podmurówki',wall_blocks:'Bloczki muru',
    post_caps:'Daszki słupkowe',wall_caps:'Daszki murkowe',steel_supports:'Stalowe słupki bramowe',
    fill_litres:'Beton do zalania (l)',letterbox:'Skrzynki na listy'};
function renderQuote() {
    const data=estimate;
    by('planner-total').querySelector('strong').textContent = data.pending && !data.total ? 'Indywidualna wycena' : money(data.total);
    status(data.pending?'Wynik obejmuje wycenione pozycje. Pozostałe wymagają indywidualnej oferty.':settings.demo?'Ceny demonstracyjne · kosztorys orientacyjny':'Kosztorys orientacyjny po przeliczeniu projektu');
    const metrics=[['Długość przebiegu',meters(data.perimeter_cm)],['Ogrodzone odcinki',meters(data.fence_cm)],
        ['Przęsła bez otworów',meters(data.layout.span_cm)],['Powierzchnia',data.area_m2===null?'Otwarty przebieg':number.format(data.area_m2)+' m²']];
    boxes(by('planner-metrics'),metrics);
    boxes(by('planner-breakdown'),[
        ['Netto',money(data.net)],['VAT '+data.vat_rate+'%',money(data.vat)],['Brutto',money(data.total)],
        ...Object.entries(data.groups).filter(([,v])=>v>0).map(([k,v])=>[groupNames[k],money(v)]),
        ...Object.entries(data.by_type).map(([k,v])=>[k,meters(v.cm)+' · '+money(v.net)])
    ]);
    const labels=data.sides.some(side=>side.construction)?{...countsNames,...masonryCounts}:countsNames;
    boxes(by('planner-counts'),Object.entries(labels).map(([key,label])=>[label,number.format(data.stats[key]??0)]));
    table(by('planner-side-rows'),data.sides.map(side=>[side.number,side.enabled?(side.construction??side.label):'Bez ogrodzenia',
        meters(side.cm),side.light_m??meters(side.span_cm),money(side.net)]));
    table(by('planner-material-rows'),data.items.map(item=>[item.edge||'Całość',item.label,number.format(item.quantity),item.unit,item.unpriced?'Do wyceny':item.included?'W cenie':money(item.price),item.unpriced||item.included?'—':money(item.amount)]));
    const warnings=by('planner-warnings');
    warnings.replaceChildren(...data.layout.warnings.map(text=>Object.assign(document.createElement('li'),{textContent:text})));
    warnings.hidden=!data.layout.warnings.length;
    setValue('planner-transfer-data',JSON.stringify(data.project));
    setExportState(true);
}

bindClick('planner-undo',()=>restoreFromHistory(-1));
bindClick('planner-redo',()=>restoreFromHistory(1));
bindClick('planner-fit',()=>fit());
root.querySelectorAll('[data-tool]').forEach(button=>button.onclick=()=>setTool(button.dataset.tool));
bindChange('planner-name',e=>{
    if(new TextEncoder().encode(e.target.value).length>120){alertText('Skróć nazwę projektu.');setValue('planner-name',project.name);return;}
    edit(draft=>{draft.name=e.target.value.trim()||'Projekt ogrodzenia';});
});
bindChange('planner-distance',e=>{
    const distance=readMeters(e.target);
    if(Number.isNaN(distance)){alertText('Podaj odległość do 1 000 km.');setValue('planner-distance',project.distance/100);return;}
    edit(draft=>{draft.distance=distance;});
});
const templateLabels={rectangle:'Działka prostokątna',square:'Działka kwadratowa',l:'Działka w kształcie L',u:'Działka w kształcie U',
    trapezoid:'Działka trapezowa',irregular:'Nieregularna działka',line:'Pojedyncza linia',blank:'Nowy projekt'};
function newTemplate(kind,width,depth) {
    if(kind!=='blank'&&(!Number.isFinite(width)||!Number.isFinite(depth))) {alertText('Podaj dozwolone wymiary szablonu.');return;}
    if(in3d)toggle3d(false);
    const draft=templateProject(kind,width,depth,templateLabels[kind]);
    if(commit(draft,draft.edges.length?{kind:'edge',index:0}:null,true))setTool(kind==='blank'?'draw':'select');
}
bindClick('planner-template',()=>{
    const kind=by('planner-shape').value;
    const width=readMeters(by('planner-shape-w'));
    newTemplate(kind,width,['square','line','blank'].includes(kind)?width:readMeters(by('planner-shape-d')));
});
bindClick('planner-clear',()=>newTemplate('blank',0,0));
bindChange('planner-shape',e=>{
    by('planner-shape-w').disabled=e.target.value==='blank';
    by('planner-shape-d').disabled=['square','line','blank'].includes(e.target.value);
});
bindClick('planner-close',()=>{
    if(project.points.length<3){alertText('Zaznacz co najmniej trzy punkty obwodu.');return;}
    edit(draft=>{draft.closed=!draft.closed;if(draft.closed)draft.edges.push(plannerSide());else draft.edges.pop();},null);
});
bindChange('planner-edge-select',e=>select(e.target.value===''?null:{kind:'edge',index:Number(e.target.value)}));
for(const id of ['planner-edge-length','planner-edge-angle']) bindChange(id,()=>{
    if(selected?.kind!=='edge')return;
    const i=selected.index, length=readMeters(by('planner-edge-length')), degrees=Number(by('planner-edge-angle').value);
    if(!Number.isFinite(length)||!Number.isFinite(degrees)||!by('planner-edge-angle').checkValidity()){alertText('Sprawdź długość i kąt.');renderSelection();return;}
    const rad=degrees*Math.PI/180;
    edit(draft=>{
        const [a]=endpoints(draft,i), idx=(i+1)%draft.points.length;
        draft.points[idx]=[Math.round(a[0]+Math.cos(rad)*length),Math.round(a[1]+Math.sin(rad)*length)];
    });
});
for(const id of ['planner-point-x','planner-point-y'])bindChange(id,()=>{
    const point=[readMeters(by('planner-point-x')),readMeters(by('planner-point-y'))];
    if(point.some(v=>!Number.isFinite(v))){alertText('Wpisz współrzędne punktu.');renderSelection();return;}
    edit(draft=>{draft.points[selected.index]=point;});
});
root.querySelectorAll('[data-side]').forEach(input=>input.onchange=()=>{
    const key=input.dataset.side, idx=activeEdge();
    edit(draft=>{
        const edge=draft.edges[idx];
        edge[key]=input.type==='checkbox'?input.checked:(typeof edge[key]==='number'||['profile','spacing'].includes(key)?Number(input.value):input.value);
        if(!['enabled','labor','ground'].includes(key))delete edge.catalog_ref;
        if(key==='type'){
            edge.model='standard';
            if(edge.type==='joniec'){
                edge.joniec=clone(settings.joniec.defaults.horizon);
                edge.profile=80;
                edge.spacing=20;
            }
        }
        if((key==='type'||key==='model')&&edge.type==='grzebieniowe')edge.comb=comb.defaults(edge.model);
    });
});
root.querySelectorAll('[data-ral]').forEach(button=>button.onclick=()=>edit(draft=>{const side=draft.edges[activeEdge()];side.color=button.dataset.ral;delete side.catalog_ref;}));
function styleOf(edge){const {openings,equipment,enabled,extras,...appearance}=edge;return appearance;}
bindClick('planner-copy-side',()=>{clipboard=styleOf(project.edges[activeEdge()]);renderSelection();actionMessage('Skopiowano technologię i montaż odcinka.');});
bindClick('planner-paste-side',()=>{if(clipboard)edit(draft=>Object.assign(draft.edges[activeEdge()],clipboard));});
bindClick('planner-apply-all',()=>{
    const style=styleOf(project.edges[activeEdge()]);
    edit(draft=>draft.edges.forEach(edge=>Object.assign(edge,style)));
});
function deleteSelected() {
    if(!selected)return;
    const {kind,index,edge}=selected;
    if(kind==='edge'){
        edit(draft=>{const side=draft.edges[index];side.enabled=false;side.openings=[];side.equipment=[];delete side.extras;},{kind,index});
        return;
    }
    if(kind==='point') {
        edit(draft=>{
            draft.points.splice(index,1);
            if(draft.closed&&draft.points.length>=3) draft.edges.splice(index,1);
            else {
                if(draft.closed)draft.edges.pop();
                draft.closed=false;
                const from=Math.min(index,Math.max(0,draft.edges.length-1));
                draft.edges.splice(from,1);
            }
            if(draft.edges.length>Math.max(0,draft.points.length-(draft.closed?0:1)))draft.edges.length=Math.max(0,draft.points.length-(draft.closed?0:1));
        },null);
        return;
    }
    edit(draft=>{
        if(kind==='object')draft.objects.splice(index,1);
        else draft.edges[edge][kind==='opening'?'openings':'equipment'].splice(index,1);
    }, Number.isInteger(edge)?{kind:'edge',index:edge}:null);
}
bindClick('planner-delete-selection',deleteSelected);

function openingOffset(side,length,width) {
    const walls=[...side.openings.map(h=>[h.offset,h.offset+h.width]),
        ...side.equipment.filter(item=>item.kind.endsWith('-post')).map(item=>[item.offset,item.offset]),[length,length]].sort((a,b)=>a[0]-b[0]);
    const gap=settings.limits.span;
    let left=0, best=null;
    for(const [a,b] of walls){
        const free=a-left;
        if(free>=width&&(best===null||free>best.free)){
            const rest=free-width;
            if(rest===0||rest>=gap)best={free,offset:rest>=gap*2?left+Math.round(rest/2):left};
        }
        left=Math.max(left,b);
    }
    return best?.offset??null;
}
function pickSide() {
    const i=activeEdge();
    if(!project.edges[i]?.enabled){alertText('Zaznacz odcinek z ogrodzeniem, aby dodać element.');return null;}
    return i;
}
if(settings.catalog_item){
    bindClick('planner-apply-catalog',()=>{
        const index=Number(by('planner-catalog-edge').value),side=project.edges[index];
        if(!side){alertText('Najpierw utwórz odcinek ogrodzenia.');return;}
        const {side:catalogSide,opening,extras}=settings.catalog_item;
        if(extras.length+(side.extras?.length??0)>24){alertText('Przekroczono limit dodatków na boku.');return;}
        let offset;
        if(opening){
            offset=openingOffset(side,extent(...endpoints(project,index)),opening.width);
            if(offset===null){alertText('Na wybranym boku nie ma miejsca na ten otwór.');return;}
        }
        if(edit(draft=>{
            const edge=draft.edges[index];
            edge.enabled=true;
            if(opening)edge.openings.push({...opening,offset});
            else if(extras.length){edge.extras??=[];edge.extras.push(...clone(extras));}
            else {delete edge.catalog_ref;Object.assign(edge,clone(catalogSide));}
        },{kind:'edge',index}))actionMessage('Zastosowano produkt na odcinku '+(index+1)+'.');
    });
}
if(basketEdit)by('planner-add-basket').textContent='Zapisz zmiany w koszyku';
bindClick('planner-add-basket',()=>{
    if(estimate&&addCart({kind:'plan',project:estimate.project},{editing:basketEdit?.id??''}))actionMessage('Zapisano projekt w koszyku wyceny.');
});
root.querySelectorAll('[data-add-opening]').forEach(button=>button.onclick=()=>{
    const idx=pickSide();if(idx===null)return;
    const kind=button.dataset.addOpening;
    const width={sliding:400,swing:350,wicket:100,barrier:300,gap:100}[kind];
    const side=project.edges[idx], length=extent(...endpoints(project,idx));
    const offset=openingOffset(side,length,width);
    if(offset===null){alertText('Na wybranym boku nie ma miejsca na ten otwór.');return;}
    if(edit(draft=>draft.edges[idx].openings.push({kind,width,offset,direction:kind==='sliding'?'right':'inside',motor:'none'}),
        {kind:'opening',edge:idx,index:side.openings.length})&&matchMedia('(max-width: 810px)').matches)root.querySelector('.planner-inspector').open=true;
});
bindClick('planner-add-equipment',()=>{
    const idx=pickSide();if(idx===null)return;
    const side=project.edges[idx], kind=by('planner-equipment-type').value, length=extent(...endpoints(project,idx));
    if(side.type==='joniec'&&kind.endsWith('-post')){
        alertText('Zmień rozstaw lub parametry słupka w ustawieniach konstrukcji JONIEC.');
        return;
    }
    const possibilities=[Math.round(length/2),...side.openings.flatMap(o=>[o.offset,o.offset+o.width]),0,length];
    for(const offset of possibilities){
        const draft=clone(project);
        draft.edges[idx].equipment.push({kind,offset});
        if(!localError(draft,settings.limits.span)){
            commit(draft,{kind:'equipment',edge:idx,index:side.equipment.length});return;
        }
    }
    alertText('Przesuń istniejące elementy lub wybierz inny bok.');
});
const objectSizes={house:[780,640],garage:[480,560],driveway:[350,650],walk:[140,450],terrace:[560,350],
    paving:[330,330],grass:[550,550],tree:[260,260],shrub:[110,110],road:[900,450],parking:[250,500],shed:[320,260]};
bindClick('planner-add-object',()=>{
    if(project.objects.length>=45){alertText('Osiągnięto limit obiektów otoczenia.');return;}
    const kind=by('planner-object-type').value, [width,depth]=objectSizes[kind];
    const x=Math.round(view.x),y=Math.round(view.y);
    edit(draft=>draft.objects.push({kind,x,y,width,depth,rotation:0}),{kind:'object',index:project.objects.length});
});
for(const [id,key] of [['planner-opening-offset','offset'],['planner-opening-width','width'],['planner-gap-width','width'],['planner-opening-direction','direction'],['planner-opening-motor','motor']]){
    bindChange(id,e=>{
        const value=id==='planner-opening-offset'||id==='planner-gap-width'?readMeters(e.target):(key==='width'?Number(e.target.value):e.target.value);
        if(typeof value==='number'&&!Number.isFinite(value)){alertText('Wpisz prawidłowy wymiar.');renderSelection();return;}
        edit(draft=>{draft.edges[selected.edge].openings[selected.index][key]=value;});
    });
}
bindChange('planner-equipment-offset',e=>{
    const offset=readMeters(e.target);
    if(!Number.isFinite(offset)){alertText('Wpisz odległość od początku odcinka.');renderSelection();return;}
    edit(draft=>{draft.edges[selected.edge].equipment[selected.index].offset=offset;});
});
root.querySelectorAll('[data-object]').forEach(input=>input.onchange=()=>{
    const key=input.dataset.object,value=key==='rotation'?Math.round(Number(input.value)):readMeters(input);
    if(!Number.isFinite(value)||(['width','depth'].includes(key)&&(value<25||value>40000))||(key==='rotation'&&Math.abs(value)>360)
        || (['x','y'].includes(key)&&Math.abs(value)>500000)){alertText('Nieprawidłowe wymiary lub położenie obiektu.');renderSelection();return;}
    edit(draft=>{draft.objects[selected.index][key]=value;});
});

function clientPoint(x,y) {
    const t=canvas.getScreenCTM();
    const pt=new DOMPoint(x,y).matrixTransform(t.inverse());
    return [pt.x,pt.y];
}
function snap(point) {
    const grid=by('planner-snap').checked?50:1;
    return point.map(v=>Math.round(v/grid)*grid);
}
function zoom(value,x=view.x,y=view.y) {
    const pr=Math.max(250,Math.min(1400000,view.w*value))/view.w;
    view={x:x+(view.x-x)*pr,y:y+(view.y-y)*pr,w:view.w*pr,h:view.h*pr};
    fitOnResize=false;redraw();
}
bindClick('planner-zoom-in',()=>zoom(.78));bindClick('planner-zoom-out',()=>zoom(1.28));
canvas.addEventListener('wheel',e=>{e.preventDefault();zoom(e.deltaY>0?1.13:.88,...clientPoint(e.clientX,e.clientY));},{passive:false});
let drag=null;
const pointers=new Map();
let pinch=null;
canvas.addEventListener('pointerdown',e=>{
    if(e.pointerType==='mouse'&&e.button!==0&&e.button!==1)return;
    canvas.setPointerCapture(e.pointerId);
    pointers.set(e.pointerId,[e.clientX,e.clientY]);
    if(pointers.size===2) {
        const [a,b]=[...pointers.values()];pinch=Math.max(1,Math.hypot(a[0]-b[0],a[1]-b[1]));drag=null;return;
    }
    const hit=e.target.closest('[data-hit]');
    const item=hit?{kind:hit.dataset.hit,index:Number(hit.dataset.index),...(hit.hasAttribute('data-edge')?{edge:Number(hit.dataset.edge)}:{})}:null;
    const start=clientPoint(e.clientX,e.clientY);
    drag={id:e.pointerId,x:e.clientX,y:e.clientY,start,view:{...view},tool:e.button===1?'pan':tool,item,moved:false,draft:null};
    if(tool==='select')select(item,{reveal:true});
});
canvas.addEventListener('pointermove',e=>{
    if(!pointers.has(e.pointerId))return;
    pointers.set(e.pointerId,[e.clientX,e.clientY]);
    if(pinch&&pointers.size===2){
        const [a,b]=[...pointers.values()], newDistance=Math.max(1,Math.hypot(a[0]-b[0],a[1]-b[1]));
        zoom(pinch/newDistance,...clientPoint((a[0]+b[0])/2,(a[1]+b[1])/2));pinch=newDistance;return;
    }
    if(drag?.id!==e.pointerId)return;
    if(Math.hypot(e.clientX-drag.x,e.clientY-drag.y)<4&&!drag.moved)return;
    drag.moved=true;
    if(drag.tool==='pan') {
        const factor=drag.view.w/(canvas.clientWidth||800);
        view={...drag.view,x:drag.view.x-(e.clientX-drag.x)*factor,y:drag.view.y-(e.clientY-drag.y)*factor};
        fitOnResize=false;redraw();return;
    }
    const hit=drag.item;
    if(drag.tool!=='select'||!hit||hit.kind==='edge')return;
    const point=clientPoint(e.clientX,e.clientY), draft=clone(project);
    if(hit.kind==='point') draft.points[hit.index]=snap(point);
    else if(hit.kind==='object'){
        const o=draft.objects[hit.index];
        [o.x,o.y]=snap([o.x+point[0]-drag.start[0],o.y+point[1]-drag.start[1]]);
    } else {
        const edge=draft.edges[hit.edge], [a,b]=endpoints(draft,hit.edge),len=extent(a,b);
        const item=edge[hit.kind==='opening'?'openings':'equipment'][hit.index];
        const projected=((point[0]-a[0])*(b[0]-a[0])+(point[1]-a[1])*(b[1]-a[1]))/len;
        const original=((drag.start[0]-a[0])*(b[0]-a[0])+(drag.start[1]-a[1])*(b[1]-a[1]))/len;
        item.offset=Math.max(0,Math.min(len-(item.width??0),snap([item.offset+projected-original])[0]));
    }
    drag.draft=draft;redraw(draft);
});
function drawPoint(point) {
    if(project.closed){alertText('Otwórz obwód lub wybierz nowy projekt, aby dodać kolejny punkt.');return;}
    if(project.points.length>=3&&extent(point,project.points[0])<(view.w/(canvas.clientWidth||800))*17){
        edit(draft=>{draft.closed=true;draft.edges.push(plannerSide());},null);
        setTool('select');return;
    }
    if(project.points.length>=40){alertText('Osiągnięto limit 40 punktów.');return;}
    edit(draft=>{if(draft.points.length)draft.edges.push(plannerSide());draft.points.push(snap(point));},{kind:'point',index:project.points.length});
}
canvas.addEventListener('pointerup',e=>{
    pointers.delete(e.pointerId);
    if(pinch){pinch=null;return;}
    if(drag?.id!==e.pointerId)return;
    const end=drag;drag=null;
    if(end.draft)commit(end.draft,end.item);
    else if(end.tool==='draw'&&!end.moved)drawPoint(clientPoint(e.clientX,e.clientY));
});
canvas.addEventListener('pointercancel',e=>{pointers.delete(e.pointerId);pinch=null;drag=null;redraw();});
root.addEventListener('keydown',e=>{
    if(e.target.closest('input,select,textarea'))return;
    const undo=(e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='z';
    const redo=(e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='y';
    if(undo||redo){e.preventDefault();restoreFromHistory(redo||e.shiftKey?1:-1);}
    if(e.key==='Delete'&&selected){e.preventDefault();deleteSelected();}
    if(e.key==='Escape')setTool('select');
});
new ResizeObserver(()=>{
    if(!canvas.clientWidth||!canvas.clientHeight)return;
    if(fitOnResize)fit(false);
    else view.h=view.w*canvas.clientHeight/canvas.clientWidth;
    redraw();
}).observe(canvas);

function libraryEntries(){
    const saved=readStorage(libraryKey,[]);
    return Array.isArray(saved)?saved:[];
}
function refreshLibrary(value=''){
    const list=libraryEntries();
    optionEntries(by('planner-library'),[['','Zapisane projekty…'],...list.map(record=>[record.id,record.project.name])],value);
    by('planner-load-local').disabled=!by('planner-library').value;
    by('planner-delete-local').disabled=!by('planner-library').value;
}
function replaceProject(value) {
    if(in3d)toggle3d(false);
    setTool('select');
    return commit(clone(value),value.edges.length?{kind:'edge',index:0}:null,true);
}
const storageId=()=>Array.from(crypto.getRandomValues(new Uint32Array(2)),n=>n.toString(36)).join('-');
function saveLocal(value,original=null) {
    const id=storageId();
    const entries=libraryEntries();
    const source=original?JSON.stringify(original):'';
    const extras=original&&!entries.some(record=>JSON.stringify(record.project)===source)?[{id:storageId(),project:original}]:[];
    const next=[{id,project:value},...extras,...entries];
    if(next.length>20){alertText('Zwolnij miejsce na liście zapisanych projektów lub pobierz plik JSON.');return false;}
    if(!writeStorage(libraryKey,next)){
        alertText('Zapis przeglądarki jest niedostępny. Pobierz plik JSON projektu.');return false;
    }
    refreshLibrary(id);return true;
}
bindClick('planner-save-local',()=>{
    if(saveLocal(estimate?.project??project)){
        alertText('');
        by('planner-storage-status').textContent='Zapisano projekt „'+project.name+'” w tej przeglądarce.';
    }
});
bindClick('planner-restore',()=>{
    const saved=readStorage(lastKey,null);
    if(!saved){by('planner-storage-status').textContent='Na tym urządzeniu nie ma automatycznego zapisu.';return;}
    if(replaceProject(saved))by('planner-storage-status').textContent='Wczytano ostatni automatyczny zapis.';
});
bindClick('planner-duplicate',()=>{
    const original=estimate?.project??project, next=clone(original);
    next.name=Array.from(next.name).slice(0,28).join('')+' (kopia)';
    if(saveLocal(next,original)&&replaceProject(next))by('planner-storage-status').textContent='Otwarto kopię projektu. Oryginał zachowano w zapisach.';
});
bindChange('planner-library',()=>{
    by('planner-load-local').disabled=!by('planner-library').value;
    by('planner-delete-local').disabled=!by('planner-library').value;
});
bindClick('planner-load-local',()=>{
    const saved=libraryEntries().find(entry=>entry.id===by('planner-library').value);
    if(saved&&replaceProject(saved.project))by('planner-storage-status').textContent='Wczytano projekt „'+saved.project.name+'”.';
});
bindClick('planner-delete-local',()=>{
    const id=by('planner-library').value;
    if(!id){by('planner-storage-status').textContent='Wybierz zapis do usunięcia.';return;}
    if(writeStorage(libraryKey,libraryEntries().filter(entry=>entry.id!==id))){
        refreshLibrary();by('planner-storage-status').textContent='Usunięto zapis z listy.';
    }
});
bindChange('planner-import',async e=>{
    const file=e.target.files[0];e.target.value='';
    if(!file)return;
    const startingRevision=revision;
    try{
        if(file.size>131072)throw new Error('Plik projektu jest za duży.');
        const parsed=JSON.parse(await file.text());
        const response=await api('/api/planer',parsed);
        if(startingRevision===revision&&replaceProject(response.project)){
            by('planner-storage-status').textContent='Zaimportowano projekt „'+response.project.name+'”.';
        }
    }catch(error){alertText(error instanceof SyntaxError?'Plik nie zawiera poprawnego projektu JSON.':error.message);}
});

let lastCamera='perspective';
const webgl=by('planner-webgl');
function setMode(value){
    in3d=value;
    by('planner-mode-3d').setAttribute('aria-pressed',String(value));
    by('planner-mode-2d').setAttribute('aria-pressed',String(!value));
    by('planner-draw-tools').hidden=value;
    by('planner-3d-tools').hidden=!value;
    canvas.toggleAttribute('hidden',value);webgl.hidden=!value;
    if(value){
        by('planner-empty').hidden=true;
        by('planner-hint').textContent='Przeciągnij, aby obrócić model. Użyj kółka lub dwóch palców, aby zbliżyć.';
        by('planner-scale').textContent='Widok przestrzenny';
    } else fit();
}
async function toggle3d(enable) {
    if(!enable){setMode(false);setTool(tool);return;}
    if(in3d||loading3d)return;
    if(!estimate){alertText(calculating?'Zaczekaj na przeliczenie projektu.':'Utwórz poprawny przebieg, aby otworzyć model 3D.');return;}
    loading3d=true;by('planner-mode-3d').disabled=true;alertText('');
    try{
        if(!viewer){
            const {createViewer}=await import('./fence-3d.js?v=1005');
            viewer=createViewer(webgl);
        }
        if(!estimate)return;
        setMode(true);
        viewer.build(sceneData(estimate));
        viewer.view(lastCamera,activeEdge(),false);
        renderMotion();
    }catch{
        setMode(false);
        alertText('WebGL 2 jest niedostępny. Nadal możesz edytować rzut 2D i pobrać kosztorys.');
    }finally{
        loading3d=false;by('planner-mode-3d').disabled=false;
    }
}
function openingMotions(){
    return (estimate?.layout.runs??[]).flatMap(run=>run.bays.filter(bay=>bay.kind!=='span'&&bay.kind!=='gap')
        .map(bay=>({...bay,label:`${run.number}. ${settings.openings[bay.kind]} · ${meters(bay.offset)}${bay.blocked?' (kolizja)':''}`})));
}
function renderMotion(){
    const list=openingMotions();
    const value=by('planner-motion').value;
    optionEntries(by('planner-motion'),[['','Wybierz bramę lub furtkę'],...list.map(bay=>[bay.id,bay.label])],list.some(b=>b.id===value)?value:'');
    by('planner-motion-label').hidden=!list.length;
    by('planner-toggle-gate').hidden=!list.length;
    by('planner-toggle-gate').disabled=!by('planner-motion').value;
}
bindClick('planner-mode-2d',()=>toggle3d(false));
bindClick('planner-mode-3d',()=>toggle3d(true));
bindChange('planner-camera',e=>{lastCamera=e.target.value;viewer?.view(lastCamera,activeEdge());});
bindChange('planner-quality',e=>viewer?.quality(e.target.value));
bindChange('planner-dimensions',e=>viewer?.dimensions(e.target.checked));
bindChange('planner-environment',e=>viewer?.environment(e.target.checked));
bindChange('planner-motion',e=>{by('planner-toggle-gate').disabled=!e.target.value;});
bindClick('planner-toggle-gate',()=>{
    const id=by('planner-motion').value;
    if(!viewer?.toggleGate(id))alertText('W tym położeniu brakuje miejsca na otwarcie. Sprawdź uwagę pod kosztorysem.');
    else alertText('');
});
webgl.addEventListener('webglcontextlost',()=>{
    viewer?.destroy();viewer=null;toggle3d(false);
    alertText('Przeglądarka zatrzymała WebGL. Możesz kontynuować projekt w 2D lub ponownie uruchomić 3D.');
},true);
async function fullscreen() {
    try {
        if(document.fullscreenElement){await document.exitFullscreen();return;}
        if(viewport.classList.contains('planner-expanded')){setExpanded(false);return;}
        if(viewport.requestFullscreen&&document.fullscreenEnabled){await viewport.requestFullscreen();return;}
        setExpanded(true);
    } catch {setExpanded(true);}
}
function setExpanded(expanded) {
    viewport.classList.toggle('planner-expanded',expanded);
    document.body.classList.toggle('planner-modal-open',expanded);
    by('planner-exit-full').hidden=!expanded;
}
document.addEventListener('fullscreenchange',()=>{by('planner-exit-full').hidden=document.fullscreenElement!==viewport;});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&viewport.classList.contains('planner-expanded'))setExpanded(false);});
bindClick('planner-fullscreen',fullscreen);
bindClick('planner-exit-full',fullscreen);

function withEstimate(id,action) {
    bindClick(id,async()=>{
        if(!estimate)return;
        const button=by(id),version=revision,data=estimate;
        button.disabled=true;actionMessage('Przygotowuję…');
        try {
            await action(data,()=>version===revision);
        } catch(error) {
            actionMessage(error.message||'Operacja się nie powiodła. Spróbuj ponownie.');
        } finally {button.disabled=!estimate;}
    });
}
async function sceneImage(data){
    if(in3d&&viewer&&data===estimate)return viewer.image();
    const {createViewer}=await import('./fence-3d.js?v=1005');
    const stage=Object.assign(document.createElement('div'),{className:'planner-pdf-stage'});
    document.body.append(stage);
    let temporary;
    try {
        temporary=createViewer(stage);temporary.build(sceneData(data));temporary.dimensions(true);
        return temporary.image();
    } finally {temporary?.destroy();stage.remove();}
}
withEstimate('planner-share',async(data,fresh)=>{
    const share=await api('/api/planer/udostepnij',data.project);
    if(!fresh())return;
    const url=new URL(share.url,location.origin).href;
    setValue('planner-share-link',url);
    by('planner-share-label').hidden=false;
    by('planner-share-link').select();
    try {await navigator.clipboard.writeText(url);actionMessage('Skopiowano link ważny przez '+share.days+' dni.');}
    catch {actionMessage('Link ważny przez '+share.days+' dni. Skopiuj go z zaznaczonego pola.');}
});
withEstimate('planner-variants',async(data,fresh)=>{
    const result=await api('/api/planer/warianty',data.project);
    if(!fresh())return;
    const div=by('planner-variant-results');
    boxes(div,Object.values(result.variants).map(value=>[value.label+' · brutto',money(value.total)]));
    div.hidden=false;actionMessage('Warianty policzono według bieżących wymiarów i stawek.');
});
withEstimate('planner-export-json',data=>{
    saveFile(JSON.stringify(data.project,null,2),'application/json','autofence-plan-dzialki.json');
    actionMessage('Pobrano projekt JSON.');
});
withEstimate('planner-export-csv',data=>{
    saveFile(materialCsv(data),'text/csv;charset=utf-8','autofence-materialy-dzialki.csv');
    actionMessage('Pobrano zestawienie materiałów.');
});
withEstimate('planner-export-2d',async data=>{
    download(await planImage(data.project,settings,data),'autofence-rzut-2d.png');
    actionMessage('Pobrano rzut 2D.');
});
withEstimate('planner-export-3d',async data=>{
    let image;
    try{image=await sceneImage(data);}
    catch{throw new Error('Obraz 3D wymaga obsługi WebGL 2. Rzut 2D jest dostępny.');}
    download(image,'autofence-projekt-3d.png');
    actionMessage('Pobrano obraz 3D.');
});
withEstimate('planner-cost-pdf',async data=>{
    await exportPdf(data,settings);
    actionMessage('Pobrano kosztorys PDF.');
});
withEstimate('planner-project-pdf',async data=>{
    const model=await sceneImage(data).catch(()=>null);
    const plan=await planImage(data.project,settings,data);
    await exportPdf(data,settings,{technical:true,plan,model});
    actionMessage(model?'Pobrano projekt PDF.':'Pobrano projekt PDF z rzutem 2D. Obraz 3D wymaga WebGL 2.');
});
by('planner-transfer-form').addEventListener('submit',e=>{if(!estimate)e.preventDefault();});

if(matchMedia('(max-width: 810px)').matches)root.querySelectorAll('.planner-pane').forEach(pane=>{pane.open=false;});
refreshLibrary();
setTool('select');
fit(false);
showProject();
