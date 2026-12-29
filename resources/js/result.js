(()=>{
    const grid=document.getElementById('review-grid');
    if(!grid)return;
    const nav=document.getElementById('review-numbers');
    const numbers=Array.from(nav.querySelectorAll('[data-review-position]'));
    const panels=new Map(Array.from(grid.querySelectorAll('[data-review-question]'),panel=>[panel.dataset.reviewQuestion,panel]));
    const counter=document.getElementById('review-counter');
    const revealNumber=link=>{
        const outer=nav.getBoundingClientRect(), inner=link.getBoundingClientRect();
        if(inner.top<outer.top+2)nav.scrollTop+=inner.top-outer.top-4;
        else if(inner.bottom>outer.bottom-2)nav.scrollTop+=inner.bottom-outer.bottom+4;
    };
    function select(position,{url=null,focus=false,scroll=false}={}){
        const panel=panels.get(position),current=numbers.find(link=>link.dataset.reviewPosition===position);
        if(!panel||!current)return false;
        for(const [n,article] of panels)article.hidden=n!==position;
        for(const link of numbers){
            const active=link===current;
            link.classList.toggle('current',active);
            if(active)link.setAttribute('aria-current','true');else link.removeAttribute('aria-current');
        }
        grid.dataset.current=position;
        counter.textContent='Soal '+position+' / '+numbers.length;
        revealNumber(current);
        if(url){try{history.replaceState(history.state,'',url)}catch{}}
        if(focus)panel.querySelector('.question-body')?.focus({preventScroll:true});
        if(scroll)panel.scrollIntoView({block:'start',behavior:'instant'});
        return true;
    }
    grid.addEventListener('click',event=>{
        const link=event.target.closest('a[data-review-position]');
        if(!link||!grid.contains(link)||event.button!==0||event.metaKey||event.ctrlKey||event.shiftKey||event.altKey)return;
        const panel=panels.get(link.dataset.reviewPosition);
        if(!panel)return;
        event.preventDefault();
        const fromNav=nav.contains(link), mobile=window.matchMedia('(max-width: 760px)').matches;
        const old=panels.get(grid.dataset.current), rect=old?.getBoundingClientRect();
        const scroll=!fromNav||mobile||!rect||rect.top<-12||rect.top>innerHeight*.5;
        select(link.dataset.reviewPosition,{url:link.href,focus:!fromNav||mobile,scroll});
    });
    window.addEventListener('popstate',()=>{
        const position=new URL(location.href).searchParams.get('soal')||numbers[0]?.dataset.reviewPosition;
        if(position)select(position);
    });
    select(grid.dataset.current);
})();

// Reconcile a pending local queue even when a disconnected user reopened the
// result directly after the server closed the attempt. Never resend after expiry.
(()=>{
    const warning=document.getElementById('result-sync-warning');
    if(!warning)return;
    const key='awane-v9-pending-'+warning.dataset.user+'-'+warning.dataset.attempt;
    const actual=new Map(JSON.parse(document.getElementById('result-saved-answers').textContent).map(x=>[x.question_id,x]));
    const stores=[];
    for(const name of ['localStorage','sessionStorage'])try{stores.push(window[name])}catch{}
    let rows=null;
    for(const store of stores)try{const raw=store.getItem(key);if(raw!==null){rows=JSON.parse(raw);break}}catch{}
    if(!Array.isArray(rows))return;
    const unmatched=rows.filter(x=>x&&actual.has(x.question_id)&&(actual.get(x.question_id).selected!==x.selected||actual.get(x.question_id).doubtful!==x.doubtful));
    if(unmatched.length){
        warning.hidden=false;
        warning.textContent=unmatched.length+' perubahan jawaban/tanda ragu belum diterima server saat ujian ditutup. Hasil menggunakan jawaban terakhir yang tercatat di server.';
        // Preserve this local warning for later access to this result.
        return;
    }
    for(const store of stores)try{store.removeItem(key)}catch{}
})();
