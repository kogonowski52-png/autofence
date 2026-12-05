const keys={favorites:'af-sales-favorites-v1',compare:'af-sales-compare-v1',cart:'af-sales-cart-v1'};
const format=new Intl.NumberFormat('pl-PL',{style:'currency',currency:'PLN'});
export const price=value=>value===null?'Wycena indywidualna':format.format(value/100);
export function element(tag,text='',attrs={}) {
    const node=document.createElement(tag);
    if(text!=='')node.textContent=text;
    for(const [name,value] of Object.entries(attrs))node.setAttribute(name,String(value));
    return node;
}
function read(key,fallback){
    try{return JSON.parse(localStorage.getItem(keys[key]))??fallback;}catch{return fallback;}
}
export function write(key,value){
    try{localStorage.setItem(keys[key],JSON.stringify(value));}
    catch{announce('Brakuje miejsca na zapis w tej przeglądarce.');return false;}
    document.dispatchEvent(new CustomEvent('af-sales-change',{detail:key}));
    return true;
}
export function list(key){
    const items=read(key,[]);
    return Array.isArray(items)?items.filter(item=>typeof item==='string'):[];
}
export function cart(){
    const saved=read('cart',{});
    return {items:Array.isArray(saved.items)?saved.items:[],distance:saved.distance??'0',discount:saved.discount??0,kits:saved.kits??[]};
}
export function announce(message){
    const status=document.querySelector('[data-sales-message]');
    if(status){status.textContent=message; status.hidden=false;}
}
export function addCart(item,{editing='',silent=false}={}){
    const state=cart();
    const match=editing?state.items.find(line=>line.id===editing):state.items.find(line=>line.kind==='product'&&item.kind==='product'&&line.sku===item.sku&&line.variant===item.variant);
    if(match){
        if(editing)Object.assign(match,item);
        else match.qty=String(Math.min(1000,Number(match.qty)+Number(item.qty??1)));
    }else{
        if(state.items.length>=40){announce('Koszyk ma limit 40 pozycji.');return false;}
        const id=globalThis.crypto?.randomUUID?.()??String(Date.now())+Math.random().toString().slice(2);
        state.items.push({id,qty:'1',labor:false,...item});
    }
    if(!write('cart',state))return false;
    if (!editing) document.dispatchEvent(new Event('af-cart-added'));
    if(!silent)announce(editing?'Zapisano edycję pozycji koszyka.':'Dodano do koszyka wyceny.');
    return true;
}
export function editingCart(kind){
    const id=new URLSearchParams(location.search).get('koszyk');
    return id?cart().items.find(item=>item.id===id&&item.kind===kind):null;
}
export async function fetchProducts(ids){
    if(!ids.length)return [];
    const reply=await fetch('/api/katalog/produkty?'+new URLSearchParams({produkty:ids.join(',')}));
    if(!reply.ok)throw new Error('Nie można odczytać danych katalogu.');
    return reply.json();
}
