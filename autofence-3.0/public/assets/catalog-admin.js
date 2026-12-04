const rate=document.querySelector('#admin-rate-key');
if(rate)rate.onchange=()=>{
    const selected=rate.selectedOptions[0].dataset;
    const amount=rate.form.elements.amount;
    amount.value=selected.value;amount.step=selected.unit==='cents'?'0.01':'1';
    document.querySelector('#admin-rate-unit').textContent=selected.unit==='percent'?'Stawka (%)':selected.unit==='cents'?'Wartość w PLN':'Wartość w pełnych PLN';
};
for(const button of document.querySelectorAll('[data-copy-media]')){
    button.onclick=async()=>{
        try{await navigator.clipboard.writeText(button.dataset.copyMedia);button.textContent='Skopiowano';}
        catch{button.nextElementSibling.select();}
    };
}
