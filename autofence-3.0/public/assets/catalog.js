import {addCart,announce,cart,element,fetchProducts,list,price,write} from './sales-state.js?v=1008.5';

let modal=document.querySelector('#sales-dialog');
const content=()=>modal.querySelector('[data-dialog-content]');
function show(title){
    content().replaceChildren(element('h2',title));
    if(!modal.open)modal.showModal();
}
function update(){
    const groups={compare:list('compare'),favorites:list('favorites'),cart:cart().items};
    for(const count of document.querySelectorAll('[data-sales-count]'))count.textContent=groups[count.dataset.salesCount].length||'';
    for(const box of document.querySelectorAll('[data-compare]'))box.checked=groups.compare.includes(box.dataset.compare);
    for(const button of document.querySelectorAll('[data-favorite]')){
        const favorite=groups.favorites.includes(button.dataset.favorite);
        button.setAttribute('aria-pressed',String(favorite));button.setAttribute('aria-label',favorite?'Usuń z ulubionych':'Dodaj do ulubionych');
        button.textContent=favorite?'♥':'♡';
    }
}
function toggle(kind,sku,max){
    const items=list(kind);
    const index=items.indexOf(sku);
    if(index>=0)items.splice(index,1);
    else if(items.length>=max){announce(kind==='compare'?'Możesz porównać maksymalnie cztery produkty.':'Osiągnięto limit ulubionych.');update();return;}
    else items.push(sku);
    write(kind,items);
}
function itemHeader(product){
    const article=element('article','','class' in product?{class:product.class}:{});
    article.append(element('img','',{src:product.image,alt:product.alt,width:300,height:180}),element('h3'));
    article.lastChild.append(element('a',product.name,{href:product.url}));
    return article;
}
async function quick(sku){
    show('Szybki podgląd');
    try{
        const [product]=await fetchProducts([sku]);
        if(!product)throw new Error('Produkt został wycofany.');
        const article=itemHeader(product);
        article.append(element('p',product.intro),element('strong',price(product.gross)+(product.gross===null?'':' brutto / '+product.unit)));
        const details=element('dl');
        for(const [key,value] of Object.entries(product.features))details.append(element('dt',key),element('dd',value));
        article.append(details,element('a','Pełna karta produktu',{href:product.url,class:'text-link'}),
            element('button','Dodaj do wyceny',{type:'button',class:'button','data-add-product':sku,'data-product-tool':product.tool??'','data-product-kind':product.kind}));
        content().append(article);
    }catch(error){content().append(element('p',error.message,{role:'status'}));}
}
async function favorites(){
    show('Ulubione produkty');
    try{
        const rows=await fetchProducts(list('favorites').slice(0,24));
        if(!rows.length)content().append(element('p','Dodaj produkty z kart katalogu.'));
        const grid=element('div','',{class:'catalog-dialog-grid'});
        for(const product of rows){
            const article=itemHeader(product);
            article.append(element('button','Usuń z ulubionych',{class:'studio-button',type:'button','data-remove-favorite':product.sku}));grid.append(article);
        }
        content().append(grid);
    }catch(error){content().append(element('p',error.message));}
}
if(modal){
    modal.querySelector('[data-close-sales]').onclick=()=>modal.close();
    modal.addEventListener('click',event=>{if(event.target===modal)modal.close();});
}
document.addEventListener('click',event=>{
    const target=event.target.closest('button,a[data-catalog-photo]');
    if(!target)return;
    const data=target.dataset;
    if(data.favorite)toggle('favorites',data.favorite,24);
    if(data.removeFavorite){toggle('favorites',data.removeFavorite,24);favorites();}
    if(data.showFavorites!==undefined)favorites();
    if(data.quickView)quick(data.quickView);
    if(data.catalogPhoto){
        event.preventDefault();show('Zdjęcie produktu');
        content().append(element('img','',{src:data.catalogPhoto,alt:target.querySelector('img')?.alt??'',class:'catalog-zoom-image'}));
    }
    if(data.addProduct){
        if(data.productKind==='kit'&&data.productTool){location.href=data.productTool;return;}
        addCart({kind:'product',sku:data.addProduct,variant:data.productVariant??''});
    }
});
document.addEventListener('change',event=>{
    if(event.target.matches('[data-compare]'))toggle('compare',event.target.dataset.compare,4);
    if(event.target.matches('[data-catalog-sort]'))event.target.form.requestSubmit();
});
document.addEventListener('af-sales-change',update);
window.addEventListener('storage',update);
update();

const input=document.querySelector('#catalog-query');
if(input){
    const target=document.querySelector('#catalog-suggestions');
    let delay,request;
    input.oninput=()=>{
        clearTimeout(delay);request?.abort();
        const term=input.value.trim();
        target.hidden=true;
        if(term.length<2)return;
        delay=setTimeout(async()=>{
            request=new AbortController();
            try{
                const reply=await fetch('/api/katalog/podpowiedzi?'+new URLSearchParams({q:term}),{signal:request.signal});
                const rows=await reply.json();
                if(input.value.trim()!==term||!Array.isArray(rows))return;
                target.replaceChildren(...rows.map(row=>{const li=element('li');li.append(element('a',row.name,{href:row.url}));return li;}));
                target.hidden=!rows.length;
            }catch{}
        },145);
    };
    input.addEventListener('keydown',e=>{
        if(e.key==='Escape')target.hidden=true;
        if(e.key==='ArrowDown'&&!target.hidden){e.preventDefault();target.querySelector('a')?.focus();}
    });
    document.addEventListener('click',event=>{if(!event.target.closest('.catalog-search'))target.hidden=true;});
}

const compare=document.querySelector('#compare-output');
if(compare){
    const hide=document.querySelector('#compare-hide-same');
    async function render(){
        const items=list('compare');
        if(!items.length){compare.replaceChildren(element('p','Wybierz do czterech produktów i zaznacz „Porównaj” na ich kartach.'));return;}
        try{
            const products=await fetchProducts(items);
            if(JSON.stringify(items)!==JSON.stringify(list('compare')))return;
            if(!products.length){compare.replaceChildren(element('p','Wybrane produkty nie są już widoczne w katalogu.'));return;}
            const table=element('table','',{class:'comparison-table'}),head=element('tr');
            head.append(element('th','Parametr',{scope:'col'}));
            for(const p of products){
                const th=element('th','',{scope:'col'});th.append(itemHeader(p),element('button','Usuń',{type:'button',class:'studio-button','data-delete-compare':p.sku}));head.append(th);
            }
            table.append(element('thead'));table.tHead.append(head);
            const body=element('tbody');
            const order=[...new Set(products.flatMap(p=>Object.keys(p.features)))];
            const metrics=[['Cena brutto',p=>price(p.gross)+(p.gross===null?'':' / '+p.unit)],['Montaż netto',p=>price(p.labor)],
                ...order.map(key=>[key,p=>p.features[key]??'—'])];
            for(const [label,read] of metrics){
                const values=products.map(read),different=new Set(values).size>1;
                if(hide.checked&&!different)continue;
                const tr=element('tr','',{class:different?'comparison-difference':''});
                tr.append(element('th',label,{scope:'row'}),...values.map(value=>element('td',value)));body.append(tr);
            }
            table.append(body);compare.replaceChildren(table);
        }catch(error){compare.replaceChildren(element('p',error.message,{role:'status'}));}
    }
    compare.addEventListener('click',event=>{const code=event.target.closest('[data-delete-compare]')?.dataset.deleteCompare;if(code)toggle('compare',code,4);});
    document.addEventListener('af-sales-change',event=>{if(event.detail==='compare')render();});hide.onchange=render;render();
}
