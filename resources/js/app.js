document.getElementById('menu-toggle')?.addEventListener('click',()=>document.getElementById('sidebar')?.classList.toggle('open'));
document.addEventListener('click',e=>{const s=document.getElementById('sidebar');if(s?.classList.contains('open')&&!s.contains(e.target)&&!e.target.closest('#menu-toggle'))s.classList.remove('open')});
document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',e=>{if(!confirm(form.dataset.confirm))e.preventDefault()}));
