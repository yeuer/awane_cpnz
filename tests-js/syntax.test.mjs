import test from 'node:test';
import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import {spawnSync} from 'node:child_process';
for(const file of ['resources/js/app.js','resources/js/exam.js','resources/js/result.js','scripts/build.mjs'])test('Syntax '+file,()=>{const r=spawnSync(process.execPath,['--check',file],{encoding:'utf8'});assert.equal(r.status,0,r.stderr)});
test('Build outputs and no innerHTML injection in CAT',async()=>{let s=await readFile('resources/js/exam.js','utf8');assert.ok(!s.includes('.innerHTML'));assert.ok(s.includes('textContent'));assert.ok(s.includes('X-CSRF-TOKEN'))});

test('Review build is current and navigation is read-only',async()=>{const src=await readFile('resources/js/result.js','utf8'),built=await readFile('public/build/result.js','utf8');assert.equal(src,built);assert.ok(!src.includes('.innerHTML'));assert.ok(!src.includes('fetch('));assert.ok(src.includes('aria-current'));assert.ok(src.includes('article.hidden'));assert.ok(src.includes('history.replaceState'))});

test('Review number and next/previous select only one panel and retain the URL',async()=>{
    const {runInNewContext}=await import('node:vm');
    const source=await readFile('resources/js/result.js','utf8');
    const handlers={},numbers=[],panels=[];
    let url='http://example.test/exam/3/result',focused=null,scrolled=null;
    for(let i=1;i<=3;i++){
        const key=String(i),attrs={};
        numbers.push({dataset:{reviewPosition:key},href:url+'?soal='+key+'#pembahasan',
            current:false,attrs,classList:{toggle(_,active){numbers[i-1].current=active}},
            setAttribute(name,value){attrs[name]=value},removeAttribute(name){delete attrs[name]},
            getBoundingClientRect(){return {top:5,bottom:35}}});
        panels.push({dataset:{reviewQuestion:key},hidden:i!==1,
            querySelector(){return {focus(){focused=key}}},scrollIntoView(){scrolled=key},
            getBoundingClientRect(){return {top:10,bottom:500}}});
    }
    const nav={querySelectorAll:()=>numbers,contains:link=>numbers.includes(link),getBoundingClientRect:()=>({top:0,bottom:100}),scrollTop:0};
    const counter={textContent:''};
    const grid={dataset:{current:'1'},querySelectorAll:()=>panels,contains:()=>true,addEventListener:(name,fn)=>handlers[name]=fn};
    const document={getElementById:id=>({'review-grid':grid,'review-numbers':nav,'review-counter':counter})[id]};
    const context={document,window:{matchMedia:()=>({matches:false}),addEventListener(){}},
        history:{state:null,replaceState(_state,_title,value){url=value}},innerHeight:900,URL,
        location:{href:url}};
    runInNewContext(source,context);
    const click=link=>handlers.click({target:{closest:()=>link},button:0,preventDefault(){}});
    click(numbers[1]);
    assert.deepEqual(panels.map(x=>x.hidden),[true,false,true]);
    assert.equal(numbers[1].attrs['aria-current'],'true');
    assert.equal(numbers[0].attrs['aria-current'],undefined);
    assert.equal(counter.textContent,'Soal 2 / 3');
    assert.match(url,/soal=2/);
    click({dataset:{reviewPosition:'3'},href:numbers[2].href});
    assert.deepEqual(panels.map(x=>x.hidden),[true,true,false]);
    assert.equal(focused,'3');assert.equal(scrolled,'3');assert.match(url,/soal=3/);
});
