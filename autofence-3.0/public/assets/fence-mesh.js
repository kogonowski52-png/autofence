import * as T from './three.module.min.js';

export const cube = new T.BoxGeometry(1,1,1);
const dummy = new T.Object3D();
const textureSize=128;

function surface(kind) {
    const canvas=Object.assign(document.createElement('canvas'),{width:textureSize,height:textureSize});
    const context=canvas.getContext('2d');
    const bitmap=context.createImageData(textureSize,textureSize);
    let seed=625;
    for(let i=0;i<bitmap.data.length;i+=4) {
        seed=(Math.imul(seed,1664525)+1013904223)>>>0;
        const x=i/4%textureSize,y=Math.floor(i/4/textureSize);
        const noise=seed/4294967296;
        const softness=(Math.cos(x*.17+y*.09)+Math.sin(y*.29-x*.06))*2.8;
        let tint=(kind==='steel'?225:kind==='concrete'?198:180)+softness+noise*(kind==='steel'?30:58);
        if(kind==='masonry')tint=218+noise*31+softness*1.6;
        if(kind==='scratch')tint=201+noise*26+18*Math.sin(y*2.7+x*.08)+softness*.8;
        if(kind==='split')tint=166+noise*53+softness*3.5+11*Math.sin(x*.65+y*.39);
        if(kind==='grain')tint=182+noise*66+softness*.9;
        if(kind==='pavers'){
            const joint=y%16<1||((x+(Math.floor(y/16)%2)*16)%32<1);
            tint=joint?135:190+noise*32+4*Math.sin(Math.floor(x/32)+Math.floor(y/16)*.4);
        }
        bitmap.data[i]=tint;
        bitmap.data[i+1]=tint;
        bitmap.data[i+2]=tint;
        bitmap.data[i+3]=255;
    }
    context.putImageData(bitmap,0,0);
    const texture=new T.CanvasTexture(canvas);
    texture.colorSpace=T.SRGBColorSpace;
    texture.wrapS=texture.wrapT=T.RepeatWrapping;
    if(kind==='lawn')texture.repeat.set(28,28);
    if(kind==='pavers')texture.repeat.set(4,4);
    texture.anisotropy=4;
    return texture;
}

export function paintBox(box, material, a, w, floor, height, style, detail, fit=null, moving=false) {
    const {style:form,density}=style;
    const profile=Math.min(.09,(style.profile||40)/1000);
    const spacing=(style.spacing||40)/1000;
    const middle=floor+height/2;
    if(form==='comb'){
        const c=style.comb;
        const width=Math.round(w*1000),step=c.w+c.spacing;
        const count=fit?.count??Math.max(0,Math.floor((width+c.spacing)/step));
        const start=(fit?.start_mm??(width-count*step+c.spacing)/2)/1000;
        const depth=c.d/1000;
        const hidden=c.rail==='hidden'&&!moving;
        const railY=hidden?floor-.016:floor+.037;
        box(material.ash,a+w/2,railY,0,w,hidden?.036:.080,depth+.025);
        if(hidden)box(material.base,a+w/2,floor-.007,0,w,.022,depth+.045);
        const stride=detail===0&&count>45?2:1;
        for(let i=0;i<count;i+=stride){
            const x=a+start+(i*step+c.w/2)/1000;
            box(material.steel,x,middle,0,c.w/1000,height,depth);
            if(detail>0)box(material.cap,x,floor+height,0,c.w/1000,.003,depth);
        }
        return;
    }
    if(form.startsWith('mesh')){
        const columns=detail===0?4:detail===1?10:Math.max(4,density);
        const wire=form==='mesh2d'?.009:.007;
        const points=form==='mesh3d'&&detail>0
            ? [[0,0],[.15,0],[.19,.052],[.23,0],[.69,0],[.73,.052],[.77,0],[1,0]]
            : [[0,0],[1,0]];
        for(let i=0;i<=columns;i++){
            const x=a+w*i/columns;
            for(let j=1;j<points.length;j++){
                const [y0,z0]=points[j-1],[y1,z1]=points[j];
                const dy=(y1-y0)*height,dz=z1-z0;
                box(material.steel,x,floor+(y0+y1)*height/2,(z0+z1)/2,wire,Math.hypot(dy,dz),wire,Math.atan2(dz,dy));
            }
        }
        const rows=detail===0?3:Math.max(5,Math.round(height/.18));
        for(let i=0;i<=rows;i++){
            const y=floor+height*i/rows;
            box(material.steel,a+w/2,y,-wire,w,wire,wire);
            if(form==='mesh2d'&&detail===2)box(material.steel,a+w/2,y,wire,w,wire,wire);
        }
        return;
    }
    if(form==='concrete'){
        box(material.mortar,a+w/2,middle,0,w,height,.11);
        const rows=density;
        for(let j=0;j<rows;j++){
            box(material.stone,a+w/2,floor+height*(j+.5)/rows,0,w-.009,height/rows-.008,.151);
        }
        box(material.stone,a+w/2,floor+height+.021,0,w,.04,.178);
        return;
    }
    for(const f of [.12,.87])box(material.steel,a+w/2,floor+height*f,0,w,.039,.037);
    if(form==='vertical'){
        const columns=Math.max(2,Math.min(detail===0?16:56,Math.floor(w/(profile+spacing))+Math.round((density-13)/2)));
        for(let i=0;i<columns;i++){
            box(material.steel,a+w*(i+.5)/columns,middle,0,Math.min(profile,w/columns*.9),height,.05);
        }
    } else {
        const rows=Math.min(detail===0?10:32,Math.max(3,Math.floor(height/(profile+spacing*1.65))+density-7));
        for(let i=0;i<rows;i++){
            const blade=form==='louver'?height/rows*.94:Math.min(height/rows*.80,profile*1.65);
            box(material.steel,a+w/2,floor+height*(i+.5)/rows,.027,w,blade,.034,form==='louver'?.56:0);
        }
    }
}

export function sceneResources() {
    const textures=new Map(), materials=new Map();
    function material(color, roughness=.8, metalness=0, type='') {
        const key=[color,roughness,metalness,type].join('/');
        if(!materials.has(key)) {
            if(type&&!textures.has(type))textures.set(type,surface(type));
            const texture=textures.get(type);
            const properties={color,roughness,metalness,map:texture??null};
            if(['steel','concrete','masonry','scratch','split','grain'].includes(type)){
                properties.bumpMap=texture;
                properties.bumpScale={steel:.009,concrete:.027,masonry:.008,scratch:.017,split:.064,grain:.022}[type];
            }
            materials.set(key,new T.MeshStandardMaterial(properties));
        }
        return materials.get(key);
    }
    const palette={
        mortar:material('#706b64',.94), base:material('#a6a8a2',.96,0,'concrete'),
        ash:material('#323e43',.49,.28,'steel'), hardware:material('#20292c',.41,.4,'steel'),
        zinc:material('#b5bdc3',.31,.57), amber:material('#ffae37',.39,.12),
        red:material('#c64129',.62), white:material('#faf3e6'),
        wall:material('#e9e3d6',.88), wood:material('#8e6040',.83), pane:material('#39535f',.22,.34),
        trim:material('#25333b',.5,.22), lawn:material('#5f7750',1,0,'lawn'),
        road:material('#656970',.97,0,'concrete'), paving:material('#bec0b6',.92,0,'pavers'),
        parking:material('#9ca6a6',.92,0,'pavers'), foliage:material('#486337',1),
        foliageLight:material('#6c834b',1), bark:material('#685441',1),
    };
    return {
        palette,
        fence(style){
            return {...palette,steel:material(style.color,.59,.26,'steel'), cap:material(style.color,.39,.33,'steel'),
                stone:material(style.color,.97,0,'concrete')};
        },
        masonry(model){
            const finish=model.texture==='smooth'?'masonry':model.texture;
            const tones=[.91,.96,1,1.04].map(value=>material(new T.Color(model.color).multiplyScalar(value).getHexString().replace(/^/,'#'),.91,0,finish));
            const cap=material(model.cap_color,.86,0,model.texture==='split'?'split':'masonry');
            return {tones,cap};
        },
        dispose(){
            textures.forEach(texture=>texture.dispose());
            materials.forEach(surface=>surface.dispose());
        }
    };
}

export function boxBatch(root, shadow=true) {
    const byMaterial=new Map();
    function box(material,x,y,z,width,height,depth,rotX=0,rotY=0,rotZ=0) {
        if(width<=0||height<=0||depth<=0)return;
        if(!byMaterial.has(material))byMaterial.set(material,[]);
        byMaterial.get(material).push([x,y,z,width,height,depth,rotX,rotY,rotZ]);
    }
    function flush(){
        for(const [material,instances] of byMaterial) {
            const mesh=new T.InstancedMesh(cube,material,instances.length);
            instances.forEach(([x,y,z,w,h,d,rx,ry,rz],i)=>{
                dummy.position.set(x,y,z);
                dummy.scale.set(w,h,d);
                dummy.rotation.set(rx,ry,rz);
                dummy.updateMatrix();
                mesh.setMatrixAt(i,dummy.matrix);
            });
            mesh.castShadow=shadow;
            mesh.receiveShadow=true;
            root.add(mesh);
        }
        byMaterial.clear();
    }
    return {box,flush};
}

const canopy=new T.IcosahedronGeometry(1,2);
function planting(parent,p,w,d,tree){
    const batch=boxBatch(parent);
    const h=tree?Math.max(2,Math.min(12,w*1.45)):.67;
    if(tree)batch.box(p.bark,0,h*.32,0,.13,h*.65,.13);
    batch.flush();
    const clusters=[[-.16,0,.1],[.18,.08,.08],[.02,.16,-.16],[-.13,.14,-.12],[.08,.24,.14],[0,.34,-.03]];
    clusters.forEach(([x,y,z],i)=>{
        const leaf=new T.Mesh(canopy,i%3===0?p.foliageLight:p.foliage);
        leaf.position.set(w*x,h*(tree?.51+y:.36+y),d*z);
        leaf.scale.set(w*.30,h*.32,d*.30);
        leaf.rotation.set(i*.65,i*.82,i*.41);
        leaf.castShadow=true;
        leaf.receiveShadow=true;
        parent.add(leaf);
    });
}

function building(box,p,w,d,kind) {
    const h=kind==='house'?3.25:kind==='garage'?2.63:2.34;
    box(p.wall,0,h/2,0,w,h,d);
    box(p.base,0,.12,0,w+.12,.24,d+.12);
    box(p.trim,0,h+.01,0,w+.4,.22,d+.41);
    box(p.wall,-w*.16,h+.24,-d*.13,w*.54,.30,d*.52);
    box(p.trim,-w*.16,h+.40,-d*.13,w*.57,.095,d*.56);
    if(kind==='house'){
        box(p.wood,w*.326,1.52,-d*.501,w*.30,3.04,.07);
        box(p.trim,w*.326,1.2,-d*.532,w*.122,2.4,.085);
        box(p.zinc,w*.351,1.04,-d*.585,.018,.27,.03);
        for(const sign of [-1,1]) {
            box(p.trim,-w*.15,1.55,sign*d*.503,w*.45,1.72,.09);
            box(p.pane,-w*.15,1.55,sign*d*.551,w*.432,1.60,.013);
            for(let i=0;i<4;i++)box(p.trim,-w*.372+w*.145*i,1.55,sign*d*.558,.036,1.72,.034);
            box(p.base,-w*.15,.68,sign*d*.541,w*.48,.058,.17);
        }
        box(p.trim,w*.503,1.8,0,.10,1.35,d*.33);
        box(p.pane,w*.556,1.8,0,.016,1.27,d*.315);
        box(p.base,w*.32,.078,-d*.70,w*.44,.15,d*.39);
    } else {
        box(p.trim,0,h*.43,-d*.51,w*.72,h*.80,.16);
        const rows=kind==='garage'?7:4;
        for(let i=0;i<rows;i++)box(p.ash,0,h*(.05+(i+.5)*.75/rows),-d*.599,w*.68,h*.75/rows-.012,.047);
    }
}

export function addEnvironment(parent,p,data,center,size) {
    const span=Math.max(size.x,size.z,7);
    const floor=boxBatch(parent,false);
    floor.box(p.lawn,center.x,-.14,center.z,size.x+Math.max(26,span*.7),.26,size.z+Math.max(26,span*.7));
    floor.flush();
    let objects=data.objects??[];
    if(!('objects' in data)){
        const front=data.runs.find(run=>run.enabled);
        if(front){
            const dx=front.to[0]-front.from[0],dz=front.to[1]-front.from[1],l=Math.hypot(dx,dz)||1;
            const angle=Math.atan2(dz,dx)*180/Math.PI;
            const middle=[(front.from[0]+front.to[0])/2,(front.from[1]+front.to[1])/2];
            const position=(t,n)=>[middle[0]+t*dx/l-n*dz/l*front.inward,middle[1]+t*dz/l+n*dx/l*front.inward];
            const things=[['road',0,-470,Math.max(l+1800,4100),540],['walk',0,-155,l+700,130]];
            if(span<=65)things.push(['house',l*.11,790,820,545],['driveway',-l*.10,390,398,870],
                ['tree',-l*.32,700,390,380],['tree',l*.40,900,450,425],['shrub',l*.26,380,190,170],
                ['shrub',-l*.30,318,195,170],['shrub',-l*.24,390,124,165]);
            objects=things.map(([kind,t,n,width,depth])=>{const [x,y]=position(t,n);return {kind,x,y,width,depth,rotation:angle};});
        }
    }
    const heights={grass:.014,road:.026,walk:.036,driveway:.044,paving:.051,parking:.06,terrace:.073};
    for(const object of objects){
        const group=new T.Group();
        const w=object.width/100,d=object.depth/100;
        group.position.set(object.x/100,0,object.y/100);
        group.rotation.y=-object.rotation*Math.PI/180;
        parent.add(group);
        const batch=boxBatch(group);
        if(object.kind==='tree'||object.kind==='shrub'){
            planting(group,p,w,d,object.kind==='tree');
        } else if(['house','garage','shed'].includes(object.kind)){
            building(batch.box,p,w,d,object.kind);
        } else {
            const h=heights[object.kind]??.041;
            const surface={grass:p.lawn,road:p.road,parking:p.parking,terrace:p.wood}[object.kind]??p.paving;
            batch.box(surface,0,h/2,0,w,h,d);
            if(object.kind==='parking')for(const s of [-1,1])batch.box(p.white,s*(w/2-.05),h+.002,0,.075,.005,d-.1);
            if(object.kind==='road'&&d>3.1){
                const marks=Math.min(24,Math.floor(w/3.3));
                for(let i=0;i<marks;i++)batch.box(p.white,w*((i+.5)/marks-.5),h+.002,0,w/marks*.48,.005,.073);
            }
        }
        batch.flush();
    }
}
