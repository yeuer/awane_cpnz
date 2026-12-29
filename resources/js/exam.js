(()=>{const data=document.getElementById('exam-data');if(!data)return;
const questions=JSON.parse(document.getElementById('question-json').textContent), get=id=>document.getElementById(id);
const csrf=document.querySelector('meta[name=csrf-token]').content, mode=data.dataset.mode;
let index=0,remaining=data.dataset.remaining===''?null:Number(data.dataset.remaining),deadline=remaining===null?null:Date.now()+remaining*1000,stopped=false,busy=false,unsaved=false,auto=false,failures=new Map();
const stateKey='awane-position-'+data.dataset.answer,pendingKey='awane-pending-'+data.dataset.answer;
function persistPending(){try{sessionStorage.setItem(pendingKey,JSON.stringify([...failures.values()]))}catch{}}
try{for(const p of JSON.parse(sessionStorage.getItem(pendingKey)||'[]'))if(questions.some(q=>q.id===p.question_id))failures.set(p.question_id,p);unsaved=failures.size>0}catch{}
try{index=Math.max(0,Math.min(questions.length-1,Number(sessionStorage.getItem(stateKey))||0))}catch{}
const post=async(url,body)=>{const res=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,Accept:'application/json'},body:JSON.stringify(body),credentials:'same-origin'});if(!res.ok)throw Error('HTTP '+res.status);return res.json()};
const status=s=>get('save-status').textContent=s;
const redirect=()=>{stopped=true;try{sessionStorage.removeItem(pendingKey)}catch{}location.assign(data.dataset.result)};
function render(){
 const q=questions[index];get('category').textContent=q.category;get('position').textContent='Soal '+q.position+' dari '+questions.length;get('question-body').textContent=q.body;
 const img=get('question-image');img.hidden=!q.image;if(q.image)img.src=q.image;else img.removeAttribute('src');
 get('options').replaceChildren();for(const o of q.options){const b=document.createElement('button');b.type='button';b.className='option-btn'+(q.selected===o.label?' selected':'');b.disabled=busy||stopped||(mode==='learn'&&!!q.feedback);const label=document.createElement('b'),txt=document.createElement('span');label.textContent=o.label;txt.textContent=o.body;b.append(label,txt);b.addEventListener('click',()=>save(q,o.label,q.doubtful));get('options').append(b)}
 const f=get('feedback');f.hidden=!q.feedback;f.replaceChildren();if(q.feedback){const title=document.createElement('b'),p=document.createElement('p');title.textContent=(q.feedback.correct?'Benar / pilihan terbaik':'Kurang optimal')+' · Kunci '+q.feedback.key+' · '+q.feedback.score+'/'+q.feedback.max+' poin';p.textContent=q.feedback.explanation;f.append(title,p)}
 get('doubt').textContent=q.doubtful?'Hapus tanda ragu-ragu':'Tandai ragu-ragu';get('doubt').disabled=busy||stopped;get('clear-answer').disabled=busy||stopped||(mode==='learn'&&!!q.feedback);get('favorite').hidden=!(mode==='learn'&&q.feedback);
 get('prev').disabled=index===0||busy;get('next').disabled=index===questions.length-1||busy;
 get('numbers').replaceChildren();questions.forEach((x,i)=>{const b=document.createElement('button');b.type='button';b.className='nav-num'+(x.doubtful?' doubtful':x.selected?' answered':'')+(index===i?' current':'');b.textContent=x.position;b.disabled=busy;b.onclick=()=>navigate(i);get('numbers').append(b)});
 get('summary').textContent=questions.filter(x=>x.selected).length+'/'+questions.length+' dijawab · '+questions.filter(x=>x.doubtful).length+' ragu-ragu'+(failures.size?' · '+failures.size+' belum tersimpan':'');
}
function navigate(i){if(busy)return;index=Math.max(0,Math.min(questions.length-1,i));try{sessionStorage.setItem(stateKey,index)}catch{}render()}
async function save(q,selected,doubtful){if(busy||stopped)return;busy=true;unsaved=true;status('Menyimpan…');render();
 const payload={question_id:q.id,selected,doubtful};failures.set(q.id,payload);persistPending();
 try{const response=await post(data.dataset.answer,payload);if(response.finished){redirect();return}q.selected=response.selected;q.doubtful=response.doubtful;if(response.feedback)q.feedback=response.feedback;failures.delete(q.id);status(failures.size?'Ada jawaban belum tersimpan':'Tersimpan')}
 catch{failures.set(q.id,payload);status('Gagal menyimpan. Coba lagi / cek koneksi.');}
 finally{persistPending();busy=false;unsaved=failures.size>0;render()}
}
get('prev').onclick=()=>navigate(index-1);get('next').onclick=()=>navigate(index+1);get('doubt').onclick=()=>{let q=questions[index];save(q,q.selected,!q.doubtful)};get('clear-answer').onclick=()=>save(questions[index],null,false);
get('favorite').onclick=async()=>{try{await post(data.dataset.favoriteBase+'/'+questions[index].id,{});status('Ditambahkan ke favorit')}catch{status('Favorit gagal disimpan')}};
async function sync(){if(stopped)return;try{const res=await fetch(data.dataset.status,{headers:{Accept:'application/json'},cache:'no-store'});if(!res.ok)throw Error();const s=await res.json();if(s.finished){redirect();return}if(s.remaining!==null)deadline=Date.now()+s.remaining*1000;
 if(failures.size&&!busy){const p=failures.values().next().value;let q=questions.find(x=>x.id===p.question_id);await save(q,p.selected,p.doubtful)}
 }catch{if(!busy)status('Koneksi terputus. Jawaban terakhir yang tersimpan tetap aman.');}}
function tick(){if(deadline===null)return;remaining=Math.max(0,Math.ceil((deadline-Date.now())/1000));const h=Math.floor(remaining/3600),m=Math.floor(remaining/60)%60,s=remaining%60;get('timer').textContent=[h,m,s].map(x=>String(x).padStart(2,'0')).join(':');get('timer').classList.toggle('urgent',remaining<=300);const warning=get('time-warning');warning.hidden=remaining>300;const message=remaining===0?'Waktu habis':'Waktu tersisa 5 menit atau kurang';if(warning.textContent!==message)warning.textContent=message;if(remaining===0&&!auto){auto=true;status('Waktu habis, memeriksa server…');sync()}}
get('finish-form').addEventListener('submit',e=>{if(busy||failures.size){e.preventDefault();alert('Masih ada jawaban belum tersimpan. Tunggu sinkronisasi.');return}if(!confirm('Selesaikan ujian? Jawaban tidak dapat diubah lagi.'))e.preventDefault();else{stopped=true;unsaved=false}});
window.addEventListener('beforeunload',e=>{if(unsaved&&!stopped){e.preventDefault();e.returnValue=''}});
window.addEventListener('online',sync);setInterval(sync,15000);setInterval(()=>{if(failures.size&&!busy)sync()},5000);setInterval(tick,500);render();tick();if(failures.size){status('Memulihkan jawaban belum tersimpan…');sync()}
})();
