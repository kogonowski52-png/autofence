import {exportPlannerCanvas,meters} from './planner-canvas.js?v=joniec';

const number=new Intl.NumberFormat('pl-PL',{maximumFractionDigits:3});
const money=cents=>numberMoney(cents)+' zł';
const numberMoney=cents=>(cents/100).toLocaleString('pl-PL',{minimumFractionDigits:2,maximumFractionDigits:2});
const groups={materials:'Przęsła, słupki i mocowania',foundation:'Podmurówki',access:'Bramy, furtki i szlabany',
    motor:'Napędy',equipment:'Wyposażenie',labor:'Robocizna',prep:'Przygotowanie terenu',transport:'Transport'};

export function download(url,name) {
    Object.assign(document.createElement('a'),{href:url,download:name}).click();
    if (name.endsWith('.pdf')) document.dispatchEvent(new Event('af-pdf-download'));
}
export function saveFile(content,type,name) {
    const url=URL.createObjectURL(new Blob([content],{type}));
    download(url,name);
    setTimeout(()=>URL.revokeObjectURL(url),4000);
}
export function materialCsv(estimate) {
    const values=[
        ['Odcinek','Pozycja','Ilość','Jednostka','Netto za jednostkę PLN','Wartość netto PLN'],
        ...estimate.items.map(line=>[line.edge||'Całość',line.label,line.quantity,line.unit,line.unpriced?'Do wyceny':line.included?'W cenie':(line.price/100).toFixed(2),line.unpriced||line.included?'':(line.amount/100).toFixed(2)]),
        ['', 'Suma netto','','','',(estimate.net/100).toFixed(2)],
        ['', 'VAT '+estimate.vat_rate+'%','','','',(estimate.vat/100).toFixed(2)],
        ['', 'Suma brutto','','','',(estimate.total/100).toFixed(2)],
    ];
    return '\uFEFF'+values.map(row=>row.map(value=>'"'+String(value).replaceAll('"','""')+'"').join(';')).join('\r\n');
}
export async function planImage(project,options,estimate) {
    const plan=exportPlannerCanvas(project,options,estimate);
    const xml=new XMLSerializer().serializeToString(plan);
    const src='data:image/svg+xml;charset=utf-8,'+encodeURIComponent(xml);
    const img=Object.assign(new Image(),{src});
    await img.decode();
    const canvas=Object.assign(document.createElement('canvas'),{width:1600,height:1040});
    canvas.getContext('2d').drawImage(img,0,0);
    return canvas.toDataURL('image/png');
}

let library;
export function pdfLibrary() {
    if(!library){
        const script=window.jspdf?Promise.resolve():new Promise((resolve,reject)=>{
            const element=Object.assign(document.createElement('script'),{src:'/assets/jspdf.umd.min.js',onload:resolve,onerror:reject});
            document.head.append(element);
        });
        const font=fetch('/assets/DejaVuSans.ttf').then(async response=>{
            if(!response.ok)throw new Error('Nie można wczytać czcionki PDF.');
            const blob=await response.blob();
            return new Promise((resolve,reject)=>{
                const reader=new FileReader();
                reader.onload=()=>resolve(reader.result.split(',')[1]);
                reader.onerror=reject;
                reader.readAsDataURL(blob);
            });
        });
        library=Promise.all([script,font]).then(([,data])=>data).catch(error=>{library=null;throw error;});
    }
    return library;
}

export async function exportPdf(estimate, options, {technical=false, plan=null, model=null}={}) {
    const font=await pdfLibrary();
    const doc=new window.jspdf.jsPDF({unit:'mm',format:'a4',compress:true,putOnlyUsedFonts:true});
    const [pageWidth,pageHeight]=[210,297],left=15,width=180;
    let y;
    doc.addFileToVFS('AutoFence.ttf',font);
    doc.addFont('AutoFence.ttf','AutoFence','normal');
    doc.setFont('AutoFence');
    doc.setProperties({title:estimate.project.name,subject:'Projekt ogrodzenia działki',creator:'AutoFence 3.0 Build 1005'});
    function header(first=false){
        if(!first)doc.addPage();
        doc.setFillColor(30,38,46);doc.rect(0,0,pageWidth,22,'F');
        doc.setFontSize(18);doc.setTextColor(255,255,255);
        doc.text('Auto',left,14);doc.setTextColor(255,126,54);doc.text('Fence',left+15,14);
        doc.setFontSize(9);doc.setTextColor(255,255,255);
        doc.text('Smart Property Planner',pageWidth-left,13,{align:'right'});
        doc.setTextColor(30,38,46);
        y=33;
    }
    function textLine(value,size=9,color=[30,38,46]){
        doc.setTextColor(...color);
        doc.setFontSize(size);
        const lines=doc.splitTextToSize(value,width);
        if(y+lines.length*(size*.49+1)>278)header();
        doc.text(lines,left,y);
        y+=lines.length*(size*.49+1);
    }
    function section(label) {
        y+=4;textLine(label,14);
        doc.setDrawColor(239,110,42); doc.line(left,y-3,left+24,y-3);y+=3;
    }
    function picture(image) {
        const {width:w,height:h}=doc.getImageProperties(image);
        const scale=Math.min(width/w,123/h);
        if(y+h*scale>278)header();
        doc.addImage(image,'PNG',left,y,w*scale,h*scale,undefined,'FAST');
        y+=h*scale+8;
    }
    function grid(columns,rows){
        const totalWidth=columns.reduce((sum,c)=>sum+c[1],0);
        const fontSize=8,lineHeight=4;
        function heading() {
            if(y>263)header();
            doc.setFontSize(fontSize);
            doc.setFillColor(230,235,239);doc.rect(left,y-4,totalWidth,7,'F');
            doc.setTextColor(30,38,46);
            let x=left;
            for(const [label,w] of columns){doc.text(label,x+2,y);x+=w;}
            y+=7;
        }
        heading();
        doc.setDrawColor(216,223,227);
        for(const [i,row] of rows.entries()){
            const cells=row.map((value,j)=>doc.splitTextToSize(String(value),columns[j][1]-4));
            const height=Math.max(...cells.map(parts=>parts.length))*lineHeight+3;
            if(y+height>278){header();heading();}
            if(i%2===0){doc.setFillColor(247,249,250);doc.rect(left,y-4,totalWidth,height,'F');}
            let x=left;
            cells.forEach((value,k)=>{doc.text(value,x+2,y);x+=columns[k][1];});
            y+=height;
        }
        y+=3;
    }
    function summary(){
        textLine('Obwód / długość przebiegu   '+meters(estimate.perimeter_cm));
        textLine('Długość przęseł bez otworów   '+meters(estimate.layout.span_cm));
        if(estimate.area_m2!==null)textLine('Powierzchnia   '+number.format(estimate.area_m2)+' m²');
    }
    function totals(){
        grid([['Składnik wyceny',114],['Kwota',66]],[
            ...Object.entries(estimate.groups).filter(([,v])=>v).map(([k,v])=>[groups[k],money(v)]),
            ['Razem netto',money(estimate.net)],['VAT '+estimate.vat_rate+'%',money(estimate.vat)],
            ['Razem brutto',money(estimate.total)],
        ]);
    }

    header(true);
    y=technical?45:33;
    textLine(technical?'Projekt ogrodzenia działki':'Kosztorys ogrodzenia działki',technical?22:17);
    textLine(estimate.project.name,15);
    textLine('Dane projektowe · '+new Intl.DateTimeFormat('pl-PL',{dateStyle:'long',timeZone:'Europe/Warsaw'}).format(new Date()));
    textLine(options.demo?'Wycena orientacyjna · stawki demonstracyjne · PLN':'Wycena orientacyjna · PLN');
    y+=5;
    summary();
    if(technical){
        section('Wizualizacja 3D');
        if(model)picture(model);
        else textLine('Do wygenerowania obrazu 3D potrzebna jest obsługa WebGL 2 w przeglądarce.');
        if(options.contact.length)textLine('Kontakt  '+options.contact.join('  ·  '),9);
        header();
        section('Rzut techniczny 2D');
        if(plan)picture(plan);
    }
    section('Odcinki i technologie');
    grid([['Bok',15],['Technologia i model',73],['Długość',24],['Pola / przęsła',24],['Netto',44]],
        estimate.sides.map((side,i)=>{
            const edge=estimate.project.edges[i];
            const model=options.models[edge.type][edge.model];
            const name=side.construction??side.label;
            return [side.number,side.enabled?name+' · '+model+' · RAL '+edge.color+' · '+meters(edge.height):'Bez ogrodzenia',
                meters(side.cm),side.light_m??meters(side.span_cm),money(side.net)];
        }));
    if(estimate.layout.warnings.length){
        section('Uwagi do projektu');
        estimate.layout.warnings.forEach(warning=>textLine(warning,8));
    }
    section('Podsumowanie finansowe');
    totals();
    section('Zestawienie materiałów i robocizny');
    grid([['Bok',12],['Pozycja',79],['Ilość',22],['Cena netto',33],['Wartość netto',34]],
        estimate.items.map(line=>[line.edge||'—',line.label,number.format(line.quantity)+' '+line.unit,line.unpriced?'Do wyceny':line.included?'W cenie':money(line.price),line.unpriced||line.included?'—':money(line.amount)]));
    textLine('Wymiary, warunki gruntowe i położenie wyposażenia wymagają potwierdzenia przed zamówieniem.',8);
    if(options.contact.length)textLine('Kontakt  '+options.contact.join('  ·  '),8);
    const pages=doc.getNumberOfPages();
    for(let i=1;i<=pages;i++){
        doc.setPage(i);doc.setFontSize(8);doc.setTextColor(76,92,102);
        doc.text('AutoFence 3.0 · Build 1005',left,pageHeight-10);
        doc.text(i+' / '+pages,pageWidth-left,pageHeight-10,{align:'right'});
    }
    doc.save(technical?'autofence-projekt-dzialki.pdf':'autofence-kosztorys-dzialki.pdf');
    document.dispatchEvent(new Event('af-pdf-download'));
}
