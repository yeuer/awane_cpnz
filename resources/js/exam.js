(()=>{
'use strict';
const get=id=>document.getElementById(id), data=get('exam-data');
if(!data)return;
const questions=JSON.parse(get('question-json').textContent);
if(!questions.length)return;
const byId=new Map(questions.map(q=>[q.id,q]));
const csrf=document.querySelector('meta[name=csrf-token]').content, mode=data.dataset.mode;
const answerUrl=data.dataset.answer, statusUrl=data.dataset.status, finishUrl=get('finish-form').getAttribute('action');
const key='awane-v9-pending-'+data.dataset.user+'-'+data.dataset.attempt;
const positionKey='awane-v9-position-'+data.dataset.user+'-'+data.dataset.attempt;
const pending=new Map(), edited=new Map(), confirmed=new Map(questions.map(q=>[q.id,{selected:q.selected??null,doubtful:!!q.doubtful}]));
let index=0, deadline=data.dataset.remaining===''?null:Date.now()+Number(data.dataset.remaining)*1000;
let stopped=false, inFlight=false, finishing=false, error='', blocked=false, retry=0, nextTry=0, lastStatus=0, storageOK=true;
let followup=null, tabBlocked=false;
const finishButton=get('finish-button'), finishLabel=finishButton.textContent;
const stateOf=p=>({selected:p.selected??null,doubtful:!!p.doubtful});
const same=(a,b)=>!!a&&!!b&&a.selected===b.selected&&a.doubtful===b.doubtful;
const localState=(q,p)=>{q.selected=p.selected;q.doubtful=p.doubtful};
const online=()=>navigator.onLine!==false;
const stores=()=>{const list=[];for(const name of ['localStorage','sessionStorage'])try{list.push(window[name])}catch{}return list};
function persist(){
    let success=false;
    for(const store of stores())try{store.setItem(key,JSON.stringify([...pending.values()]));success=true}catch{}
    storageOK=success;
}
function restore(){
    let rows=null;
    for(const store of stores())try{const raw=store.getItem(key);if(raw!==null){rows=JSON.parse(raw);break}}catch{}
    // Recover pending answers from V8's sessionStorage (including its absolute
    // HTTP/HTTPS keys). Only accept entries from this attempt's own question IDs.
    if(!Array.isArray(rows)){
        rows=[];
        try{
            const legacy=window.sessionStorage, path=new URL(answerUrl,location.href).pathname;
            for(let i=0;i<legacy.length;i++){
                const k=legacy.key(i);
                if(!k?.startsWith('awane-pending-'))continue;
                if(new URL(k.slice('awane-pending-'.length),location.href).pathname!==path)continue;
                const old=JSON.parse(legacy.getItem(k)||'[]');if(Array.isArray(old))rows.push(...old);
            }
        }catch{}
    }
    for(const p of rows){
        if(!p||!byId.has(p.question_id)||![null,'A','B','C','D','E'].includes(p.selected)||typeof p.doubtful!=='boolean')continue;
        const q=byId.get(p.question_id), actual=confirmed.get(q.id);
        const desired=stateOf(p);
        // Learning mode may already have committed before the response was lost.
        if(mode==='learn'&&actual.selected)desired.selected=actual.selected;
        if(!same(desired,actual)){const item={question_id:q.id,...desired};pending.set(q.id,item);edited.set(q.id,item);localState(q,desired)}
    }
    try{index=Math.max(0,Math.min(questions.length-1,Number(window.sessionStorage.getItem(positionKey))||0))}catch{}
    persist();
    if(storageOK){
        try{
            const legacy=window.sessionStorage, path=new URL(answerUrl,location.href).pathname, oldKeys=[];
            for(let i=0;i<legacy.length;i++){
                const k=legacy.key(i);
                if(k?.startsWith('awane-pending-')&&new URL(k.slice('awane-pending-'.length),location.href).pathname===path)oldKeys.push(k);
            }
            oldKeys.forEach(k=>legacy.removeItem(k));
        }catch{}
    }
}
function failure(message,code=0){const e=new Error(message);e.code=code;return e}
async function request(url,body=null,timeout=15000){
    const controller=new AbortController();
    const timer=setTimeout(()=>controller.abort(),timeout);
    try{
        const headers={Accept:'application/json'};
        if(body!==null){headers['Content-Type']='application/json';headers['X-CSRF-TOKEN']=csrf}
        const res=await fetch(url,{method:body===null?'GET':'POST',headers,body:body===null?undefined:JSON.stringify(body),
            credentials:'same-origin',cache:'no-store',signal:controller.signal});
        if(!res.ok)throw failure('HTTP '+res.status,res.status);
        if(res.redirected||!(res.headers.get('content-type')||'').includes('application/json'))throw failure('Server tidak mengirim JSON (login atau halaman proteksi Cloudflare).',res.redirected?401:0);
        return await res.json();
    }catch(e){
        if(e.name==='AbortError')throw failure('Server tidak merespons tepat waktu.');
        if(e instanceof TypeError)throw failure('Koneksi ke server terputus.');
        throw e;
    }finally{clearTimeout(timer)}
}
function describe(e){
    const messages={401:'Sesi login habis. Masuk kembali lalu lanjutkan ujian.',403:'Akses ditolak (HTTP 403). Periksa akses atau Cloudflare.',419:'Sesi keamanan habis (HTTP 419). Muat ulang halaman.',422:'Server menolak data (HTTP 422). Muat ulang halaman.',429:'Terlalu banyak request (HTTP 429). Sinkronisasi akan dicoba lagi.',500:'Kesalahan aplikasi/server (HTTP 500).',502:'Gateway tidak dapat menghubungi server (HTTP 502).',503:'Server sedang tidak tersedia (HTTP 503).',504:'Gateway timeout (HTTP 504).',524:'Server terlalu lama merespons (HTTP 524).'};
    return messages[e.code]||e.message||'Koneksi gagal.';
}
function refreshStatus(){
    const n=pending.size;
    let s;
    if(tabBlocked)s='Ujian terbuka di tab lain. Tutup tab tersebut, lalu muat ulang halaman ini.';
    else if(stopped)s='Ujian selesai.';
    else if(finishing)s='Menyelesaikan ujian… jangan tutup halaman.';
    else if(error)s=error+(n?' '+n+' perubahan belum diterima server.':'');
    else if(!online())s='Offline. '+(n?n+' perubahan menunggu sinkronisasi.':'Jawaban sebelumnya tersimpan di server.');
    else if(n)s=n+' perubahan '+(inFlight?'sedang disinkronkan…':'tersimpan sementara, menunggu sinkronisasi.');
    else s='Semua jawaban tersimpan di server.';
    if(n&&!storageOK)s+=' Penyimpanan browser tidak tersedia; jangan tutup halaman.';
    get('save-status').textContent=s;
    get('sync-now').hidden=!n&&!error&&!blocked&&!tabBlocked;
    get('sync-now').disabled=inFlight||finishing||stopped;
    const done=questions.filter(x=>x.selected).length, doubt=questions.filter(x=>x.doubtful).length;
    get('summary').textContent=done+'/'+questions.length+' dijawab · '+doubt+' ragu-ragu'+(n?' · '+n+' belum diterima server':'');
    finishButton.disabled=finishing||stopped||tabBlocked;
    finishButton.textContent=finishing?'Menyelesaikan…':finishLabel;
}
function expiredLocally(){return deadline!==null&&Date.now()>=deadline}
function render(){
    const q=questions[index];
    get('category').textContent=q.category;get('position').textContent='Soal '+q.position+' dari '+questions.length;
    get('question-body').textContent=q.body;
    const img=get('question-image');img.hidden=!q.image;
    if(q.image){if(img.getAttribute('src')!==q.image)img.setAttribute('src',q.image)}else img.removeAttribute('src');
    const locked=tabBlocked||stopped||finishing||expiredLocally(), learned=mode==='learn'&&!!q.selected;
    get('options').replaceChildren();
    for(const o of q.options){
        const b=document.createElement('button');b.type='button';b.className='option-btn'+(q.selected===o.label?' selected':'');
        b.disabled=locked||learned;
        const label=document.createElement('b'),txt=document.createElement('span');label.textContent=o.label;txt.textContent=o.body;b.append(label,txt);
        b.addEventListener('click',()=>save(q,o.label,q.doubtful));get('options').append(b);
    }
    const f=get('feedback');f.hidden=!q.feedback;f.replaceChildren();
    if(q.feedback){
        const title=document.createElement('b'),p=document.createElement('p');
        title.textContent=(q.feedback.correct?'Benar / pilihan terbaik':'Kurang optimal')+' · Kunci '+q.feedback.key+' · '+q.feedback.score+'/'+q.feedback.max+' poin';
        p.textContent=q.feedback.explanation;f.append(title,p);
    }
    get('doubt').textContent=q.doubtful?'Hapus tanda ragu-ragu':'Tandai ragu-ragu';get('doubt').disabled=locked;
    get('clear-answer').disabled=locked||learned;
    get('favorite').hidden=!(mode==='learn'&&q.feedback);
    get('prev').disabled=index===0||stopped;get('next').disabled=index===questions.length-1||stopped;
    get('numbers').replaceChildren();
    questions.forEach((x,i)=>{
        const b=document.createElement('button');b.type='button';
        b.className='nav-num'+(x.doubtful?' doubtful':x.selected?' answered':'')+(index===i?' current':'');
        b.textContent=x.position+(pending.has(x.id)?'•':'');
        if(pending.has(x.id))b.title='Perubahan belum diterima server';
        b.disabled=stopped;b.onclick=()=>navigate(i);get('numbers').append(b);
    });
    refreshStatus();
}
function navigate(i){
    if(stopped)return;
    index=Math.max(0,Math.min(questions.length-1,i));try{window.sessionStorage.setItem(positionKey,String(index))}catch{}
    render();
}
function save(q,selected,doubtful){
    if(tabBlocked||stopped||finishing||expiredLocally()||(mode==='learn'&&q.selected&&selected!==q.selected))return;
    const desired={question_id:q.id,selected,doubtful:!!doubtful};
    localState(q,desired);
    // Keep a revert in the queue even if equal to the previously confirmed state:
    // an older request may still be in flight.
    pending.set(q.id,desired);edited.set(q.id,desired);persist();render();
    schedule(180);
}
function schedule(ms=0){
    if(stopped||tabBlocked)return;
    if(followup!==null)clearTimeout(followup);
    followup=setTimeout(()=>{followup=null;pump()},ms);
}
function syncClock(s){
    if(typeof s.remaining==='number'&&Number.isFinite(s.remaining)){
        const serverDeadline=Date.now()+Math.max(0,s.remaining)*1000;
        deadline=serverDeadline;
    }
}
function complete(s){
    stopped=true;finishing=false;
    // Compare on the result page too, including lost-response/reload scenarios.
    // Never silently discard pending choices that were not received before expiry.
    if(Array.isArray(s.answers)){
        const actual=new Map(s.answers.map(x=>[x.question_id,stateOf(x)]));
        for(const [id,p] of edited)if(!same(p,actual.get(id)))pending.set(id,p);
        for(const [id,p] of pending)if(same(p,actual.get(id)))pending.delete(id);
    }
    persist();render();
    if(pending.size&&!storageOK)window.alert?.(pending.size+' perubahan belum diterima server saat ujian ditutup. Hasil memakai data dari server.');
    location.assign(data.dataset.result);
}
function reconcile(s,sent){
    if(!Array.isArray(s.answers))throw failure('Respons penyimpanan tidak lengkap.');
    const response=new Map(s.answers.map(x=>[x.question_id,x]));
    if(sent.some(x=>!response.has(x.question_id)))throw failure('Respons penyimpanan tidak lengkap.');
    for(const item of sent){
        const q=byId.get(item.question_id), out=response.get(item.question_id), actual=stateOf(out);
        confirmed.set(q.id,actual);
        if(out.feedback)q.feedback=out.feedback;
        const current=pending.get(q.id);
        if(current&&mode==='learn'&&(out.locked||(actual.selected&&current.selected!==actual.selected))){
            const desired={...current,selected:actual.selected};pending.set(q.id,desired);edited.set(q.id,desired);localState(q,desired);
        }
        const latest=pending.get(q.id);
        if(latest&&same(latest,actual)){pending.delete(q.id);localState(q,actual)}
        else if(!latest)localState(q,actual);
    }
    persist();
}
async function pump(){
    if(stopped||tabBlocked||inFlight)return;
    if(!online()){
        if(finishing){finishing=false;error='Belum dapat mengakhiri ujian karena koneksi offline. Coba lagi setelah online.';render()}
        else refreshStatus();
        return;
    }
    if(blocked){if(finishing){finishing=false;render()}return}
    if(!finishing&&Date.now()<nextTry)return;
    const doFinish=finishing;
    // Bound autosave payloads; finish reasserts the latest locally edited states
    // (including acknowledged ones) atomically, guarding against delayed retries.
    const sent=doFinish?[...edited.values()]:[...pending.values()].slice(0,50);
    if(!doFinish&&!sent.length&&Date.now()-lastStatus<15000&&!expiredLocally())return;
    inFlight=true;refreshStatus();
    try{
        let s;
        if(doFinish){
            s=await request(finishUrl,{answers:sent},30000);
            if(!s.finished)throw failure('Server belum mengonfirmasi ujian selesai.');
        }else if(sent.length){
            const answers=sent.map(p=>{const base=confirmed.get(p.question_id);return {...p,expected_selected:base.selected,expected_doubtful:base.doubtful}});
            s=await request(answerUrl,{answers});
        }else s=await request(statusUrl);
        if(typeof s.finished!=='boolean')throw failure('Respons server tidak valid.');
        if(s.finished){complete(s);return}
        syncClock(s);lastStatus=Date.now();retry=0;error='';nextTry=0;
        if(sent.length)reconcile(s,sent);
        if(pending.size)nextTry=Date.now()+200;
    }catch(e){
        retry++;nextTry=Date.now()+Math.min(15000,1000*2**Math.min(retry,4));
        blocked=[401,403,404,419,422].includes(e.code);
        error=(doFinish?'Belum terkonfirmasi selesai. ':'')+describe(e);
        if(doFinish)finishing=false;
    }finally{
        inFlight=false;
        if(!stopped){
            render();
            if(finishing)schedule();
            else if(pending.size&&!blocked)schedule(Math.max(200,nextTry-Date.now()));
        }
    }
}
get('prev').onclick=()=>navigate(index-1);get('next').onclick=()=>navigate(index+1);
get('doubt').onclick=()=>{const q=questions[index];save(q,q.selected,!q.doubtful)};
get('clear-answer').onclick=()=>save(questions[index],null,false);
get('favorite').onclick=async()=>{
    if(tabBlocked||stopped||finishing)return;
    try{await request(data.dataset.favoriteBase+'/'+questions[index].id,{});get('save-status').textContent='Ditambahkan ke favorit.'}
    catch(e){get('save-status').textContent='Favorit gagal disimpan. '+describe(e)}
};
get('sync-now').onclick=()=>{
    if(tabBlocked){location.reload();return}
    if(blocked){
        // Local pending data is retained across reload/login on this origin.
        if(pending.size&&!storageOK){get('save-status').textContent='Jawaban masih di memori. Pulihkan koneksi tanpa menutup halaman.';return}
        location.reload();return;
    }
    nextTry=0;lastStatus=0;pump();
};
get('finish-form').addEventListener('submit',e=>{
    e.preventDefault();
    if(tabBlocked||stopped||finishing)return;
    if(!online()){error='Belum dapat mengakhiri ujian karena koneksi offline. Coba lagi setelah online.';refreshStatus();return}
    if(blocked){refreshStatus();return}
    if(!confirm('Selesaikan ujian? Seluruh perubahan yang belum tersimpan akan dikirim terlebih dahulu. Jawaban tidak dapat diubah setelah ujian berakhir.'))return;
    finishing=true;nextTry=0;render();pump();
});
let wasExpired=false;
function tick(){
    if(deadline===null||stopped)return;
    const remaining=Math.max(0,Math.ceil((deadline-Date.now())/1000));
    get('timer').textContent=[Math.floor(remaining/3600),Math.floor(remaining/60)%60,remaining%60].map(x=>String(x).padStart(2,'0')).join(':');
    get('timer').classList.toggle('urgent',remaining<=300);
    const warning=get('time-warning');warning.hidden=remaining>300;
    warning.textContent=remaining===0?'Waktu habis, menunggu konfirmasi server':'Waktu tersisa 5 menit atau kurang';
    if(remaining===0&&!wasExpired){wasExpired=true;lastStatus=0;render();pump()}
    else if(remaining>0&&wasExpired){wasExpired=false;render()}
}
window.addEventListener('beforeunload',e=>{if(pending.size&&!stopped){e.preventDefault();e.returnValue=''}});
window.addEventListener('online',()=>{if(!blocked){nextTry=0;lastStatus=0;error='';pump()}refreshStatus()});
window.addEventListener('offline',refreshStatus);
function initialize(){
    setInterval(()=>{if(!stopped&&(finishing||pending.size||Date.now()-lastStatus>=15000))pump()},1000);
    setInterval(tick,500);
    restore();render();tick();schedule();
}
// Prevent two tabs in the same supported browser from overwriting one local
// queue. Web Locks is available on HTTPS/localhost; legacy browsers fall back.
if(navigator.locks?.request){
    tabBlocked=true;render();
    navigator.locks.request(key,{ifAvailable:true},lock=>{
        if(!lock){render();return}
        tabBlocked=false;initialize();
        return new Promise(()=>{}); // automatically released when the page closes
    }).catch(()=>{tabBlocked=false;initialize()});
}else initialize();
})();
