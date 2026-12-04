const numberLabel=(mm)=>String(mm/10).replace('.',',')+' cm';

export function initJoniecEditor(root,catalog,defaults,onEdit){
    const inputs=[...root.querySelectorAll('[data-joniec-field]')];
    const fields=Object.fromEntries(inputs.map(input=>[input.dataset.joniecField,input]));
    const editableNumbers=new Set(['post_layers','base_layers','footing_width','footing_depth','vertical_rods','horizontal_rods',
        'vertical_diameter','horizontal_diameter','intercom','letterbox','lighting','post_litres','base_litres']);
    const options=(select,items,value)=>{
        select.replaceChildren(...items.map(([id,label])=>new Option(label,id)));
        select.value=items.some(([id])=>id===value)?value:items[0][0];
    };
    const pieces=ids=>ids.map(id=>[id,id+' · '+catalog.blocks[id].slice(0,3).join(' × ')+' mm']);
    function refresh(values){
        const system=catalog.systems[values.system];
        options(fields.post_sku,pieces(system.posts),values.post_sku);
        options(fields.base_sku,pieces(system.base),values.base_sku);
        const skus=[fields.post_sku.value,fields.base_sku.value];
        options(fields.masonry_color,system.colors.filter(color=>skus.every(id=>!catalog.limited_colors[id]||catalog.limited_colors[id].includes(color)))
            .map(color=>[color,catalog.colors[color][0]]),values.masonry_color);
        options(fields.cap_color,[['matched','Dopasowany do bloczków'],...system.colors.filter(color=>{
            return skus.every(id=>!catalog.cap_colors[catalog.blocks[id][3]]||catalog.cap_colors[catalog.blocks[id][3]].includes(color));
        }).map(color=>[color,catalog.colors[color][0]])],values.cap_color);
        const [w,d,h,cap]=catalog.blocks[fields.post_sku.value];
        const [,,baseH,baseCap]=catalog.blocks[fields.base_sku.value];
        const rotate=fields.orientation.value==='across';
        const postHeight=Number(fields.post_layers.value)*h+(fields.post_cap.value==='none'?0:catalog.caps[cap][2]);
        const baseHeight=Number(fields.base_layers.value)*baseH+(fields.base_layers.value==='0'||fields.base_cap.value==='none'?0:catalog.caps[baseCap][2]);
        root.querySelector('[data-joniec-dimensions]').textContent='Słupek '+numberLabel(rotate?d:w)+' × '+numberLabel(rotate?w:d)
            +' · wysokość '+numberLabel(postHeight)+' · podmurówka '+numberLabel(baseHeight)
            +(fields.post_cap.value==='none'?'':' · daszek '+cap);
        root.querySelector('[data-joniec-source]').href=system.source;
        root.querySelector('[data-joniec-field=gate_infill]').parentElement.hidden=!['wall','none'].includes(fields.infill.value);
        if(fields.base_layers.value!=='0'||fields.infill.value==='wall')fields.footing.value='strip';
        for(const [key,sku] of [['post_litres',skus[0]],['base_litres',skus[1]]]){
            const capacity=catalog.chambers[sku];
            fields[key].readOnly=capacity!==undefined;
            fields[key].placeholder=capacity===undefined?'':String(capacity)+' l · CAD';
            if(capacity!==undefined)fields[key].value='';
        }
    }
    function read(){
        return Object.fromEntries(inputs.map(input=>{
            const key=input.dataset.joniecField;
            return [key,editableNumbers.has(key)&&input.value!==''?Number(input.value):input.value];
        }));
    }
    function load(value){
        const data={...defaults.horizon,...value};
        for(const [key,input] of Object.entries(fields)){
            if(['post_sku','base_sku','masonry_color','cap_color'].includes(key))continue;
            input.value=data[key];
        }
        refresh(data);
    }
    function show(enabled){
        root.hidden=!enabled;
        for(const input of inputs)input.disabled=!enabled;
    }
    root.addEventListener('change',event=>{
        if(!event.target.matches('[data-joniec-field]'))return;
        if(event.target===fields.system){
            const newSystem=fields.system.value;
            load({...read(),...defaults[newSystem]});
        } else {
            if(event.target===fields.post_sku)fields.post_litres.value='';
            if(event.target===fields.base_sku)fields.base_litres.value='';
            refresh(read());
        }
        onEdit?.(read());
    });
    return {load,show,read};
}
