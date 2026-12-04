import * as T from './three.module.min.js';
import {OrbitControls} from './orbit-controls.js';

export function createViewer(container) {
    const scene = new T.Scene();
    scene.background = new T.Color('#dce6ed');
    const renderer = new T.WebGLRenderer({antialias: true, preserveDrawingBuffer: true});
    const lowQuality = (navigator.hardwareConcurrency || 4) <= 4 || innerWidth < 720;
    renderer.setPixelRatio(Math.min(devicePixelRatio, lowQuality ? 1 : 1.65));
    renderer.shadowMap.enabled = !lowQuality;
    renderer.shadowMap.type = T.PCFShadowMap;
    renderer.toneMapping = T.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.35;
    renderer.domElement.setAttribute('aria-label','Przestrzenny model ogrodzenia');
    renderer.domElement.setAttribute('role','img');
    container.append(renderer.domElement);
    const camera = new T.PerspectiveCamera(42,1,.05,16000);
    camera.position.set(6,5,12);
    const orbit = new OrbitControls(camera,renderer.domElement);
    orbit.maxPolarAngle = Math.PI*.49;
    orbit.minDistance = .7;
    orbit.target.set(0,1,0);
    scene.add(new T.HemisphereLight('#fff8e9','#72836a',2.2));
    const sun = new T.DirectionalLight('#fff7e2',2.6);
    sun.position.set(-12,23,9);
    sun.castShadow = !lowQuality;
    sun.shadow.mapSize.set(1024,1024);
    sun.shadow.normalBias = .025;
    scene.add(sun,sun.target);
    const environment = new T.Group();
    let model = new T.Group();
    scene.add(environment,model);
    let moves=[], bounds=new T.Box3(), center=new T.Vector3(), size=new T.Vector3(), first=true;
    let open=false, raf=0, angle=0;
    const material=(color,roughness=.76,metalness=0)=>new T.MeshStandardMaterial({color,roughness,metalness});
    const cube=new T.BoxGeometry(1,1,1);
    const dummy=new T.Object3D();
    function dispose(group) {
        const materials = new Set();
        group.traverse(o=>{if(o.isMesh){materials.add(o.material);if(o.isInstancedMesh)o.dispose();}});
        for(const m of materials)m.dispose();
        group.clear();
    }
    function render() {
        renderer.render(scene,camera);
    }
    orbit.addEventListener('change',render);
    const resize=()=> {
        const width=container.clientWidth,height=container.clientHeight;
        if(!width||!height)return;
        renderer.setSize(width,height,false);
        camera.aspect=width/height;
        camera.updateProjectionMatrix();
        render();
    };
    new ResizeObserver(resize).observe(container);
    function view(name) {
        const span=Math.max(size.x,size.z,3);
        const focus=center.clone();
        focus.y=Math.min(size.y/2,1.3);
        const views={
            front:[0,span*.14,span*.98], street:[span*.52,span*.28,span*.8],
            yard:[-span*.4,span*.26,-span*.92], top:[0,span*1.35,.04],
            detail:[2.8,2.1,4.2]
        };
        if(name==='detail'&&moves.length){moves[0].pivot.getWorldPosition(focus);focus.y=.9;}
        const scale=name==='detail'?1:Math.max(1,1.35/camera.aspect);
        camera.position.copy(focus).add(new T.Vector3(...views[name]).multiplyScalar(scale));
        orbit.target.copy(focus);
        orbit.update();
        render();
    }

    function build(data) {
        cancelAnimationFrame(raf);
        open=false;angle=0;moves=[];
        dispose(model);dispose(environment);
        const steel=material(data.color,.46,.54);
        const cap=material(data.color,.36,.45);
        const mortar=material('#b5b4ab',.96);
        const block=material(data.style==='concrete'||data.style==='block'?data.color:'#969890',.94);
        const grass=material('#788f5a'), road=material('#626973'), pavement=material('#a9a09a');
        const plaster=material('#d8cdbc'), glass=material('#577081',.29,.3), leaves=material('#596e42');
        const d=data.details;
        if(d.ground==='slope') grass.color.set('#87925d');
        if(d.ground==='complex') grass.color.set('#8b805e');
        const h=data.height/100, base=data.foundation/100, post=(d.post||60)/1000;
        const bays=data.plan.reduce((n,r)=>n+r.length,0);
        const simple=bays>65, minimal=bays>400;
        const batches=new Map();
        function box(root,mat,x,y,z,w,ht,depth,rz=0,rx=0) {
            if(w<=0||ht<=0||depth<=0)return;
            if(root===model||root===environment) {
                if(!batches.has(mat))batches.set(mat,{root,boxes:[]});
                batches.get(mat).boxes.push([x,y,z,w,ht,depth,rz,rx]);
            } else {
                const mesh=new T.Mesh(cube,mat);
                mesh.position.set(x,y,z);mesh.scale.set(w,ht,depth);
                mesh.rotation.set(rx,0,rz);mesh.castShadow=true;mesh.receiveShadow=true;root.add(mesh);
            }
        }
        let x=0,z=0;
        // Static elements are batched per leg, keeping draw calls bounded for long designs.
        function flush(rotation=0,tx=0,tz=0) {
            for(const [mat,{root,boxes}] of batches) {
                const mesh=new T.InstancedMesh(cube,mat,boxes.length);
                for(const [i,[px,py,pz,w,yh,dp,rz,rx]] of boxes.entries()) {
                    dummy.position.set(px,py,pz);dummy.scale.set(w,yh,dp);dummy.rotation.set(rx,0,rz);dummy.updateMatrix();
                    mesh.setMatrixAt(i,dummy.matrix);
                }
                mesh.position.set(tx,0,tz);mesh.rotation.y=rotation;
                mesh.castShadow=root===model;mesh.receiveShadow=true;root.add(mesh);
            }
            batches.clear();
        }
        function panel(root, style, a, w, floor, height) {
            const profile=Math.min(.09,(d.profile||40)/1000);
            const spacing=(d.spacing||40)/1000;
            const y=floor+height/2;
            if(style==='mesh2d'||style==='mesh3d') {
                const columns=minimal?3:simple?8:Math.max(4,data.density);
                const wire=style==='mesh2d'?.007:.006;
                for(let j=0;j<=columns;j++){
                    const px=a+w*j/columns;
                    if(style==='mesh3d'&&!simple) {
                        const pts=[[0,0],[.17,0],[.21,.045],[.25,0],[.72,0],[.76,.045],[.80,0],[1,0]];
                        for(let i=1;i<pts.length;i++){
                            const [ya,za]=pts[i-1],[yb,zb]=pts[i];
                            const dy=(yb-ya)*height,dz=zb-za;
                            box(root,steel,px,floor+(ya+yb)*height/2,(za+zb)/2,wire,Math.hypot(dy,dz),wire,0,Math.atan2(dz,dy));
                        }
                    } else box(root,steel,px,y,0,wire,height,wire);
                }
                for(let i=0;i<=(minimal?4:9);i++){
                    const rows=minimal?4:9;
                    box(root,steel,a+w/2,floor+height*i/rows,0,w,wire,wire);
                    if(style==='mesh2d'&&!simple) box(root,steel,a+w/2,floor+height*i/rows+.012,.009,w,wire,wire);
                }
            } else if(style==='concrete'||style==='block'){
                box(root,mortar,a+w/2,y,0,w,height,.11);
                const rows=style==='block'?Math.ceil(height/.2):data.density;
                const columns=style==='block'?Math.ceil(w/(data.block_width/100)):1;
                for(let j=0;j<rows;j++)for(let i=0;i<columns;i++){
                    box(root,block,a+w*(i+.5)/columns,floor+height*(j+.5)/rows,0,w/columns-.009,height/rows-.009,.145);
                }
            } else {
                box(root,steel,a+w/2,floor+height*.14,0,w,.033,.048);
                box(root,steel,a+w/2,floor+height*.86,0,w,.033,.048);
                if(style==='vertical'){
                    const n=Math.max(2,Math.min(40,Math.floor(w/(profile+spacing))+Math.round((data.density-13)/2)));
                    for(let i=0;i<n;i++)box(root,steel,a+w*(i+.5)/n,y,0,profile,height,.045);
                } else {
                    const n=Math.min(32,Math.max(3,Math.floor(height/(profile+spacing*1.65))+data.density-7));
                    for(let i=0;i<n;i++){
                        const blade=style==='louver'?height/n*.92:Math.min(height/n*.83,profile*1.65);
                        box(root,steel,a+w/2,floor+height*(i+.5)/n,0,w,blade,.035,0,style==='louver'?.58:0);
                    }
                }
            }
        }
        for(const [index,run] of data.plan.entries()){
            const turn=index*Math.PI/2;
            const leg=new T.Group();
            leg.position.set(x,0,z);leg.rotation.y=turn;model.add(leg);
            let u=0;
            const column=(at)=>{
                box(model,steel,at,(h+base+.12)/2,0,post,h+base+.12,post);
                box(model,cap,at,h+base+.125,0,post*1.12,.025,post*1.12);
            };
            if(index===0)column(0);
            for(const bay of run){
                const w=bay.cm/100;
                if(bay.kind==='span'){
                    if(base)box(model,block,u+w/2,base/2,0,Math.max(.02,w-post),base,.15);
                    panel(model,data.style,u+post/2,Math.max(.02,w-post),base+.035,h);
                    if(!simple)for(const edge of [u+post/2,u+w-post/2]){
                        box(model,cap,edge,base+h*.25,0,.026,.036,.063);
                        box(model,cap,edge,base+h*.73,0,.026,.036,.063);
                    }
                } else {
                    const halves=bay.kind==='swing'?2:1;
                    const variant=data.style==='block'||data.style==='concrete'?'horizontal':data.style;
                    for(let half=0;half<halves;half++){
                        const pivot=new T.Group();
                        const sign=half===0?1:-1;
                        pivot.position.x=u+(half?w:0);
                        leg.add(pivot);
                        const width=w/halves-.045;
                        const start=sign===1?.022:-width-.022;
                        panel(pivot,variant,start,width,.08,h);
                        for(const edge of [start,start+width])box(pivot,steel,edge,h/2+.08,0,.036,h,.05);
                        box(pivot,steel,start+width/2,.095,0,width,.038,.06);
                        box(pivot,steel,start+width/2,h+.065,0,width,.038,.06);
                        if(bay.kind==='wicket')box(pivot,cap,start+width-.10,.94,.045,.10,.018,.036);
                        moves.push({kind:bay.kind,pivot,from:pivot.position.x,w,sign:(d.direction==='outside'?-1:1)*sign});
                    }
                    if(data.powered&&bay.kind!=='wicket')box(model,cap,u+w-.19,.105,.15,.23,.21,.23);
                    if(d.intercom&&bay.kind==='wicket')box(model,cap,u,1.1,.07,.07,.145,.05);
                }
                u+=w;column(u);
            }
            flush(turn,x,z);
            x+=Math.cos(turn)*u;z-=Math.sin(turn)*u;
        }
        model.updateMatrixWorld(true);
        bounds.setFromObject(model);bounds.getCenter(center);bounds.getSize(size);
        const span=Math.max(size.x,size.z,8);
        const frontZ=bounds.max.z+2.8;
        box(environment,grass,center.x,-.14,center.z,span+26,.22,span+25);
        box(environment,road,center.x,-.019,frontZ+2.8,span+22,.055,4.4);
        box(environment,pavement,center.x,-.007,frontZ,span+20,.072,1.25);
        const driveway=moves.find(m=>m.kind!=='wicket');
        const drivewayX=driveway?driveway.pivot.getWorldPosition(new T.Vector3()).x:center.x;
        const driveLength=Math.max(11,size.z+9);
        box(environment,pavement,drivewayX,-.009,center.z-1,4.1,.079,driveLength);
        if(!simple){
            for(let i=0;i<34;i++){
                const rowZ=center.z-1-driveLength/2+(i+.5)*driveLength/34;
                box(environment,road,drivewayX,.031,rowZ,4,.004,.012);
            }
            for(let i=1;i<8;i++)box(environment,road,drivewayX-2+i*.5,.031,center.z-1,.012,.004,driveLength-.1);
        }
        if(!simple){
            const houseZ=bounds.min.z-7.5;
            box(environment,plaster,center.x,1.55,houseZ,7.8,3.1,5.1);
            box(environment,road,center.x,3.19,houseZ,8.05,.22,5.35);
            box(environment,glass,center.x+.8,1.68,houseZ+2.56,4.35,1.63,.042);
            for(let i=0;i<4;i++)box(environment,steel,center.x-1.37+i*1.45,1.68,houseZ+2.59,.05,1.69,.06);
            for(const k of [-1,1]) {
                box(environment,leaves,center.x+k*5.2,.36,houseZ+2.3,.65,.72,.67,0,.14);
                box(environment,leaves,center.x+k*6.05,.28,houseZ+2.65,.6,.56,.67,0,.22);
            }
        }
        flush();
        sun.target.position.copy(center);sun.position.copy(center).add(new T.Vector3(-12,23,9));
        const shadowWidth=Math.min(40,span*.55+5);
        Object.assign(sun.shadow.camera,{left:-shadowWidth,right:shadowWidth,top:shadowWidth,bottom:-shadowWidth});
        sun.shadow.camera.updateProjectionMatrix();
        if(first){first=false;view('street');}
        render();
    }
    function animate() {
        if(!moves.length)return;
        open=!open;
        const start=performance.now(),from=angle,to=open?1:0;
        cancelAnimationFrame(raf);
        const duration=matchMedia('(prefers-reduced-motion: reduce)').matches?1:700;
        function frame(time){
            const t=Math.min(1,(time-start)/duration);
            angle=from+(to-from)*t*t*(3-2*t);
            for(const {kind,pivot,from,w,sign} of moves) {
                if(kind==='sliding')pivot.position.x=from+sign*w*.96*angle;
                else pivot.rotation.y=sign*Math.PI*.48*angle;
            }
            render();
            if(t<1)raf=requestAnimationFrame(frame);
        }
        raf=requestAnimationFrame(frame);
    }
    resize();
    return {build,view,animate,environment:(visible)=>{environment.visible=visible;render();}, image:()=>{
        render();return renderer.domElement.toDataURL('image/png');
    }};
}
