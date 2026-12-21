import fs from 'node:fs/promises';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
import {build,transform} from 'esbuild';
const root=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'..');
const src=path.join(root,'resources/assets');
const raw=await fs.readFile(path.join(src,'globe-land.js'),'utf8');
const polygons=JSON.parse(raw.slice(raw.indexOf('export default ')+15).trim().replace(/;$/,''));
const bounds=polygons.map(p=>p.reduce((b,[x,y])=>[Math.min(b[0],x),Math.min(b[1],y),Math.max(b[2],x),Math.max(b[3],y)],[180,90,-180,-90]));
const inside=(x,y,p)=>{let a=false;for(let i=0,j=p.length-1;i<p.length;j=i++){const [xi,yi]=p[i],[xj,yj]=p[j];if((yi>y)!==(yj>y)&&x<(xj-xi)*(y-yi)/((yj-yi)||1e-8)+xi)a=!a}return a};
const round=n=>Math.round(n*10000)/10000;
const sphere=(lat,lon,type)=>{const a=lat*Math.PI/180,b=lon*Math.PI/180;return [round(Math.cos(a)*Math.cos(b)),round(Math.sin(a)),round(Math.cos(a)*Math.sin(b)),type]};
const points=[];
for(let i=0,n=6500;i<n;i++){const y=1-i/(n-1)*2,r=Math.sqrt(Math.max(0,1-y*y)),a=i*2.39996323,x=Math.cos(a)*r,z=Math.sin(a)*r,lat=Math.asin(y)*180/Math.PI,lon=Math.atan2(z,x)*180/Math.PI;if(polygons.some((p,j)=>lon>=bounds[j][0]&&lon<=bounds[j][2]&&lat>=bounds[j][1]&&lat<=bounds[j][3]&&inside(lon,lat,p)))points.push(sphere(lat,lon,i*37%100>89?1:i*37%100>78?2:0))}
for(let i=0,n=500;i<n;i++){const y=1-i/(n-1)*2,r=Math.sqrt(Math.max(0,1-y*y)),a=i*2.39996323;points.push([round(Math.cos(a)*r),round(y),round(Math.sin(a)*r),3])}
const coasts=[];for(const p of polygons)for(let i=0;i<p.length;i++){const [x,y]=p[i],[xx,yy]=p[(i+1)%p.length],steps=Math.min(50,Math.max(1,Math.ceil(Math.max(Math.abs(xx-x),Math.abs(yy-y))/1.2)));for(let s=0;s<steps;s++)coasts.push(sphere(y+(yy-y)*s/steps,x+(xx-x)*s/steps,0))}
const grid=[];for(let lat=-60;lat<=60;lat+=30){const line=[];for(let lon=-180;lon<=180;lon+=4)line.push(sphere(lat,lon,0));grid.push(line)}for(let lon=-150;lon<=180;lon+=30){const line=[];for(let lat=-88;lat<=88;lat+=4)line.push(sphere(lat,lon,0));grid.push(line)}
// Quantized binary vectors keep the prepared map smaller than JSON coordinates.
// 1/4096 of the sphere radius is below a quarter pixel at the largest viewport.
function encode(rows){const bytes=[];let lat=0,lon=0;const write=n=>{n=(n<<1)^(n>>31);while(n>127){bytes.push((n&127)|128);n>>>=7}bytes.push(n)};for(const p of rows){const nextLat=Math.round(Math.asin(Math.max(-1,Math.min(1,p[1])))*18000/Math.PI),nextLon=Math.round(Math.atan2(p[2],p[0])*18000/Math.PI);let dLon=nextLon-lon;if(dLon>18000)dLon-=36000;if(dLon< -18000)dLon+=36000;write(nextLat-lat);write(dLon);bytes.push(p[3]||0);lat=nextLat;lon=nextLon}return Buffer.from(bytes).toString('base64')}
const decode=`function point(lat,lon,type){const a=lat*Math.PI/180,b=lon*Math.PI/180;return [Math.cos(a)*Math.cos(b),Math.sin(a),Math.cos(a)*Math.sin(b),type]}function decode(s){const b=Uint8Array.from(atob(s),c=>c.charCodeAt(0)),out=[];let i=0,lat=0,lon=0;const read=()=>{let n=0,shift=0,c;do{c=b[i++];n|=(c&127)<<shift;shift+=7}while(c&128);return (n>>>1)^-(n&1)};while(i<b.length){lat+=read();lon+=read();out.push(point(lat/100,lon/100,b[i++]))}return out}`;
const makeGrid=`(()=>{const rows=[];for(let lat=-60;lat<=60;lat+=30){const row=[];for(let lon=-180;lon<=180;lon+=4)row.push(point(lat,lon,0));rows.push(row)}for(let lon=-150;lon<=180;lon+=30){const row=[];for(let lat=-88;lat<=88;lat+=4)row.push(point(lat,lon,0));rows.push(row)}return rows})()`;
await fs.writeFile(path.join(src,'sphere-data.js'),`// Prepared from the existing public-domain Natural Earth geography.\n${decode}\nexport const points=decode('${encode(points)}');\nexport const coasts=decode('${encode(coasts)}');\nexport const grid=${makeGrid};\n`);
const styleDirectory = path.join(root, 'public/assets/css');
const baseStyle = await fs.readFile(path.join(styleDirectory, 'remaster.css'), 'utf8');
const seasonalStyle = await fs.readFile(path.join(styleDirectory, 'remaster-season.css'), 'utf8');
const contentStyle = await fs.readFile(path.join(styleDirectory, 'remaster-content.css'), 'utf8');
const pageStyle = await fs.readFile(path.join(styleDirectory, 'remaster-pages.css'), 'utf8');
const fonts = ['onest-cyrillic.woff2', 'onest-latin.woff2'];
const stamps = await Promise.all(fonts.map(async font => Math.floor(
    (await fs.stat(path.join(root, 'public/assets/fonts', font))).mtimeMs / 1000,
)));
async function buildStyleBundle(name, styles) {
    let source = styles.join('\n');
    fonts.forEach((font, index) => {
        source = source.replaceAll(`../fonts/${font}`, `../fonts/${font}?v=${stamps[index]}`);
    });
    const result = await transform(source, {loader: 'css', minify: true, target: 'es2020'});
    await fs.writeFile(path.join(styleDirectory, name), result.code);
}
await buildStyleBundle('atlas-shell.min.css', [baseStyle, seasonalStyle]);
await buildStyleBundle('remaster.min.css', [baseStyle, contentStyle, pageStyle, seasonalStyle]);
const newsCss=await fs.readFile(path.join(root,'public/assets/css/news-editorial.css'),'utf8');
await fs.writeFile(path.join(root,'public/assets/css/news-editorial.min.css'),(await transform(newsCss,{loader:'css',minify:true,target:'es2020'})).code);
const cssDir = path.join(root, 'public/assets/css');
const atlasSheets = (await fs.readdir(cssDir)).filter(file => /^atlas(?:-[a-z]+)*\.css$/.test(file));
for (const file of atlasSheets) {
    const original = await fs.readFile(path.join(cssDir, file), 'utf8');
    const compressed = await transform(original, {loader: 'css', minify: true, target: 'es2020'});
    await fs.writeFile(path.join(cssDir, file.replace('.css', '.min.css')), compressed.code);
}
const jsDir=path.resolve(root,'public/assets/js');
const chunkDir=path.resolve(jsDir,'remaster-chunks');
if(!chunkDir.startsWith(jsDir+path.sep)||path.basename(chunkDir)!=='remaster-chunks')throw new Error('Unexpected generated chunk path');
await fs.rm(chunkDir,{recursive:true,force:true});
await build({entryPoints:[path.join(src,'remaster.js')],outdir:jsDir,bundle:true,format:'esm',splitting:true,minify:true,target:'es2020',chunkNames:'remaster-chunks/[name]-[hash]',metafile:true}).then(async r=>fs.writeFile(path.join(root,'storage/remaster-build.json'),JSON.stringify(r.metafile,null,2)));
console.log('Built remaster CSS, public JS and lazy globe. Geography is prepared at build time.');
