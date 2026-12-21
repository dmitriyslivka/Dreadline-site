import path from 'node:path';
import {fileURLToPath} from 'node:url';
import {build} from 'esbuild';
const root=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'..');
await build({entryPoints:[path.join(root,'resources/assets/admin.js')],outfile:path.join(root,'public/assets/js/admin.js'),bundle:true,format:'iife',minify:true,target:'es2020'});
await build({entryPoints:[path.join(root,'resources/assets/admin.css')],outfile:path.join(root,'public/assets/css/admin.min.css'),minify:true});
console.log('Built Atlas admin JS and CSS. Public assets are unchanged.');
