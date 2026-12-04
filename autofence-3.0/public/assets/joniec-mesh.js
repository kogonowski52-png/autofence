import {paintBox} from './fence-mesh.js?v=joniec';

const m=mm=>mm/1000;

export function buildJoniecShell(box,run,steel,materials,detail){
    const j=run.joniec;
    const base=j.base;
    const foundation=j.settings.footing_width/1000;
    const below=j.settings.footing_depth/1000;
    const infillHeight=run.style.height/100;
    const stone=(row,index)=>materials.tones[Math.abs(row*17+index*11+row*index)%materials.tones.length];
    for(const [from,to] of j.footings){
        box(steel.base,m(from+to)/2,-below/2,0,m(to-from),below,foundation);
    }

    function section(from,to,z,depth,courses,nominal,course,cap,index){
        const width=to-from;
        const height=courses*course;
        if(!courses||width<=0)return;
        if(detail===0&&width>1){
            box(stone(0,index),from+width/2,height/2,z,width,height,depth);
        } else {
            for(let row=0;row<courses;row++){
                const y=(row+.5)*course;
                let start=from;
                let size=detail>0&&row%2&&width>nominal?nominal/2:nominal;
                let i=0;
                while(start<to-.001){
                    const end=Math.min(to,start+size);
                    const w=end-start;
                    box(stone(row,i+index),start+w/2,y,z,Math.max(.001,w-.0055),course-.006,depth);
                    if(j.texture==='split'&&detail===2){
                        for(const side of [-1,1]){
                            box(stone(row+1,i+index),start+w*.27,y+.012,z+side*depth/2,w*.43,course*.62,.004);
                        }
                    }
                    start=end;
                    size=nominal;
                    i++;
                }
            }
        }
        if(!cap)return;
        const pieces=Math.ceil(width/m(cap.w));
        for(let i=0;i<pieces;i++){
            const start=from+i*m(cap.w),w=Math.min(m(cap.w),to-start);
            box(materials.cap,start+w/2,height+m(cap.h)/2,z,Math.max(.001,w-.002),m(cap.h),m(cap.d));
        }
    }

    run.posts.forEach((post,i)=>{
        const x=m(post.x_mm),w=m(post.w_mm),depth=m(post.d_mm),height=m(post.h_mm);
        if(post.kind==='steel'){
            box(steel.steel,x+w/2,height/2,0,w,height,depth);
            box(steel.cap,x+w/2,height+.008,0,w+.006,.017,depth+.006);
            return;
        }
        const course=m(j.post_h_mm);
        section(x,x+w,0,depth,post.layers,w,course,null,i);
        if(post.cap){
            const cap=post.cap,plateWidth=m(cap.w),plateDepth=m(cap.d);
            for(let k=0;k<cap.count;k++){
                const center=k-(cap.count-1)/2;
                box(materials.cap,x+w/2+(cap.along?plateWidth*center:0),height+m(cap.h)*.5,cap.along?0:plateDepth*center,
                    plateWidth-.002,m(cap.h),plateDepth-.002);
            }
        }
    });
    for(const [index,bay] of run.bays.entries()){
        if(bay.kind!=='span')continue;
        const a=m(bay.from_mm),b=m(bay.to_mm);
        section(a,b,0,m(base.d),bay.courses,m(base.w),m(base.h),base.cap,index);
        if(!bay.metal)continue;
        const gap=.023;
        const bottom=m(bay.base_top_mm)+.026;
        const end=b-gap;
        if(end<=a+gap)continue;
        paintBox(box,steel,a+gap,end-a-gap,bottom,infillHeight,j.infill,detail);
        for(const x of [a+gap,end]){
            box(steel.steel,x,bottom+infillHeight*.5,0,.038,infillHeight,.054);
            for(const fraction of [.22,.77]){
                const y=bottom+fraction*infillHeight;
                box(steel.ash,x,y,0,.075,.061,.067);
                box(steel.zinc,x,y,-.040,.025,.025,.015);
            }
        }
    }
}

export function paintMountedJoniecDevice(box,steel,item,inward) {
    const x=item.offset/100;
    const h=(item.height_mm??1500)/1000;
    const z=-inward*((item.depth_mm??150)/2000+.014);
    const y=Math.min(h-.18,1.43);
    if(item.kind==='intercom'){
        box(steel.hardware,x-.068,y,z,.082,.172,.037);
        box(steel.zinc,x-.068,y,z-inward*.021,.066,.148,.014);
        box(steel.pane,x-.068,y+.041,z-inward*.028,.026,.027,.009);
    } else if(item.kind==='letterbox'){
        box(steel.zinc,x+.05,Math.max(.35,y-.28),z,.245,.135,.040);
        box(steel.hardware,x+.05,Math.max(.35,y-.28)+.026,z-inward*.025,.206,.023,.013);
    } else if(item.kind==='lighting'){
        box(steel.ash,x,h+.037,0,.115,.07,.111);
        box(steel.amber,x,h+.092,0,.102,.056,.102);
    }
}
