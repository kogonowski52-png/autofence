export function combEditor(root, models, onChange) {
    const inputs=[...root.querySelectorAll('[data-comb-field]')];
    const dimensions=new Set(['w','d','spacing']);
    const defaults=id=>{
        const [,w,d,spacing,rail,post]=models[id]??models.standard;
        return {w,d,spacing,rail,post};
    };
    function load(settings){
        for(const input of inputs)input.value=settings[input.dataset.combField];
    }
    function show(active,masonry){
        root.hidden=!active;
        root.querySelector('[data-comb-post]').hidden=masonry;
        for(const input of inputs)input.disabled=!active;
    }
    if(onChange)root.addEventListener('change',event=>{
        if(event.target.matches('[data-comb-field]')&&inputs.every(input=>input.checkValidity())){
            onChange(Object.fromEntries(inputs.map(input=>[input.dataset.combField,dimensions.has(input.dataset.combField)?Number(input.value):input.value])));
        }
    });
    return {load,show,defaults};
}
