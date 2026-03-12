document.addEventListener('DOMContentLoaded',()=>{
  const toggles=document.querySelectorAll('[data-action]');
  toggles.forEach(el=>el.addEventListener('click',()=>{
    const a=el.dataset.action;
    if(a==='play-timer'||a==='pause-timer'){handleTimer(el)}
  }));
  const pToggle=document.getElementById('profileToggle');
  const pMenu=document.getElementById('profileMenu');
  function closeProfile(){ if(pMenu) pMenu.hidden=true; }
  function openProfile(){ if(pMenu) pMenu.hidden=false; }
  if(pToggle&&pMenu){
    pToggle.addEventListener('click',(e)=>{
      e.stopPropagation();
      if(pMenu.hidden) openProfile(); else closeProfile();
    });
    document.addEventListener('click',(e)=>{
      if(!pMenu.hidden && !pMenu.contains(e.target) && e.target!==pToggle) closeProfile();
    });
    document.addEventListener('keydown',(e)=>{ if(e.key==='Escape') closeProfile(); });
  }
  const email=document.getElementById('reg-email');
  const domainStatus=document.getElementById('domainStatus');
  const addEmail=document.querySelector('input[name="email"]');
  const emailStatus=document.getElementById('emailStatus');
  const globalError=document.getElementById('globalError');
  const pass=document.getElementById('reg-pass');
  const pass2=document.getElementById('reg-pass2');
  const passMeter=document.getElementById('passMeter');
  const btnSubmit=document.getElementById('btnSubmit');
  function updateDomain(){
    if(!email||!domainStatus)return;
    const v=(email.value||'').toLowerCase();
    const ok=v.includes('@injetron')||v.includes('@chiptronic');
    domainStatus.textContent=ok?'Domínio válido':'Domínio inválido';
    domainStatus.className='pill '+(ok?'ok':'err');
  }
  function updatePass(){
    if(!pass||!passMeter)return;
    const v=pass.value||'';
    let score=0;
    if(v.length>=8)score+=30;
    if(/[A-Z]/.test(v))score+=20;
    if(/[a-z]/.test(v))score+=20;
    if(/[0-9]/.test(v))score+=20;
    if(/[^A-Za-z0-9]/.test(v))score+=10;
    passMeter.style.width=Math.min(100,score)+'%';
  }
  function updateMatch(){
    if(!pass||!pass2)return;
    const ok=(pass.value||'')===(pass2.value||'');
    const el=document.getElementById('matchStatus');
    if(el){
      el.textContent=ok?'Senhas iguais':'Senhas diferentes';
      el.className='pill '+(ok?'ok':'err');
    }
    if(btnSubmit)btnSubmit.disabled=!ok;
  }
  if(email){email.addEventListener('input',updateDomain);updateDomain();}
  if(pass){pass.addEventListener('input',()=>{updatePass();updateMatch();});updatePass();}
  if(pass2){pass2.addEventListener('input',updateMatch);updateMatch();}
  function updateCustomerEmail(){
    if(!addEmail||!emailStatus)return;
    const v=(addEmail.value||'').trim();
    const ok=addEmail.checkValidity();
    if(v && !ok){
      emailStatus.hidden=false;
      emailStatus.style.display='inline-block';
    }else{
      emailStatus.hidden=true;
      emailStatus.style.display='none';
    }
    if(globalError){
      const t=globalError.querySelector('.title');
      const isEmailErr=t && /e-?mail inválido/i.test(t.textContent||'');
      const show=isEmailErr && v && !ok;
      globalError.style.display=show?'block':'none';
    }
  }
  function ensureEmailValid(){
    if(!addEmail||!emailStatus)return true;
    const v=(addEmail.value||'').trim();
    const ok=addEmail.checkValidity();
    if(v && !ok){
      emailStatus.hidden=false;
      emailStatus.style.display='inline-block';
      addEmail.setCustomValidity('E-mail inválido');
      addEmail.title='E-mail inválido';
      if(globalError){
        const t=globalError.querySelector('.title');
        if(t) t.textContent='E-mail inválido';
        globalError.style.display='block';
      }
      return false;
    }else{
      emailStatus.hidden=true;
      emailStatus.style.display='none';
      addEmail.setCustomValidity('');
      addEmail.title='';
      return true;
    }
  }
  if(addEmail){ addEmail.addEventListener('input',updateCustomerEmail); updateCustomerEmail(); }
  if(addEmail){ addEmail.addEventListener('invalid',()=>{ ensureEmailValid(); }); addEmail.addEventListener('blur',()=>{ ensureEmailValid(); }); }
  const seg=document.querySelector('select[name="segmento"]');
  const placa=document.querySelector('input[name="placa"]');
  const placaStatus=document.getElementById('placaStatus');
  const placaFormatStatus=document.getElementById('placaFormatStatus');
  const addForm=document.getElementById('formAddOS');
  const addPhone=document.querySelector('input[name="telefone"]');
  const phoneStatus=document.getElementById('phoneStatus');
  function formatPhone(v){
    const d=(v||'').replace(/\D+/g,'').slice(0,11);
    if(d.length===0) return '';
    if(d.length<=2) return '('+d;
    const dd=d.length>10;
    const before=d.slice(2, dd?7:6);
    const after=d.slice(dd?7:6);
    return '('+d.slice(0,2)+') '+before+(after?('-'+after):'');
  }
  function checkPhone(){
    if(!addPhone||!phoneStatus) return true;
    const digits=(addPhone.value||'').replace(/\D+/g,'');
    const hasVal=digits.length>0;
    const ok=(digits.length>=8 && digits.length<=15);
    if(hasVal && !ok){
      phoneStatus.hidden=false; phoneStatus.style.display='inline-block';
      addPhone.setCustomValidity('Telefone inválido');
      addPhone.title='Telefone inválido';
    }else{
      phoneStatus.hidden=true; phoneStatus.style.display='none';
      addPhone.setCustomValidity(''); addPhone.title='';
    }
    if(globalError){
      const t=globalError.querySelector('.title');
      const isPhoneErr=t && /telefone inválido/i.test(t.textContent||'');
      const show=isPhoneErr && hasVal && !ok;
      globalError.style.display=show?'block':'none';
    }
    return ok;
  }
  function normalizePlaca(){
    if(!placa)return;
    let v=(placa.value||'').toUpperCase().replace(/[^A-Z0-9-]/g,'');
    v=v.replace(/-+/g,'-');
    placa.value=v;
  }
  function updatePlacaFormat(){
    if(!placa||!placaFormatStatus)return;
    const raw=(placa.value||'').toUpperCase();
    const old=/^[A-Z]{3}-\d{4}$/;
    const novo=/^[A-Z]{3}\d[A-Z]\d{2}$/;
    const ok=(old.test(raw)||novo.test(raw));
    if(raw && !ok){
      placaFormatStatus.hidden=false;
      placaFormatStatus.style.display='inline-block';
    }else{
      placaFormatStatus.hidden=true;
      placaFormatStatus.style.display='none';
    }
  }
  function updatePlacaState(){
    if(!seg||!placa)return;
    
    const v=(seg.value||'').trim().toLowerCase();
    const block=(v==='agricola'||v==='florestal'||v==='construção'||v==='construcao');
    if(block){
      placa.disabled=true;
      placa.required=false;
      placa.setCustomValidity('Placa inválida para este segmento');
      placa.title='Placa inválida para este segmento';
      if(placaStatus){
        placaStatus.textContent='Placa inválida para este segmento';
        placaStatus.className='pill err';
        placaStatus.hidden=false;
        placaStatus.style.display='inline-block';
      }
      if(placaFormatStatus){ placaFormatStatus.hidden=true; placaFormatStatus.style.display='none'; }
    }else{
      placa.disabled=false;
      placa.required=true;
      placa.setCustomValidity('');
      placa.title='';
      if(placaStatus){
        placaStatus.hidden=true;
        placaStatus.style.display='none';
      }
      normalizePlaca();
      updatePlacaFormat();
    }
  }
  if(seg){ seg.addEventListener('change',updatePlacaState); updatePlacaState(); }
  if(placa){ placa.addEventListener('input',()=>{ normalizePlaca(); updatePlacaFormat(); }); }
  if(addForm){ 
    const addSubmit=addForm.querySelector('button[type="submit"]');
    if(addSubmit){ addSubmit.addEventListener('click',()=>{ ensureEmailValid(); checkPhone(); }); }
    addForm.addEventListener('submit',(e)=>{ 
      const emailOk=ensureEmailValid();
      const phoneOk=checkPhone();
      if(!emailOk || !phoneOk){ 
        e.preventDefault(); 
        addForm.reportValidity && addForm.reportValidity();
        if(!emailOk && addEmail) { addEmail.focus(); return; }
        if(!phoneOk && addPhone) { addPhone.focus(); return; }
      }
    }); 
  }
  if(addPhone){ addPhone.addEventListener('input',()=>{ addPhone.value=formatPhone(addPhone.value); checkPhone(); }); checkPhone(); }
});
function handleTimer(btn){
  const id=btn.dataset.osId;
  const key='timer_os_'+id;
  const startKey=key+'_start';
  const display=document.querySelector('[data-timer-display="'+id+'"]');
  const now=Date.now();
  if(btn.dataset.action==='play-timer'){
    if(!localStorage.getItem(startKey))localStorage.setItem(startKey,now);
    btn.closest('.timer').querySelector('[data-action="pause-timer"][data-os-id="'+id+'"]').disabled=false;
    btn.disabled=true;
    try{
      fetch('/dashboard barracão/api/os.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({action:'start',os_id:id}).toString()})
        .then(r=>r.ok?r.json():null)
        .then(j=>{
          if(j&&j.ok&&j.statusChanged){
            const statusEl=document.getElementById('statusValue');
            if(statusEl){ statusEl.textContent=j.newStatus||'Em Execução'; }
          }
        })
        .catch(()=>{});
    }catch(e){}
  }else{
    const started=parseInt(localStorage.getItem(startKey)||now,10);
    const prev=parseInt(localStorage.getItem(key)||0,10);
    const total=prev+(now-started);
    localStorage.removeItem(startKey);
    localStorage.setItem(key,total);
    btn.closest('.timer').querySelector('[data-action="play-timer"][data-os-id="'+id+'"]').disabled=false;
    btn.disabled=true;
    try{
      fetch('/dashboard barracão/api/os.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({action:'stop',os_id:id}).toString()})
        .catch(()=>{});
    }catch(e){}
  }
  updateTimerDisplay(id,display);
}
function updateTimerDisplay(id,el){
  const key='timer_os_'+id;
  const startKey=key+'_start';
  const base=parseInt(localStorage.getItem(key)||0,10);
  const started=parseInt(localStorage.getItem(startKey)||0,10);
  const now=Date.now();
  const total=base+(started?now-started:0);
  const hrs=Math.floor(total/3600000);
  const mins=Math.floor((total%3600000)/60000);
  const secs=Math.floor((total%60000)/1000);
  el.textContent=String(hrs).padStart(2,'0')+':'+String(mins).padStart(2,'0')+':'+String(secs).padStart(2,'0');
}
setInterval(()=>{
  document.querySelectorAll('[data-timer-display]').forEach(d=>{
    updateTimerDisplay(d.dataset.timerDisplay,d);
  })
},1000);
