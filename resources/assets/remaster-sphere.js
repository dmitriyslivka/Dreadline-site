
import {points,coasts,grid} from './sphere-data.js';
export function initSphere(){
 const canvas=document.querySelector('[data-network-sphere]');if(!canvas)return;
 const ctx=canvas.getContext('2d');if(!ctx)return;
 const motion=matchMedia('(prefers-reduced-motion: reduce)');let reduced=motion.matches;
 let w=0,h=0,r=0,yaw=-1.12,pitch=.3,visible=false,drag=false,lastX=0,lastY=0,frame=0,lastTime=0,paused=false;
 const resize=()=>{const box=canvas.getBoundingClientRect();w=box.width;h=box.height;r=Math.min(w,h)*.435;const dpr=Math.min(1.5,devicePixelRatio||1);canvas.width=Math.round(w*dpr);canvas.height=Math.round(h*dpr);ctx.setTransform(dpr,0,0,dpr,0,0);draw();};
 function project(p,cy,sy,cx,sx){const x=p[0]*cy+p[2]*sy,z=-p[0]*sy+p[2]*cy;return [w/2+x*r,h/2-(p[1]*cx-z*sx)*r*.98,p[1]*sx+z*cx];}
 function draw(){if(!w)return;const cy=Math.cos(yaw),sy=Math.sin(yaw),cx=Math.cos(pitch),sx=Math.sin(pitch);ctx.clearRect(0,0,w,h);
 const glow=ctx.createRadialGradient(w/2,h/2,r*.45,w/2,h/2,r*1.25);glow.addColorStop(0,'rgba(48,109,220,.16)');glow.addColorStop(.8,'rgba(38,93,196,.06)');glow.addColorStop(1,'rgba(38,93,196,0)');ctx.fillStyle=glow;ctx.fillRect(0,0,w,h);
 const core=ctx.createRadialGradient(w/2-r*.3,h/2-r*.35,0,w/2,h/2,r);core.addColorStop(0,'rgba(15,40,80,.8)');core.addColorStop(1,'rgba(3,13,32,.9)');ctx.fillStyle=core;ctx.beginPath();ctx.arc(w/2,h/2,r,0,Math.PI*2);ctx.fill();
 ctx.save();ctx.beginPath();ctx.arc(w/2,h/2,r,0,Math.PI*2);ctx.strokeStyle='rgba(88,157,255,.65)';ctx.lineWidth=1.2;ctx.shadowColor='#3178ed';ctx.shadowBlur=16;ctx.stroke();ctx.restore();
 ctx.lineWidth=.65;ctx.strokeStyle='rgba(84,142,230,.14)';for(const line of grid){ctx.beginPath();let active=false;for(const p of line){const a=project(p,cy,sy,cx,sx);if(a[2]>.025){if(active)ctx.lineTo(a[0],a[1]);else ctx.moveTo(a[0],a[1]);active=true}else active=false}ctx.stroke()}
 ctx.strokeStyle='rgba(95,118,255,.3)';ctx.lineWidth=.9;ctx.beginPath();ctx.ellipse(w/2,h/2,r*1.12,r*.3,-.35,0,Math.PI*2);ctx.stroke();ctx.strokeStyle='rgba(129,102,239,.24)';ctx.beginPath();ctx.ellipse(w/2,h/2,r*1.13,r*.4,.5,0,Math.PI*2);ctx.stroke();
 // Batch points by tone: only four fill operations instead of thousands of paint changes.
 for(let type=0;type<4;type++){ctx.fillStyle=['#87baff','#77d9ed','#a8a3ff','#6284b8'][type];ctx.globalAlpha=type===3?.14:.8;ctx.beginPath();for(const p of points){if(p[3]!==type)continue;const a=project(p,cy,sy,cx,sx);if(a[2]<=.015)continue;const radius=(type===3?.5:1.05)*(a[2]+2)/2.5;ctx.moveTo(a[0]+radius,a[1]);ctx.arc(a[0],a[1],radius,0,Math.PI*2)}ctx.fill()}
 ctx.fillStyle='#a5d2ff';ctx.globalAlpha=.75;ctx.beginPath();for(const p of coasts){const a=project(p,cy,sy,cx,sx);if(a[2]<=.03)continue;ctx.moveTo(a[0]+.7,a[1]);ctx.arc(a[0],a[1],.7,0,Math.PI*2)}ctx.fill();ctx.globalAlpha=1;
 }
 function loop(now){frame=0;if(!visible||document.hidden||reduced||paused)return;if(now-lastTime>=33){if(!drag)yaw+=.0018;draw();lastTime=now}frame=requestAnimationFrame(loop);}
 function schedule(){if(!frame&&visible&&!document.hidden&&!reduced&&!paused)frame=requestAnimationFrame(loop)}
 const observer=new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;if(visible){draw();schedule()}else if(frame){cancelAnimationFrame(frame);frame=0}},{threshold:0});observer.observe(canvas);
 document.addEventListener('visibilitychange',()=>{if(document.hidden){cancelAnimationFrame(frame);frame=0}else schedule()});
 motion.addEventListener('change',()=>{reduced=motion.matches;if(reduced){cancelAnimationFrame(frame);frame=0;draw()}else schedule()});
 canvas.addEventListener('pointerdown',e=>{drag=true;lastX=e.clientX;lastY=e.clientY;canvas.setPointerCapture(e.pointerId)});
 canvas.addEventListener('pointermove',e=>{if(!drag)return;yaw+=(e.clientX-lastX)*.006;pitch=Math.max(-1,Math.min(1,pitch+(e.clientY-lastY)*.004));lastX=e.clientX;lastY=e.clientY;draw()});
 for(const event of ['pointerup','pointercancel','lostpointercapture'])canvas.addEventListener(event,()=>{drag=false});
 // Pause rotation while a player reads or interacts with an overlaid project card.
 canvas.parentElement.addEventListener('focusin',()=>{paused=true});canvas.parentElement.addEventListener('focusout',()=>{paused=false;schedule()});
 new ResizeObserver(resize).observe(canvas);resize();
}
