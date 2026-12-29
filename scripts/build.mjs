import {mkdir,copyFile} from 'node:fs/promises';
await mkdir('public/build',{recursive:true});
for(const [src,dest] of [['resources/css/app.css','app.css'],['resources/js/app.js','app.js'],['resources/js/exam.js','exam.js'],['resources/js/result.js','result.js']]) await copyFile(src,'public/build/'+dest);
console.log('Frontend build selesai.');
