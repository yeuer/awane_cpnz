import test from 'node:test';
import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import {runInNewContext} from 'node:vm';
const src=await readFile(new URL('../resources/js/exam.js',import.meta.url),'utf8');
const key='awane-v9-pending-7-3';
function storage(initial={}){
    const map=new Map(Object.entries(initial));
    return {getItem:k=>map.get(k)??null,setItem:(k,v)=>map.set(k,v),removeItem:k=>map.delete(k),key:i=>[...map.keys()][i]??null,get length(){return map.size}};
}
function mockElement(){
    const handlers={},attrs={};
    return {handlers,children:[],dataset:{},textContent:'',hidden:false,disabled:false,classList:{toggle(){}},
        getAttribute:k=>attrs[k]??null,setAttribute:(k,v)=>attrs[k]=v,removeAttribute:k=>delete attrs[k],
        replaceChildren(){this.children=[]},append(...els){this.children.push(...els)},addEventListener:(k,fn)=>handlers[k]=fn};
}
const nextTurn=()=>new Promise(resolve=>setImmediate(resolve));
const flush=async()=>{for(let i=0;i<5;i++)await nextTurn()};
function fixture({online=true,mode='exam',initial={},lockUnavailable=false,response=()=>({finished:false,remaining:null})}={}){
    const fields=new Map(), elem=id=>{if(!fields.has(id))fields.set(id,mockElement());return fields.get(id)};
    const local=storage(initial), session=storage(), events={}, calls=[], timers=new Map();
    let timerId=0, assigned=null, reloaded=false;
    elem('exam-data').dataset={user:'7',attempt:'3',mode,remaining:'',answer:'/exam/3/answer',status:'/exam/3/status',result:'/exam/3/result',favoriteBase:'/exam/3/favorite'};
    elem('finish-form').setAttribute('action','/exam/3/finish');elem('finish-button').textContent='Selesaikan ujian';
    elem('question-json').textContent=JSON.stringify([11,12,13].map((id,i)=>({id,position:i+1,body:'Soal '+id,category:'TIU',selected:null,doubtful:false,options:[{label:'A',body:'A'},{label:'B',body:'B'}]})));
    const navigator={onLine:online};
    if(lockUnavailable)navigator.locks={request:async(_key,_options,cb)=>cb(null)};
    const ctx={document:{getElementById:elem,querySelector:()=>({content:'csrf'}),createElement:mockElement},
        navigator,window:{localStorage:local,sessionStorage:session,addEventListener:(k,fn)=>events[k]=fn},
        location:{href:'https://cpnz.test/exam/3',assign:url=>assigned=url,reload:()=>reloaded=true},
        confirm:()=>true,URL,AbortController,
        setTimeout:(fn,ms)=>{const id=++timerId;timers.set(id,{fn,ms});return id},clearTimeout:id=>timers.delete(id),setInterval:()=>0,
        fetch:async(url,opts)=>{
            const body=opts.body?JSON.parse(opts.body):null;calls.push({url,body,method:opts.method});
            const value=await response(url,body,opts);
            const status=value.http??200;
            return {ok:status>=200&&status<300,status,redirected:false,headers:{get:()=> 'application/json'},json:async()=>value};
        }};
    runInNewContext(src,ctx);
    return {elem,local,session,events,calls,timers,navigator,
        get assigned(){return assigned},get reloaded(){return reloaded},
        pending:()=>JSON.parse(local.getItem(key)||'[]'),
        choose(i){elem('options').children[i].handlers.click()},
        finish(){elem('finish-form').handlers.submit({preventDefault(){}})},
        async runScheduled(){for(const [id,t] of [...timers])if(t.ms<1000){timers.delete(id);t.fn()}await flush()}
    };
}
const ack=body=>({finished:false,remaining:null,answers:body.answers.map(p=>({question_id:p.question_id,selected:p.selected,doubtful:p.doubtful}))});
test('offline edits persist immediately and navigation does not await server',async()=>{
    const f=fixture({online:false});
    f.choose(0);assert.equal(f.elem('next').disabled,false);
    assert.equal(f.pending()[0].selected,'A');
    f.elem('next').onclick();f.choose(1);
    assert.equal(f.pending().length,2);
    assert.match(f.elem('summary').textContent,/2\/3 dijawab/);
    await f.runScheduled();assert.equal(f.calls.length,0);
    f.finish();assert.equal(f.assigned,null);assert.equal(f.pending().length,2);
});
test('recover local queue after reload then batch sync on reconnect',async()=>{
    const f=fixture({online:false,initial:{[key]:JSON.stringify([{question_id:11,selected:'B',doubtful:false}])},response:(url,body)=>ack(body)});
    assert.match(f.elem('options').children[1].className,/selected/);
    f.elem('next').onclick();f.choose(0);
    f.navigator.onLine=true;f.events.online();await flush();
    assert.equal(f.calls.length,1);assert.equal(f.calls[0].body.answers.length,2);
    assert.deepEqual(f.pending(),[]);
    assert.match(f.elem('save-status').textContent,/tersimpan di server/);
});
test('changing choice during a slow request retains newer choice until acknowledged',async()=>{
    let release;
    const f=fixture({response:(url,body)=>new Promise(resolve=>{release=()=>resolve(ack(body))})});
    f.choose(0);await f.runScheduled();
    assert.equal(f.calls.length,1);assert.equal(f.elem('next').disabled,false);
    f.choose(1);assert.equal(f.pending()[0].selected,'B');
    release();await flush();
    assert.equal(f.pending()[0].selected,'B');
    assert.match(f.elem('options').children[1].className,/selected/);
    // After user-confirmed completion, the newest pending state is sent, not the stale one.
    f.finish();await flush();assert.equal(f.calls[1].url,'/exam/3/finish');
    assert.equal(f.calls[1].body.answers[0].selected,'B');
});
test('finish sends pending decisions atomically; confirmed finish navigates',async()=>{
    const f=fixture({response:(url,body)=>({finished:true,remaining:10,answers:body.answers})});
    f.choose(0);f.elem('next').onclick();f.choose(1);f.finish();await flush();
    assert.equal(f.calls.length,1);assert.equal(f.calls[0].url,'/exam/3/finish');
    assert.equal(f.calls[0].body.answers.length,2);assert.equal(f.assigned,'/exam/3/result');
    assert.deepEqual(f.pending(),[]);
});
test('500 on finish keeps pending local and permits retry',async()=>{
    const f=fixture({response:()=>({http:500})});
    f.choose(0);f.finish();await flush();
    assert.equal(f.assigned,null);assert.equal(f.pending().length,1);
    assert.equal(f.elem('finish-button').disabled,false);
    assert.match(f.elem('save-status').textContent,/HTTP 500/);
});
test('expired server result retains unconfirmed local changes for result warning',async()=>{
    const f=fixture({response:()=>({finished:true,remaining:0,answers:[{question_id:11,selected:null,doubtful:false}]})});
    f.choose(1);f.finish();await flush();
    assert.equal(f.assigned,'/exam/3/result');
    assert.equal(f.pending()[0].selected,'B');
});
test('learning mode locks local choice even offline and never shows unconfirmed feedback',()=>{
    const f=fixture({online:false,mode:'learn'});
    f.choose(0);assert.equal(f.elem('options').children[1].disabled,true);
    assert.equal(f.elem('feedback').hidden,true);assert.equal(f.pending()[0].selected,'A');
});
test('419 retains queue, stops automatic retry and offers reload',async()=>{
    const f=fixture({response:()=>({http:419})});
    f.choose(0);await f.runScheduled();
    assert.equal(f.pending().length,1);assert.match(f.elem('save-status').textContent,/419/);
    assert.equal(f.elem('sync-now').hidden,false);
    f.elem('sync-now').onclick();assert.equal(f.reloaded,true);
});
test('request timeout releases the worker and retains the queued choice',async()=>{
    const f=fixture({response:(_url,_body,opts)=>new Promise((_resolve,reject)=>opts.signal.addEventListener('abort',()=>reject(Object.assign(new Error('aborted'),{name:'AbortError'}))))});
    f.choose(0);await f.runScheduled();
    const timeout=[...f.timers.values()].find(t=>t.ms===15000);assert.ok(timeout);
    timeout.fn();await flush();
    assert.equal(f.pending()[0].selected,'A');
    assert.equal(f.elem('next').disabled,false);
    assert.match(f.elem('save-status').textContent,/tidak merespons tepat waktu/);
});
test('second browser tab cannot overwrite an active local queue',async()=>{
    const f=fixture({lockUnavailable:true,initial:{[key]:JSON.stringify([{question_id:11,selected:'B',doubtful:false}])}});
    await flush();
    assert.equal(f.elem('options').children[0].disabled,true);
    assert.equal(f.elem('finish-button').disabled,true);
    f.choose(0);
    assert.equal(f.pending()[0].selected,'B');
    assert.match(f.elem('save-status').textContent,/tab lain/);
});
test('built exam source matches',async()=>assert.equal(src,await readFile(new URL('../public/build/exam.js',import.meta.url),'utf8')));
