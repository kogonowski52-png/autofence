const SVG = 'http://www.w3.org/2000/svg';
const format = new Intl.NumberFormat('pl-PL',{maximumFractionDigits:2});
export const meters = cm => format.format(cm / 100) + ' m';
export const extent = (a,b) => Math.round(Math.hypot(b[0]-a[0],b[1]-a[1]));
export const plannerSide = () => ({enabled:true,type:'panelowe-3d',model:'standard',height:150,color:'7016',module:250,
    post:60,foundation:'none',base_height:20,labor:true,ground:'level',openings:[],equipment:[]});

export function templateProject(kind,width,depth,name) {
    const n = Math.round;
    const points = {
        rectangle: [[0,0],[width,0],[width,depth],[0,depth]],
        square: [[0,0],[width,0],[width,width],[0,width]],
        l: [[0,0],[width,0],[width,n(depth*.45)],[n(width*.54),n(depth*.45)],[n(width*.54),depth],[0,depth]],
        u: [[0,0],[width,0],[width,depth],[n(width*.72),depth],[n(width*.72),n(depth*.44)],[n(width*.28),n(depth*.44)],[n(width*.28),depth],[0,depth]],
        trapezoid: [[0,0],[width,0],[n(width*.84),depth],[n(width*.16),depth]],
        irregular: [[0,n(depth*.11)],[n(width*.38),0],[width,n(depth*.16)],[n(width*.88),n(depth*.78)],[n(width*.52),depth],[0,n(depth*.8)]],
        line: [[0,0],[width,0]], blank: [],
    }[kind];
    const closed = !['line','blank'].includes(kind);
    const edges = Array.from({length: Math.max(0,points.length-(closed?0:1))},plannerSide);
    return {version:1,name,closed,points,edges,objects:[],distance:0};
}

export const endpoints = (project,i) => [project.points[i],project.points[(i+1)%project.points.length]];
const orientation=(a,b,c)=>Math.sign((b[0]-a[0])*(c[1]-a[1])-(b[1]-a[1])*(c[0]-a[0]));
const contains=(a,b,p)=>orientation(a,b,p)===0&&p[0]>=Math.min(a[0],b[0])&&p[0]<=Math.max(a[0],b[0])&&p[1]>=Math.min(a[1],b[1])&&p[1]<=Math.max(a[1],b[1]);
const crosses=(a,b,c,d)=>(orientation(a,b,c)*orientation(a,b,d)<0&&orientation(c,d,a)*orientation(c,d,b)<0)
    ||contains(a,b,c)||contains(a,b,d)||contains(c,d,a)||contains(c,d,b);

export function localError(project,minimum) {
    if (project.points.some(point=>point.some(v=>!Number.isInteger(v)||Math.abs(v)>500000))) return 'Punkt znajduje się poza obszarem planera.';
    let total=0;
    for (let i=0;i<project.edges.length;i++) {
        const [a,b]=endpoints(project,i);
        const length=extent(a,b);
        total+=length;
        if (length<50) return 'Odcinek powinien mieć co najmniej 0,50 m.';
        for(let j=i+1;j<project.edges.length;j++) {
            const [c,d]=endpoints(project,j);
            if(j===i+1) {
                if(contains(a,b,d)||contains(c,d,a))return 'Sąsiednie odcinki zachodzą na siebie.';
            } else if(project.closed&&i===0&&j===project.edges.length-1) {
                if(contains(a,b,c)||contains(c,d,b))return 'Sąsiednie odcinki zachodzą na siebie.';
            } else if(crosses(a,b,c,d)) return 'Odcinki przecinają się lub dotykają poza narożnikiem.';
        }
        const side=project.edges[i];
        if (!side.enabled) continue;
        if(side.openings.length>16||side.equipment.length>24)return 'Na odcinku zmieści się maksymalnie 16 otworów i 24 elementy wyposażenia.';
        const markers=side.equipment.filter(item=>item.kind.endsWith('-post')).map(item=>({...item,width:0}));
        const unique=new Set();
        for(const item of side.equipment) {
            if(item.offset<0||item.offset>length)return 'Wyposażenie znajduje się poza bokiem.';
            const key=(item.kind.endsWith('-post')?'post':item.kind)+':'+item.offset;
            if(unique.has(key))return 'W tym miejscu jest już taki element.';
            unique.add(key);
        }
        const cuts=[...side.openings,...markers].sort((a,b)=>a.offset-b.offset||a.width-b.width);
        let cursor=0;
        for(const entry of cuts) {
            const gap=entry.offset-cursor;
            if(gap<0||entry.offset+entry.width>length)return 'Otwory nachodzą na siebie lub wychodzą poza bok.';
            if(gap>0&&gap<minimum)return 'Między elementami zostaw '+meters(minimum)+' na przęsło.';
            cursor=entry.offset+entry.width;
        }
        if(length-cursor>0&&length-cursor<minimum)return 'Między elementem a końcem zostaw '+meters(minimum)+' na przęsło.';
    }
    if(total>500000)return 'Długość przebiegu przekracza 5 000 m.';
    return '';
}

export function fittedBox(project,width,height) {
    const points=[...project.points];
    for(const o of project.objects) {
        const r=Math.hypot(o.width,o.depth)/2;
        points.push([o.x-r,o.y-r],[o.x+r,o.y+r]);
    }
    if(!points.length)points.push([0,0],[1400,1200]);
    const xs=points.map(p=>p[0]),ys=points.map(p=>p[1]);
    const x=(Math.min(...xs)+Math.max(...xs))/2, y=(Math.min(...ys)+Math.max(...ys))/2;
    const dx=Math.max(700,Math.max(...xs)-Math.min(...xs));
    const dy=Math.max(600,Math.max(...ys)-Math.min(...ys));
    const ratio=width/height;
    return {x,y,w:Math.max(dx,dy*ratio)*1.25,h:Math.max(dx/ratio,dy)*1.25};
}

const svg=(name,attrs={},text=null)=>{
    const node=document.createElementNS(SVG,name);
    for(const [key,val] of Object.entries(attrs))node.setAttribute(key,val);
    if(text!==null)node.textContent=text;
    return node;
};
const appearance={
    house:['#dce4ec','#7f95a8'],garage:['#e4e6ea','#89919d'],shed:['#d8ceb9','#948470'],
    driveway:['#d5d9de','#adb7bf'],walk:['#e5e8ec','#adb7bf'],terrace:['#e9ddcf','#bba487'],
    paving:['#dedfe0','#9fa9b2'],grass:['#d8e6d3','#a0b79b'],tree:['#b8d5ae','#648f5d'],
    shrub:['#c7dabd','#77996d'],road:['#c1cbd4','#8898a6'],parking:['#dde5ed','#9aafbf'],
};

export function renderPlannerCanvas(root,project,view,textScale,options,selection=null,estimate=null,forExport=false) {
    const unit=Math.max(.15,textScale), minX=view.x-view.w/2,minY=view.y-view.h/2;
    root.setAttribute('viewBox',[minX,minY,view.w,view.h].join(' '));
    root.replaceChildren();
    const id=forExport?'grid-export':'grid-live';
    const target=view.w/16;
    const grid=[50,100,200,500,1000,2000,5000,10000,25000].find(v=>v>=target)??50000;
    const defs=svg('defs'), pattern=svg('pattern',{id,width:grid,height:grid,patternUnits:'userSpaceOnUse'});
    pattern.append(svg('path',{d:`M ${grid} 0 L 0 0 0 ${grid}`,fill:'none',stroke:'#dfe5e9','stroke-width':Math.max(unit*.65,1)}));
    defs.append(pattern);
    root.append(defs,
        svg('rect',{x:minX,y:minY,width:view.w,height:view.h,fill:'#f7f9fa'}),
        svg('rect',{x:minX,y:minY,width:view.w,height:view.h,fill:`url(#${id})`}));
    const poly=project.points.map(p=>p.join(',')).join(' ');
    if(project.closed&&poly)root.append(svg('polygon',{points:poly,fill:'#edf4ed'}));
    for(const [i,o] of project.objects.entries()) {
        const [fill,stroke]=appearance[o.kind];
        const selected=selection?.kind==='object'&&i===selection.index;
        const g=svg('g',{transform:`translate(${o.x} ${o.y}) rotate(${o.rotation})`,'data-hit':'object','data-index':i});
        if(['tree','shrub'].includes(o.kind)) {
            g.append(svg('ellipse',{rx:o.width/2,ry:o.depth/2,fill,stroke:selected?'#b74b09':stroke,'stroke-width':unit*1.6}),
                svg('ellipse',{rx:o.width*.32,ry:o.depth*.32,fill:'none',stroke,'stroke-width':unit*.8}));
        } else {
            g.append(svg('rect',{x:-o.width/2,y:-o.depth/2,width:o.width,height:o.depth,rx:Math.min(18,o.depth/7),fill,
                stroke:selected?'#b74b09':stroke,'stroke-width':unit*1.6}));
            if(o.kind==='house')g.append(svg('path',{d:`M ${-o.width/2} 0 H ${o.width/2} M ${-o.width/2} ${-o.depth/2} L 0 0 ${o.width/2} ${o.depth/2} M ${o.width/2} ${-o.depth/2} L 0 0 ${-o.width/2} ${o.depth/2}`,fill:'none',stroke,'stroke-width':unit}));
        }
        if(o.width/unit>37&&o.depth/unit>20)g.append(svg('text',{x:0,y:unit*3,'text-anchor':'middle',fill:'#304053','font-size':unit*11,'font-weight':700,'pointer-events':'none'},options.objects[o.kind]));
        root.append(g);
    }

    for(const [i,side] of project.edges.entries()) {
        const [a,b]=endpoints(project,i), length=extent(a,b);
        if(!length)continue;
        const dx=(b[0]-a[0])/length,dy=(b[1]-a[1])/length;
        const hit=svg('g',{'data-hit':'edge','data-index':i});
        const isSelected=selection?.edge===i||selection?.kind==='edge'&&selection.index===i;
        const currentColor=options.colors[side.color]?.[1]??'#596879';
        const line=(start,end,attrs)=>svg('line',{x1:a[0]+dx*start,y1:a[1]+dy*start,x2:a[0]+dx*end,y2:a[1]+dy*end,...attrs});
        const layout=estimate?.layout.runs[i];
        if(side.enabled&&layout?.joniec) {
            const j=layout.joniec;
            const geometry=svg('g',{transform:`translate(${a[0]} ${a[1]}) rotate(${Math.atan2(dy,dx)*180/Math.PI})`,'data-joniec-plan':i});
            for(const bay of layout.bays){
                if(bay.kind!=='span')continue;
                const from=bay.from_mm/10,w=(bay.to_mm-bay.from_mm)/10;
                if(bay.courses)geometry.append(svg('rect',{x:from,y:-j.base.d/20,width:w,height:j.base.d/10,fill:j.color,stroke:'#77818a','stroke-width':unit*.38}));
                if(bay.metal)geometry.append(svg('path',{d:`M${from} 0h${w}`,stroke:currentColor,'stroke-width':unit*1.6}));
            }
            for(const post of layout.posts){
                geometry.append(svg('rect',{x:post.x_mm/10,y:-post.d_mm/20,width:post.w_mm/10,height:post.d_mm/10,
                    fill:post.kind==='steel'?currentColor:j.cap_color,stroke:post.role==='gate'?'#9d400e':'#334558','stroke-width':unit*.61}));
            }
            hit.append(geometry);
        } else if(side.enabled) {
            const holes=[...side.openings].sort((x,y)=>x.offset-y.offset);
            let left=0;
            for(const hole of [...holes,{offset:length,width:0}]) {
                if(hole.offset>left)hit.append(line(left,hole.offset,{stroke:isSelected?'#c75412':currentColor,'stroke-width':unit*3.8,'stroke-linecap':'round'}));
                left=hole.offset+hole.width;
            }
        } else hit.append(line(0,length,{stroke:'#8c99a5','stroke-width':unit*1.7,'stroke-dasharray':`${unit*6} ${unit*5}`}));
        hit.append(line(0,length,{stroke:'transparent','stroke-width':unit*17}));
        const mid=(b[0]+a[0])/2, midY=(b[1]+a[1])/2;
        const degrees=Math.atan2(dy,dx)*180/Math.PI;
        if(length/unit>25) {
            const bend=degrees>90||degrees<-90?degrees+180:degrees;
            const tx=mid-dy*unit*13,ty=midY+dx*unit*13;
            hit.append(svg('text',{x:tx,y:ty,transform:`rotate(${bend} ${tx} ${ty})`,'text-anchor':'middle',
                fill:'#3f5264',stroke:'#f7f9fa','stroke-width':unit*4,'paint-order':'stroke',
                'font-size':unit*11,'font-weight':800,'pointer-events':'none'},`${i+1} · ${meters(length)}`));
        }
        root.append(hit);
        if(!side.enabled)continue;
        for(const post of layout?.joniec?[]:layout?.posts??[]) {
            if(length/unit>185)root.append(svg('circle',{cx:a[0]+dx*post.offset,cy:a[1]+dy*post.offset,r:unit*1.7,fill:'#304052','pointer-events':'none'}));
        }
        for(const [j,hole] of side.openings.entries()){
            const group=svg('g',{'data-hit':'opening','data-index':j,'data-edge':i});
            const active=selection?.kind==='opening'&&selection.index===j&&selection.edge===i;
            const bay=layout?.bays.find(item=>item.kind===hole.kind&&(item.requested_offset??item.offset)===hole.offset);
            const start=bay?.offset??hole.offset;
            const color=bay?.blocked?'#a22224':'#168075';
            group.append(line(start,start+hole.width,{stroke:active?'#ff710f':color,'stroke-width':unit*(active?6:4.7),'stroke-linecap':'round','stroke-dasharray':hole.kind==='gap'?`${unit*4} ${unit*4}`:'none'}),
                line(start,start+hole.width,{stroke:'transparent','stroke-width':unit*20}));
            if(hole.width/unit>18){
                const m=start+hole.width/2;
                group.append(svg('text',{x:a[0]+dx*m+dy*unit*12,y:a[1]+dy*m-dx*unit*13,fill:color,
                    'text-anchor':'middle','font-size':unit*10,'font-weight':800,'pointer-events':'none'},meters(hole.width)));
            }
            root.append(group);
        }
        for(const [j,item] of side.equipment.entries()) {
            const chosen=selection?.kind==='equipment'&&selection.edge===i&&selection.index===j;
            root.append(svg('rect',{x:a[0]+dx*item.offset-unit*4,y:a[1]+dy*item.offset-unit*4,width:unit*8,height:unit*8,rx:unit*1.5,
                fill:chosen?'#f26609':'#a76d16',stroke:'#fff','stroke-width':unit,'data-hit':'equipment','data-edge':i,'data-index':j}));
        }
    }
    for(const [i,point] of project.points.entries()) {
        const active=selection?.kind==='point'&&selection.index===i;
        root.append(svg('circle',{cx:point[0],cy:point[1],r:unit*(active?6:4.2),fill:active?'#e4681f':'#fff',
            stroke:'#263744','stroke-width':unit*1.5,'data-hit':'point','data-index':i}));
    }
    // A readable north marker and grid scale remain consistent while zooming.
    const gx=minX+unit*23, gy=minY+unit*41;
    root.append(svg('path',{d:`M ${gx} ${gy} v ${-unit*19} l ${-unit*4} ${unit*6} m ${unit*4} -${unit*6} l ${unit*4} ${unit*6}`,fill:'none',stroke:'#354a5b','stroke-width':unit*1.5}),
        svg('text',{x:gx,y:gy+unit*14,'text-anchor':'middle',fill:'#354a5b','font-size':unit*10,'font-weight':800},'N'));
    return grid;
}

export function exportPlannerCanvas(project,options,estimate) {
    const root=svg('svg',{xmlns:SVG,width:1600,height:1040,role:'img','font-family':'Arial, sans-serif'});
    const view=fittedBox(project,1600,1040);
    renderPlannerCanvas(root,project,view,view.w/1600,options,null,estimate,true);
    return root;
}
