import {addCart,announce,cart,element,price,write} from './sales-state.js?v=1008.5';
import {pdfLibrary} from './planner-documents.js?v=1008.5';

const root=document.querySelector('#sales-cart');
const by=id=>document.getElementById(id);
let request, result;
const kit=by('basket-kit')?JSON.parse(by('basket-kit').textContent):null;
if(kit){
    const stored=cart();
    if(!stored.kits.includes(kit.key)&&stored.items.length+kit.parts.length<=40){
        for(const [sku,qty] of kit.parts)addCart({kind:'product',sku,variant:'',qty:String(qty)},{silent:true});
        const loaded=cart();loaded.kits=[...loaded.kits,kit.key];write('cart',loaded);
    }
    const notice=by('catalog-kit-notice');
    const again=element('button','Dodaj zestaw ponownie',{type:'button',class:'studio-button'});
    again.onclick=()=>{for(const [sku,qty] of kit.parts)addCart({kind:'product',sku,variant:'',qty:String(qty)},{silent:true});refresh();};notice.append(' ',again);
}
function revise(update){const state=cart();update(state);write('cart',state);refresh();}
function editorUrl(line,item){
    if(item.kind==='product')return line.url;
    const link=new URL(line.url,location.origin);
    link.searchParams.set('koszyk',item.id);return link.pathname+link.search;
}
function rows(state,data){
    return state.items.map((stored,index)=>{
        const line=data?.items[index];
        const row=element('article','',{class:'basket-row'});
        const head=element('div','',{class:'basket-row-head'});
        head.append(element('h3',line?.label??stored.sku??'Zapisana konfiguracja'));
        const remove=element('button','Usuń',{class:'studio-button',type:'button'});
        remove.onclick=()=>revise(cart=>{cart.items.splice(index,1);if(!cart.items.length)cart.kits=[];});
        head.append(remove);row.append(head);
        const fields=element('div','',{class:'basket-row-fields'});
        const label=element('label','Ilość'+(line?' ('+line.unit+')':''));
        const step=line?.unit?.startsWith('m')?'.01':'1';
        const input=element('input','',{type:'number',min:step,max:1000,step,value:stored.qty,required:''});
        input.onchange=()=>{if(input.reportValidity())revise(cart=>{cart.items[index].qty=input.value;});};
        label.append(input);fields.append(label);
        if(line?.variants&&Object.keys(line.variants).length){
            const label=element('label','Wariant');const select=element('select');
            select.append(new Option('Podstawowy',''),...Object.entries(line.variants).map(([v,label])=>new Option(label,v)));
            select.value=stored.variant??'';
            select.onchange=()=>revise(cart=>{cart.items[index].variant=select.value;});label.append(select);fields.append(label);
        }
        if(line?.labor_allowed){
            const label=element('label','',{class:'basket-check'}), check=element('input','',{type:'checkbox'});check.checked=stored.labor;
            check.onchange=()=>revise(cart=>{cart.items[index].labor=check.checked;});label.append(check,' Dolicz montaż');fields.append(label);
        }
        if(line){
            const total=line.materials+line.labor+line.transport;
            fields.append(element('strong',line.pending?(total?price(total)+' + indywidualna wycena':'Wycena indywidualna'):price(total)+' netto'));
            fields.append(element('a',stored.kind==='product'?'Parametry produktu':'Edytuj parametry',{href:editorUrl(line,stored),class:'text-link'}));
        }
        row.append(fields);return row;
    });
}
async function refresh(){
    request?.abort();request=new AbortController();const active=request;
    const state=cart();
    by('basket-distance').value=state.distance;
    if(by('basket-discount'))by('basket-discount').value=String(state.discount);
    by('basket-error').hidden=true;
    by('basket-empty').hidden=state.items.length>0;
    by('basket-transfer').disabled=by('basket-pdf').disabled=true;
    root.setAttribute('aria-busy','true');
    try{
        const response=await fetch('/api/koszyk',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(state),signal:active.signal});
        const data=await response.json();
        if(!response.ok)throw new Error(data.error??'Nie udało się przeliczyć koszyka.');
        if(request!==active)return;
        result=data;
        by('basket-rows').replaceChildren(...rows(state,data));
        const totals=[['Materiały',price(data.materials)],['Robocizna',price(data.labor)],['Transport',price(data.transport)]];
        if(data.rebate)totals.push(['Rabat','−'+price(data.rebate)]);
        totals.push(['Netto',price(data.net)],['VAT '+data.vat_rate+'%',price(data.vat)],[data.pending?'Brutto · wycenione pozycje':'Brutto',price(data.total)]);
        by('basket-totals').replaceChildren(...totals.map(([label,value])=>{const div=element('div');div.append(element('dt',label),element('dd',value));return div;}));
        by('basket-pending').hidden=!data.pending;
        by('basket-pending').textContent=`Pozycje wymagające indywidualnej wyceny: ${data.pending}.`;
        by('basket-quote-data').value=JSON.stringify(data.snapshot);
        by('basket-transfer').disabled=by('basket-pdf').disabled=!data.items.length;
    }catch(error){
        if(request!==active||error.name==='AbortError')return;
        by('basket-rows').replaceChildren(...rows(state));
        by('basket-totals').replaceChildren();by('basket-pending').hidden=true;
        by('basket-error').textContent=error.message;by('basket-error').hidden=false;
    }finally{if(request===active)root.removeAttribute('aria-busy');}
}
by('basket-distance').onchange=e=>{if(e.target.checkValidity())revise(state=>{state.distance=e.target.value||'0';});};
if(by('basket-discount'))by('basket-discount').onchange=e=>revise(state=>{state.discount=Number(e.target.value);});
by('basket-pdf').onclick=async()=>{
    const saved=result;
    try{
        const font=await pdfLibrary();
        const doc=new window.jspdf.jsPDF({unit:'mm',format:'a4',compress:true});
        doc.addFileToVFS('AutoFence.ttf',font);doc.addFont('AutoFence.ttf','AutoFence','normal');doc.setFont('AutoFence');
        let y=22;
        function block(text,size=10){
            doc.setFontSize(size);
            const lines=doc.splitTextToSize(text,180),height=lines.length*(size*.42+1)+3;
            if(y+height>275){doc.addPage();y=22;}
            doc.text(lines,15,y);y+=height;
        }
        doc.setTextColor('#983f12');block('AutoFence · Koszyk wyceny',19);doc.setTextColor('#252e37');
        block('Zestawienie do indywidualnej oferty handlowej',10);
        for(const row of saved.items)block(`${row.qty} ${row.unit} · ${row.label} · ${row.pending?'Wycena indywidualna':price(row.materials+row.labor+row.transport)+' netto'}`);
        y+=4;
        for(const [label,value] of [['Materiały',saved.materials],['Robocizna',saved.labor],['Transport',saved.transport],
            ['Rabat',saved.rebate],['Netto',saved.net],['VAT '+saved.vat_rate+'%',saved.vat],[saved.pending?'Brutto pozycji wycenionych':'Brutto',saved.total]])block(label+'   '+price(value));
        doc.save('autofence-koszyk-wyceny.pdf');
    }catch{announce('Nie udało się przygotować PDF.');}
};
refresh();
