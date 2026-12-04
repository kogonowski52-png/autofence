import * as T from './three.module.min.js';
import {OrbitControls} from './orbit-controls.js';
import {addEnvironment, boxBatch, paintBox, sceneResources} from './fence-mesh.js?v=1005';
import {buildJoniecShell, paintMountedJoniecDevice} from './joniec-mesh.js?v=1005';

const vector=([x,z])=>new T.Vector3(x/100,0,z/100);
const centimeters=new Intl.NumberFormat('pl-PL',{maximumFractionDigits:2});
const openingTypes=['sliding','swing','wicket','barrier'];
const ease=t=>t*t*(3-2*t);
const grassColor='#dbe6eb';

function trimBay(run, offset, side) {
    const post=run.posts.find(item=>item.offset===offset)??run.junctions?.[offset];
    if(!post)return .055;
    const half=post.kind==='masonry-post'?.19:Math.max(post.kind==='special-post'?.06:0,post.section/2000);
    return Math.max(.005,half+side*(post.inset??0)/100+.005);
}

function buildPost(box,p,post,height) {
    const x=(post.offset+(post.inset??0))/100;
    const square=post.kind==='masonry-post'?.38:post.section/1000;
    if(post.kind==='masonry-post'){
        const rows=Math.ceil(height/.22);
        box(p.mortar,x,height/2,0,square-.016,height,square-.016);
        for(let i=0;i<rows;i++)box(p.base,x,height*(i+.5)/rows,0,square,height/rows-.008,square);
        box(p.ash,x,height+.033,0,square+.071,.059,square+.071);
    } else {
        const size=post.kind==='special-post'?Math.max(square,.12):square;
        box(p.steel,x,height/2,0,size,height,size);
        box(p.cap,x,height+.009,0,size+.009,.024,size+.009);
        box(p.cap,x,.028,0,size+.025,.051,size+.025);
    }
}

function buildHardware(box,p,entry,height,inward) {
    const x=entry.offset/100;
    const y=entry.kind==='photocells'?.49:entry.kind==='lighting'?height+.09:Math.min(1.43,height-.02);
    const z=.087*inward;
    if(entry.kind==='intercom'){
        box(p.hardware,x,y/2,0,.056,y,.063);
        box(p.hardware,x,y,z,.102,.181,.045);
        box(p.zinc,x,y+.058,z*1.30,.04,.027,.009);
        box(p.pane,x,y-.029,z*1.30,.028,.022,.015);
    }
    if(entry.kind==='photocells'){
        for(const n of [-1,1]){
            box(p.ash,x+n*.072,.25,0,.04,.50,.042);
            box(p.hardware,x+n*.072,y,z,.053,.066,.044);
            box(p.pane,x+n*.072,y,z*1.24,.037,.033,.014);
        }
    }
    if(entry.kind==='lighting'){
        box(p.hardware,x,y-.04,0,.058,.081,.061);
        box(p.amber,x,y,0,.068,.12,.068);
        box(p.ash,x,y+.065,0,.078,.025,.078);
    }
}

function makeOpening(run, parent, fixedBox, p, bay, detail) {
    const a=bay.offset/100,w=bay.cm/100;
    const h=bay.leaf_height_mm?bay.leaf_height_mm/1000:run.style.height/100;
    const end=run.joniec ? .025 : trimBay(run,bay.offset+bay.cm,-1);
    const left=run.joniec ? .025 : trimBay(run,bay.offset,1);
    const b=a+w-end;
    const sign=bay.direction==='left'?-1:1;
    const refs=[];
    function leaf(start,width,x,z){
        const pivot=new T.Group();
        pivot.position.set(x,0,z);
        parent.add(pivot);
        const batch=boxBatch(pivot);
        const box=batch.box;
        const style=run.joniec?.gate??(run.style.style==='concrete'
            ? {...run.style,style:'horizontal',density:10}:run.style);
        paintBox(box,p,start,width,.104,h-.121,style,detail,null,true);
        if(style.style!=='comb'){
            for(const s of [start,start+width])box(p.steel,s,h/2+.033,0,.043,h-.046,.063);
            for(const y of [.098,h+.017])box(p.steel,start+width/2,y,0,width+.04,.05,.077);
        }
        if(bay.kind==='wicket'){
            const y=Math.min(.99,h*.71),x=start+width-.067;
            box(p.hardware,x+.049,y,0,.077,.131,.068);
            for(const side of [-1,1])box(p.zinc,x-.007,y,side*.044,.125,.02,.039);
            box(p.zinc,x+.046,y-.047,.042,.024,.024,.013);
        }
        if(bay.kind==='sliding'&&bay.motor!=='none'){
            box(p.hardware,start+width/2,.137,.061,width,.028,.02);
            if(detail>0)for(let k=0;k<Math.floor(width/.09);k++){
                box(p.zinc,start+.044+.09*k,.121,.061,.05,.010,.025);
            }
        }
        batch.flush();
        return pivot;
    }
    if(bay.kind==='barrier'){
        const pivot=new T.Group();
        pivot.position.set(a+left,.89,0);
        const batch=boxBatch(pivot);
        batch.box(p.white,(w-left-end)/2,0,0,w-left-end,.083,.073);
        for(let i=0;i<Math.floor(w/.41);i++)batch.box(p.red,.18+.41*i,0,0,.16,.085,.076);
        batch.flush();
        parent.add(pivot);
        fixedBox(p.amber,a+left,.46,0,.21,.92,.28);
        fixedBox(p.hardware,a+left,.88,0,.23,.11,.29);
        refs.push(f=>{pivot.rotation.z=f*Math.PI*.48;});
    } else if(bay.kind==='sliding'){
        const free=bay.blocked?Math.max(0,bay.free/100-.09):bay.tail/100;
        const tail=Math.min(bay.tail/100,free);
        const x=a+left,z=run.inward*(bay.lane_mm?bay.lane_mm/1000:.16);
        const width=b-x;
        const pivot=leaf(0,width,x,z);
        if(tail>.04){
            const extension=boxBatch(pivot),box=extension.box;
            const edge=sign===1?width:0;
            const tailX=edge+sign*tail/2;
            box(p.steel,tailX,.105,0,tail,.08,.066);
            const top=h*.677,dy=top-.12;
            box(p.steel,tailX,(top+.12)/2,0,Math.hypot(tail,dy),.047,.063,0,0,-sign*Math.atan2(dy,tail));
            extension.flush();
        }
        for(const offset of [sign*.22,sign*.55]){
            fixedBox(p.hardware,(sign===1?b:x)+offset,.056,z,.12,.11,.155);
        }
        if(bay.support_depth_mm){
            const pier=a+(sign===1?w+.09:-.09);
            const back=run.inward*bay.support_depth_mm/2000;
            fixedBox(p.zinc,pier,h*.84,back,.18,.12,.022);
            fixedBox(p.hardware,pier,h*.84,(back+z)/2,.12,.065,Math.abs(z-back)+.027);
        }
        if(bay.motor!=='none')fixedBox(p.ash,(sign===1?b:x)+sign*.18,.164,z+run.inward*.16,.30,.32,.24);
        refs.push(f=>{pivot.position.x=x+sign*w*f;});
    } else {
        const pair=bay.kind==='swing';
        const middle=a+w/2;
        for(const half of pair?[0,1]:[0]){
            const pivotX=half?b:a+left;
            const width=pair?(half?b-middle:middle-pivotX)-.025:b-pivotX-.023;
            const inward=run.inward*(bay.direction==='inside'?1:-1);
            const z=bay.hinge_mm?inward*bay.hinge_mm/1000:run.inward*.018;
            const pivot=leaf(half?-width:0,width,pivotX,z);
            for(const level of [.24,h*.78]){
                fixedBox(p.zinc,pivotX,level,z,.075,.056,.075);
                if(bay.support_depth_mm){
                    const back=inward*bay.support_depth_mm/2000;
                    const pier=pivotX+(half ? .085 : -.085);
                    fixedBox(p.zinc,pier,level,back,.14,.12,.022);
                    fixedBox(p.hardware,(pier+pivotX)/2,level,(back+z)/2,.11,.048,Math.abs(z-back)+.03);
                }
            }
            if(pair&&bay.motor!=='none')fixedBox(p.hardware,pivotX+(half?-.27:.27),.29,run.inward*.11,.48,.061,.08);
            refs.push(f=>{pivot.rotation.y=-inward*(half?-1:1)*Math.PI*.5*f;});
        }
    }
    if(bay.motor&&bay.motor!=='none'){
        buildHardware(fixedBox,p,{kind:'photocells',offset:bay.offset},h,run.inward);
        buildHardware(fixedBox,p,{kind:'lighting',offset:bay.offset+bay.cm},h,run.inward);
    }
    return refs;
}

function buildRun(root, run, resources, detail, motions) {
    if(!run.enabled)return;
    const group=new T.Group();
    group.position.copy(vector(run.from));
    const delta=vector(run.to).sub(group.position);
    group.rotation.y=-Math.atan2(delta.z,delta.x);
    group.scale.x=delta.length()/(run.cm/100);
    root.add(group);
    const batch=boxBatch(group);
    const {box}=batch,h=run.style.height/100,base=run.style.foundation/100;
    const palette=resources.fence(run.style);
    if(run.joniec)buildJoniecShell(box,run,palette,resources.masonry(run.joniec),detail);
    else run.posts.forEach(post=>buildPost(box,palette,post,h+base+.060));
    for(const bay of run.bays){
        if(bay.kind==='span'){
            if(run.joniec)continue;
            const first=trimBay(run,bay.offset,1),last=trimBay(run,bay.offset+bay.cm,-1);
            const a=bay.offset/100+(bay.comb?bay.comb.left_mm/1000:first),w=bay.comb?bay.comb.width_mm/1000:bay.cm/100-first-last;
            if(w<.025)continue;
            if(base){
                box(palette.base,a+w/2,base/2,0,w,base,.151);
                box(palette.base,a+w/2,base+.009,0,w,.018,.172);
            }
            paintBox(box,palette,a,w,base+.027,h,run.style,detail,bay.comb);
            if(detail>0&&!['concrete','comb'].includes(run.style.style)){
                const levels=run.style.style.startsWith('mesh')?[.21,.51,.81]:[.16,.83];
                for(const level of levels)for(const edge of [a,a+w]){
                    box(palette.cap,edge,base+h*level,0,.039,.037,.067);
                    box(palette.zinc,edge,base+h*level,-.035,.011,.011,.009);
                }
            }
        } else if(openingTypes.includes(bay.kind)) {
            const set=makeOpening(run,group,box,palette,bay,detail);
            motions.set(bay.id,{set,blocked:bay.blocked??false,fraction:0,next:0});
        }
    }
    for(const item of run.equipment){
        if(item.depth_mm)paintMountedJoniecDevice(box,palette,item,run.inward);
        else buildHardware(box,palette,item,h+base,run.inward);
    }
    batch.flush();
}

function dimensionLabel(text, width) {
    const card=Object.assign(document.createElement('canvas'),{width:320,height:96});
    const ctx=card.getContext('2d');
    ctx.fillStyle='#18242ded';
    ctx.fillRect(0,4,320,84);
    ctx.fillStyle='#f47720';
    ctx.fillRect(0,4,12,84);
    ctx.fillStyle='#fff7e9';
    ctx.font='bold 41px sans-serif';
    ctx.textAlign='center';ctx.textBaseline='middle';
    ctx.fillText(text,164,50,290);
    const texture=new T.CanvasTexture(card);
    texture.colorSpace=T.SRGBColorSpace;
    const label=new T.Sprite(new T.SpriteMaterial({map:texture,depthTest:false,toneMapped:false}));
    label.scale.set(width,width*.30,1);
    label.renderOrder=10;
    return label;
}

function makeDimensions(root,runs,span){
    const material=new T.LineBasicMaterial({color:'#e95b08',depthTest:false});
    const scale=Math.max(.65,span*.039);
    for(const run of runs){
        const start=vector(run.from),end=vector(run.to);
        const direction=end.clone().sub(start).normalize();
        const away=new T.Vector3(direction.z,0,-direction.x).multiplyScalar(run.inward*Math.min(3,.65+span*.021));
        const first=start.clone().add(away),last=end.clone().add(away);
        [start,end,first,last].forEach(point=>{point.y=.19;});
        const line=new T.LineSegments(new T.BufferGeometry().setFromPoints([start,first,first,last,last,end]),material);
        line.renderOrder=9;
        const label=dimensionLabel(centimeters.format(run.cm/100)+' m',scale*1.81);
        label.position.copy(first).lerp(last,.5);
        label.position.y=scale*.36+.29;
        root.add(line,label);
    }
    if(!runs.length)material.dispose();
}

function clearInstances(group) {
    group.traverse(object=>{if(object.isInstancedMesh)object.dispose();});
    group.clear();
}

function clearDimensions(group){
    const materials=new Set();
    group.traverse(object=>{
        if(object.isLineSegments)object.geometry.dispose();
        if(object.isSprite)object.material.map.dispose();
        if(object.material)materials.add(object.material);
    });
    materials.forEach(m=>m.dispose());
    group.clear();
}

export function createViewer(container) {
    const scene=new T.Scene();
    scene.background=new T.Color(grassColor);
    const canvas=document.createElement('canvas');
    const context=canvas.getContext('webgl2',{alpha:false,antialias:true,preserveDrawingBuffer:true,powerPreference:'high-performance'});
    if(!context)throw new Error('WebGL 2 jest niedostępny.');
    const renderer=new T.WebGLRenderer({canvas,context,antialias:true,preserveDrawingBuffer:true});
    renderer.setClearColor(grassColor);
    renderer.shadowMap.type=T.PCFShadowMap;
    renderer.toneMapping=T.ACESFilmicToneMapping;
    renderer.toneMappingExposure=1.28;
    canvas.setAttribute('aria-label','Przestrzenny model ogrodzenia');
    canvas.setAttribute('role','img');
    container.append(canvas);
    const camera=new T.PerspectiveCamera(42,1,.06,12000);
    camera.position.set(6,5,-12);
    const orbit=new OrbitControls(camera,canvas);
    orbit.maxPolarAngle=Math.PI*.499;
    orbit.minDistance=.50;
    orbit.maxDistance=4300;
    orbit.target.set(0,1,0);
    scene.add(new T.HemisphereLight('#fff8e9','#78826e',2.30));
    const sun=new T.DirectionalLight('#fff1d9',2.65);
    sun.shadow.normalBias=.027;
    sun.shadow.bias=-.00015;
    scene.add(sun,sun.target);
    const fill=new T.DirectionalLight('#d2e8ff',.38);
    fill.position.set(8,12,12);
    scene.add(fill);
    const model=new T.Group(), surround=new T.Group(), measures=new T.Group();
    scene.add(model,surround,measures);
    const resources=sceneResources();
    const reduceMotion=matchMedia('(prefers-reduced-motion: reduce)');
    let data=null, qualityMode='auto', qualityKey='medium', detail=2;
    let currentView=null, currentSide=null;
    let bounds=new T.Box3(), center=new T.Vector3(), size=new T.Vector3();
    let motions=new Map(), stepping=new Map(), cameraMove=null, frameId=0, fitted=false;

    function render() { if(canvas.width&&canvas.height)renderer.render(scene,camera); }
    orbit.addEventListener('change',render);
    orbit.addEventListener('start',()=>{cameraMove=null;});
    const resize=()=>{
        if(!container.clientWidth||!container.clientHeight)return;
        renderer.setSize(container.clientWidth,container.clientHeight,false);
        camera.aspect=container.clientWidth/container.clientHeight;
        camera.updateProjectionMatrix();
        render();
    };
    const observer=new ResizeObserver(resize);
    observer.observe(container);

    function qualitySettings(){
        qualityKey=qualityMode==='auto'?(innerWidth<720?'medium':(navigator.hardwareConcurrency||4)<4?'medium':'high'):qualityMode;
        const tier={low:0,medium:1,high:2}[qualityKey];
        const bays=data?.runs.reduce((total,run)=>total+run.bays.length,0)??0;
        detail=bays>320?0:bays>100?Math.min(tier,1):tier;
        const shadows=tier>0&&bays<240;
        renderer.setPixelRatio(Math.min(devicePixelRatio,[1,1.22,1.75][tier]));
        renderer.shadowMap.enabled=shadows;
        sun.castShadow=shadows;
        sun.shadow.map?.dispose();
        sun.shadow.map=null;
        sun.shadow.mapSize.set([512,1024,2048][tier],[512,1024,2048][tier]);
        canvas.dataset.quality=qualityKey;
    }

    function getBounds(){
        bounds.makeEmpty();
        data.boundary.forEach(point=>bounds.expandByPoint(vector(point)));
        data.objects?.forEach(object=>{
            const theta=object.rotation*Math.PI/180;
            const {x,y,width,depth}=object;
            const dx=(Math.abs(Math.cos(theta))*width+Math.abs(Math.sin(theta))*depth)/200;
            const dz=(Math.abs(Math.sin(theta))*width+Math.abs(Math.cos(theta))*depth)/200;
            const height=object.kind==='tree'?Math.max(2,Math.min(12,width/100*1.45))*1.17:['house','garage','shed'].includes(object.kind)?3.9:.3;
            bounds.expandByPoint(new T.Vector3(x/100-dx,0,y/100-dz));
            bounds.expandByPoint(new T.Vector3(x/100+dx,height,y/100+dz));
        });
        if(bounds.isEmpty())bounds.set(new T.Vector3(-3,0,-3),new T.Vector3(3,2,3));
        bounds.max.y=Math.max(bounds.max.y,2.1,...data.runs.map(r=>r.joniec?r.joniec.max_height_mm/1000+.12:(r.style.height+r.style.foundation)/100+.21));
        bounds.getCenter(center);bounds.getSize(size);
    }

    function build(next) {
        const previousCenter=center.clone(), previousSize=size.clone(), previous=motions;
        data=next;
        qualitySettings();
        getBounds();
        clearInstances(model);clearInstances(surround);clearDimensions(measures);
        stepping.clear();
        motions=new Map();
        for(const run of data.runs)buildRun(model,run,resources,detail,motions);
        motions.forEach((state,id)=>{
            if(previous.has(id)&&!state.blocked){
                state.next=state.fraction=previous.get(id).next;
                state.set.forEach(pose=>pose(state.fraction));
            }
        });
        addEnvironment(surround,resources.palette,data,center,size);
        makeDimensions(measures,data.runs,Math.max(size.x,size.z));
        const spread=Math.min(62,Math.max(size.x,size.z)*.58+7);
        sun.target.position.copy(center);sun.target.updateMatrixWorld();
        sun.position.copy(center).add(new T.Vector3(-spread*.8,spread*1.9,-spread*1.07));
        Object.assign(sun.shadow.camera,{left:-spread,right:spread,top:spread,bottom:-spread,far:spread*6});
        sun.shadow.camera.updateProjectionMatrix();
        resize();
        const large= Math.max(Math.abs(size.x-previousSize.x)/Math.max(3,previousSize.x),Math.abs(size.z-previousSize.z)/Math.max(3,previousSize.z))>.24
            ||center.distanceTo(previousCenter)>Math.max(3,previousSize.length()*.23);
        if(!fitted||large){
            view('objects' in data?'perspective':'street',null,fitted);
            fitted=true;
        } else render();
    }

    function cameraFrame(area,focus,back) {
        const right=new T.Vector3().crossVectors(new T.Vector3(0,1,0),back).normalize();
        const up=new T.Vector3().crossVectors(back,right).normalize();
        const angle=Math.tan(camera.fov*Math.PI/360);
        let distance=2;
        for(const x of [area.min.x,area.max.x]){
            for(const y of [area.min.y,area.max.y]){
                for(const z of [area.min.z,area.max.z]){
                    const v=new T.Vector3(x,y,z).sub(focus);
                    const pad=1.16*Math.max(Math.abs(v.dot(up))/angle,Math.abs(v.dot(right))/(angle*camera.aspect));
                    distance=Math.max(distance,pad+v.dot(back));
                }
            }
        }
        return focus.clone().addScaledVector(back,distance);
    }

    function schedule(){if(!frameId)frameId=requestAnimationFrame(animateFrame);}
    function animateFrame(time){
        frameId=0;
        if(cameraMove){
            const move=cameraMove,t=Math.min(1,(time-move.start)/move.duration);
            orbit.target.lerpVectors(move.oldFocus,move.focus,ease(t));
            camera.position.lerpVectors(move.oldPosition,move.position,ease(t));
            // Opposite viewpoints interpolate through a short overhead arc.
            camera.position.y+=move.lift*Math.sin(t*Math.PI);
            orbit.update();
            if(t===1)cameraMove=null;
        }
        stepping.forEach((move,id)=>{
            const t=Math.min(1,(time-move.start)/move.duration);
            const state=motions.get(id);
            if(state){
                state.fraction=T.MathUtils.lerp(move.from,state.next,ease(t));
                state.set.forEach(pose=>pose(state.fraction));
            }
            if(t===1||!state)stepping.delete(id);
        });
        render();
        if(cameraMove||stepping.size)schedule();
    }
    function view(name, id=currentSide, smooth=true) {
        if(!data)return;
        currentView=name;currentSide=id;
        const run=data.runs.find(side=>side.id===id)??data.runs.find(side=>side.enabled)??data.runs[0];
        const centerTarget=center.clone();
        let area=bounds, outward=new T.Vector3(0,0,-1), along=new T.Vector3(1,0,0);
        if(run){
            const a=vector(run.from),b=vector(run.to);
            along=b.clone().sub(a).normalize();
            outward.set(along.z*run.inward,0,-along.x*run.inward);
            if(name==='side'||name==='detail'){
                let low=a.clone(),high=b.clone();
                if(name==='detail'){
                    const opening=run.bays.find(bay=>openingTypes.includes(bay.kind));
                    const mid=opening?(opening.offset+opening.cm*.5)/100:Math.min(run.cm/200,1.45);
                    const margin=run.joniec&&opening?Math.max(1.42,opening.cm/200+.85):1.42;
                    low=a.clone().addScaledVector(along,mid-margin);
                    high=a.clone().addScaledVector(along,mid+margin);
                }
                area=new T.Box3().setFromPoints([low,high]);
                area.max.y=run.joniec?run.joniec.max_height_mm/1000+.12:(run.style.height+run.style.foundation)/100+.18;
                area.min.addScalar(-.14);
                area.getCenter(centerTarget);
            }
        }
        const masonryStudio=run?.joniec && !('objects' in data);
        const up={perspective:.98,street:masonryStudio ? .18 : .28,front:.19,yard:.48,top:10,side:.24,detail:.55}[name]??.84;
        const angle={perspective:.83,street:masonryStudio ? .32 : .52,front:0,yard:-.41,top:0,side:.05,detail:.63}[name]??.6;
        const direction=outward.clone().multiplyScalar(name==='yard'?-1:1).addScaledVector(along,angle);
        if(name==='top')direction.multiplyScalar(.015);
        direction.y=up;
        direction.normalize();
        const position=cameraFrame(area,centerTarget,direction);
        if(!smooth||reduceMotion.matches){
            cameraMove=null;
            orbit.target.copy(centerTarget);camera.position.copy(position);orbit.update();render();
        } else {
            const oldDirection=camera.position.clone().sub(orbit.target).normalize();
            const lift=oldDirection.dot(direction)<.25?Math.min(position.distanceTo(centerTarget),camera.position.distanceTo(orbit.target))*.58:0;
            cameraMove={oldFocus:orbit.target.clone(),oldPosition:camera.position.clone(),focus:centerTarget,position,lift,start:performance.now(),duration:480};
            schedule();
        }
    }
    function toggleGate(id) {
        const state=motions.get(id);
        if(!state||state.blocked)return false;
        state.next=state.next===0?1:0;
        stepping.set(id,{from:state.fraction,start:performance.now(),duration:reduceMotion.matches?1:690});
        schedule();
        return true;
    }

    measures.visible=false;
    qualitySettings();resize();
    return {
        build,view,toggleGate,
        fit:(smooth=true)=>view('objects' in (data??{})?'perspective':'street',null,smooth),
        animate(){return [...motions.keys()].map(toggleGate).some(Boolean);},
        quality(mode){qualityMode=mode;if(data)build(data);},
        dimensions(visible){measures.visible=visible;render();},
        environment(visible){surround.visible=visible;render();},
        image(){render();return canvas.toDataURL('image/png');},
        destroy(){
            observer.disconnect();orbit.dispose();cancelAnimationFrame(frameId);
            clearInstances(model);clearInstances(surround);clearDimensions(measures);
            sun.shadow.map?.dispose();resources.dispose();renderer.dispose();renderer.forceContextLoss();canvas.remove();
        }
    };
}
