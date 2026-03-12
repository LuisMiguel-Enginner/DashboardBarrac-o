// Dashboard charts initialization with robust fallbacks
(function(){
  function sizeCanvas(c, heightOverride){
    if(!c) return;
    try{
      var w=c.clientWidth||c.offsetWidth||760;
      var h=(typeof heightOverride==='number' && heightOverride>0) ? heightOverride : (c.clientHeight||c.offsetHeight||240);
      if(typeof heightOverride==='number' && heightOverride>0){
        try{ c.style.height=heightOverride+'px'; }catch(_e){}
      }
      c.width=w; c.height=h;
    }catch(e){}
  }
  function ensureSizedOnce(c, h){
    if(!c) return;
    if(c.dataset && c.dataset.sized==='1') return;
    sizeCanvas(c, h);
    try{ c.dataset.sized='1'; }catch(_e){}
  }
  function adaptCanvasHeight(c, baseHeight, maxValue){
    if(!c) return;
    var m=parseInt(maxValue||0,10);
    if(isNaN(m)) m=0;
    var extra=m>10 ? (m-10)*18 : 0;
    var h=baseHeight+extra;
    if(h>560) h=560;
    try{ c.style.height=h+'px'; }catch(_e){}
    try{
      var w=c.clientWidth||c.offsetWidth||760;
      c.width=w; c.height=h;
    }catch(_e){}
  }
  function drawDoughnutFallback(c,labels,data,colors){
    if(!c) return;
    const ctx=c.getContext('2d');
    const w=c.width,h=c.height,cx=w/2,cy=h/2;
    const radius=Math.min(w,h)/2-20;
    const innerR=radius*0.55;
    const total=(data||[]).reduce((a,b)=>a+(b||0),0)||1;
    let start=-Math.PI/2;
    for(let i=0;i<data.length;i++){
      const val=data[i]||0;
      const angle=(val/total)*Math.PI*2;
      ctx.beginPath();
      ctx.moveTo(cx,cy);
      ctx.arc(cx,cy,radius,start,start+angle);
      ctx.closePath();
      ctx.fillStyle=(colors&&colors[i%colors.length])||'#60a5fa';
      ctx.fill();
      start+=angle;
    }
    ctx.globalCompositeOperation='destination-out';
    ctx.beginPath();
    ctx.arc(cx,cy,innerR,0,Math.PI*2);
    ctx.fill();
    ctx.globalCompositeOperation='source-over';
  }
  function drawBarFallback(c,labels,data,colors){
    if(!c) return;
    const ctx=c.getContext('2d');
    const w=c.width,h=c.height;
    const pad={left:40,right:20,top:20,bottom:40};
    ctx.strokeStyle='#2a313d';
    ctx.lineWidth=1;
    ctx.beginPath();
    ctx.moveTo(pad.left,h-pad.bottom);
    ctx.lineTo(w-pad.right,h-pad.bottom);
    ctx.stroke();
    ctx.beginPath();
    ctx.moveTo(pad.left,h-pad.bottom);
    ctx.lineTo(pad.left,pad.top);
    ctx.stroke();
    const innerW=w-pad.left-pad.right;
    const innerH=h-pad.top-pad.bottom;
    const n=Math.max(1,(data||[]).length);
    const gap=12;
    const barW=Math.max(8,Math.floor((innerW-(n-1)*gap)/n));
    let max;
    try{
      const mStr=(c.dataset||{}).max;
      const m=parseInt(mStr,10);
      max=(isNaN(m)||m<1)?Math.max.apply(null,(data||[]).concat([1])):m;
    }catch(_e){
      max=Math.max.apply(null,(data||[]).concat([1]));
    }
    // Y ticks 0..max step 1
    ctx.fillStyle='#cfd3da';
    ctx.font='12px Inter, system-ui, Segoe UI, Arial';
    ctx.textAlign='right';
    ctx.textBaseline='middle';
    for(let t=0;t<=max;t++){
      const y=pad.top + innerH * (1 - (max? t/max : 0));
      // grid line
      ctx.strokeStyle='rgba(42,49,61,0.65)';
      ctx.beginPath();
      ctx.moveTo(pad.left, y);
      ctx.lineTo(w-pad.right, y);
      ctx.stroke();
      // label
      ctx.fillStyle='#cfd3da';
      ctx.fillText(String(t), pad.left-6, y);
    }
    let x=pad.left;
    for(let i=0;i<n;i++){
      const val=data[i]||0;
      const ratio=max?val/max:0;
      const rectH=Math.floor(innerH*ratio);
      const top=(h-pad.bottom)-rectH;
      ctx.fillStyle=(colors&&colors[i%colors.length])||'#60a5fa';
      ctx.fillRect(x,top,barW,rectH);
      x+=barW+gap;
    }
  }
  function updateFromData(j){
    const t=j.today||{};
    const g=j.totals||{};
    const a=document.getElementById('valHojeA');
    const b=document.getElementById('valHojeE');
    const c=document.getElementById('valHojeT');
    const d=document.getElementById('valHojeF');
    if(a)a.textContent=String(t.aguardando||0);
    if(b)b.textContent=String(t.execucao||0);
    if(c)c.textContent=String(t.teste_rua||0);
    if(d)d.textContent=String(t.finalizado||0);
    const va=document.getElementById('valAbertas');
    const vp=document.getElementById('valPatio');
    if(va)va.textContent=String(g.abertas||0);
    if(vp)vp.textContent=String(g.patio||0);
    const cStatus=document.getElementById('chartStatus');
    if(cStatus){
      sizeCanvas(cStatus);
      try{
        if(!window.chartStatusRef){
          window.chartStatusRef=new Chart(cStatus,{
            type:'bar',
            data:{labels:['Em Execução','Teste de Rua','Aguardando','Finalizado'],datasets:[{label:'Veículos por status',data:[g.execucao||0,g.teste||0,g.aguardando||0,g.finalizado||0],backgroundColor:['#06b6d4','#a78bfa','#f59e0b','#34d399']}]},
            options:{plugins:{legend:{labels:{color:'#cfd3da'}}},scales:{x:{ticks:{color:'#cfd3da'}},y:{beginAtZero:true,ticks:{color:'#cfd3da',stepSize:1}}}}
          });
        }else{
          window.chartStatusRef.data.datasets[0].data=[g.execucao||0,g.teste||0,g.aguardando||0,g.finalizado||0];
          window.chartStatusRef.update();
        }
      }catch(e){
        drawBarFallback(cStatus,['Em Execução','Teste de Rua','Aguardando','Finalizado'],[g.execucao||0,g.teste||0,g.aguardando||0,g.finalizado||0],['#06b6d4','#a78bfa','#f59e0b','#34d399']);
      }
    }
    const cGeral=document.getElementById('chartGeral');
    if(cGeral){
      sizeCanvas(cGeral);
      const labels=['Em Execução','Teste de Rua','Aguardando','Concluídos'];
      const data=[g.execucao||0,g.teste||0,g.aguardando||0,g.finalizado||0];
      const colors=['#06b6d4','#a78bfa','#f59e0b','#34d399'];
      try{
        if(!window.chartGeralRef){
          window.chartGeralRef=new Chart(cGeral,{
            type:'bar',
            data:{labels:labels,datasets:[{label:'Veículos por status',data:data,backgroundColor:colors}]},
            options:{plugins:{legend:{labels:{color:'#cfd3da'}}},scales:{x:{ticks:{color:'#cfd3da'}},y:{beginAtZero:true,ticks:{color:'#cfd3da',stepSize:1}}}}
          });
          const sf=document.getElementById('statusFilter');
          if(sf){
            sf.addEventListener('change',(e)=>{
              const v=e.target.value;
              const baseLabels=['Em Execução','Teste de Rua','Aguardando','Concluídos'];
              const baseData=[g.execucao||0,g.teste||0,g.aguardando||0,g.finalizado||0];
              const baseColors=['#06b6d4','#a78bfa','#f59e0b','#34d399'];
              if(v==='all'){
                chartGeralRef.data.labels=baseLabels;
                chartGeralRef.data.datasets[0].data=baseData;
                chartGeralRef.data.datasets[0].backgroundColor=baseColors;
              }else{
                let idx=v==='execucao'?0:(v==='teste'?1:(v==='aguardando'?2:3));
                chartGeralRef.data.labels=[baseLabels[idx]];
                chartGeralRef.data.datasets[0].data=[baseData[idx]];
                chartGeralRef.data.datasets[0].backgroundColor=[baseColors[idx]];
              }
              chartGeralRef.update();
            });
          }
        }else{
          window.chartGeralRef.data.labels=labels;
          window.chartGeralRef.data.datasets[0].data=data;
          window.chartGeralRef.update();
        }
      }catch(e){
        drawBarFallback(cGeral,labels,data,colors);
      }
    }
    const cTodas=document.getElementById('chartTodas');
    if(cTodas){
      ensureSizedOnce(cTodas,280);
      try{
        if(!window.chartTodasRef){
          const labelsT=['Em Execução','Teste de Rua','Aguardando','Finalizado'];
          const dataT=[g.execucao||0,g.teste||0,g.aguardando||0,g.finalizado||0];
          const colorsT=['#06b6d4','#a78bfa','#f59e0b','#34d399'];
          const maxT=Math.max.apply(null, dataT.concat([10]));
          adaptCanvasHeight(cTodas,280,maxT);
          window.chartTodasRef=new Chart(cTodas,{
            type:'bar',
            data:{labels:labelsT,datasets:[{label:'Veículos por status',data:dataT,backgroundColor:colorsT}]},
            options:{animation:{duration:0},plugins:{legend:{labels:{color:'#cfd3da'}}},scales:{x:{ticks:{color:'#cfd3da'}},y:{beginAtZero:true,min:0,max:maxT,grid:{color:'#2a313d'},ticks:{color:'#cfd3da',stepSize:1,autoSkip:false}}}}
          });
        }else{
          window.chartTodasRef.data.datasets[0].data=[g.execucao||0,g.teste||0,g.aguardando||0,g.finalizado||0];
          var maxUpdate=Math.max.apply(null, window.chartTodasRef.data.datasets[0].data.concat([10]));
          adaptCanvasHeight(cTodas,280,maxUpdate);
          if(window.chartTodasRef.options && window.chartTodasRef.options.scales && window.chartTodasRef.options.scales.y){ window.chartTodasRef.options.scales.y.min=0; window.chartTodasRef.options.scales.y.max=maxUpdate; window.chartTodasRef.options.scales.y.ticks.stepSize=1; window.chartTodasRef.options.scales.y.ticks.autoSkip=false; window.chartTodasRef.options.scales.y.beginAtZero=true; }
          try{ window.chartTodasRef.update('none'); }catch(_e){ window.chartTodasRef.update(); }
        }
      }catch(e){
        var dF=[g.execucao||0,g.teste||0,g.aguardando||0,g.finalizado||0];
        var mF=Math.max.apply(null, dF.concat([10]));
        adaptCanvasHeight(cTodas,280,mF);
        drawBarFallback(cTodas,['Em Execução','Teste de Rua','Aguardando','Finalizado'],dF,['#06b6d4','#a78bfa','#f59e0b','#34d399']);
      }
    }
    const cPr=document.getElementById('chartTodasPrioridade');
    const p=j.priorities||{};
    if(cPr){
      ensureSizedOnce(cPr,220);
      const labelsP=['Baixa','Média','Alta'];
      const dataP=[p.baixa||0,p.media||0,p.alta||0];
      const colorsP=['#9ca3af','#f59e0b','#ef4444'];
      const maxP=Math.max.apply(null, dataP.concat([10]));
      try{
        if(!window.chartTodasPrioridadeRef){
          adaptCanvasHeight(cPr,220,maxP);
          window.chartTodasPrioridadeRef=new Chart(cPr,{type:'bar',data:{labels:labelsP,datasets:[{label:'O.S. por prioridade',data:dataP,backgroundColor:colorsP}]},options:{plugins:{legend:{labels:{color:'#cfd3da'}}},scales:{x:{ticks:{color:'#cfd3da'}},y:{beginAtZero:true,min:0,max:maxP,grid:{color:'#2a313d'},ticks:{color:'#cfd3da',stepSize:1,autoSkip:false}}}}});
        }else{
          window.chartTodasPrioridadeRef.data.datasets[0].data=dataP;
          var maxPUpdate=Math.max.apply(null, window.chartTodasPrioridadeRef.data.datasets[0].data.concat([10]));
          adaptCanvasHeight(cPr,220,maxPUpdate);
          if(window.chartTodasPrioridadeRef.options && window.chartTodasPrioridadeRef.options.scales && window.chartTodasPrioridadeRef.options.scales.y){ window.chartTodasPrioridadeRef.options.scales.y.min=0; window.chartTodasPrioridadeRef.options.scales.y.max=maxPUpdate; window.chartTodasPrioridadeRef.options.scales.y.ticks.stepSize=1; window.chartTodasPrioridadeRef.options.scales.y.ticks.autoSkip=false; window.chartTodasPrioridadeRef.options.scales.y.beginAtZero=true; }
          window.chartTodasPrioridadeRef.update();
        }
      }catch(e){
        var dPF=[p.baixa||0,p.media||0,p.alta||0];
        var mPF=Math.max.apply(null, dPF.concat([10]));
        adaptCanvasHeight(cPr,220,mPF);
        drawBarFallback(cPr,labelsP,dPF,colorsP);
      }
    }
    const alerts=j.alerts||[];
    const list=document.getElementById('alertsList');
    if(list){
      while(list.firstChild){ list.removeChild(list.firstChild); }
      for(var i=0;i<alerts.length;i++){
        var it=alerts[i]||{};
        var li=document.createElement('li');
        li.appendChild(document.createTextNode(String(it.plate||'—')));
        if(String(it.priority||'')==='Alta'){
          var sp=document.createElement('span'); sp.className='pill alta'; sp.textContent='Alta'; li.appendChild(sp);
        }
        if(it.overdue){
          var sp2=document.createElement('span'); sp2.className='pill media'; sp2.textContent='Atrasado'; li.appendChild(sp2);
        }
        list.appendChild(li);
      }
    }
  }
  function refreshDashboard(){
    fetch('/dashboard barracão/index.php?ajax=1')
      .then(r=>r.text())
      .then(txt=>{ let j={}; try{ j=JSON.parse(txt||'{}'); }catch(e){ j={}; } updateFromData(j); })
      .catch(()=>{});
  }
  function initKanbanDnD(){
    const tasks=document.querySelectorAll('.kanban .task');
    tasks.forEach(t=>{
      try{ t.setAttribute('draggable','true'); }catch(_e){}
      t.addEventListener('dragstart',(e)=>{
        e.dataTransfer.setData('osId', String(t.dataset.id||''));
      });
    });
    const cols=document.querySelectorAll('.kanban .column');
    cols.forEach(col=>{
      col.addEventListener('dragover',(e)=>{ e.preventDefault(); col.classList.add('dragover'); });
      col.addEventListener('dragleave',()=>{ col.classList.remove('dragover'); });
      col.addEventListener('drop',(e)=>{
        e.preventDefault();
        col.classList.remove('dragover');
        const id=e.dataTransfer.getData('osId');
        const status=String(col.dataset.status||'');
        if(!id||!status) return;
        fetch(encodeURI('/dashboard barracão/index.php')+'?ajax=1&ts='+Date.now(),{
          method:'POST',
          headers:{'Content-Type':'application/x-www-form-urlencoded'},
          body:'action=update_status&id='+encodeURIComponent(id)+'&status='+encodeURIComponent(status)
        }).then(r=>r.text()).then(txt=>{
          let j={}; try{ j=JSON.parse(txt||'{}'); }catch(_e){}
          if(j && j.ok){
            const t=document.querySelector('.kanban .task[data-id="'+id+'"]');
            const targetList=col.querySelector('.tasks');
            if(t && targetList){ targetList.appendChild(t); }
            if(status==='Finalizado'){
              try{
                if('BroadcastChannel' in window){
                  new BroadcastChannel('barracao-events').postMessage({type:'os-finalizada',id:id});
                }else{
                  localStorage.setItem('barracaoOsFinalizada', String(Date.now()));
                }
                fetch('kpis.php?ajax=1&ts='+Date.now()).then(()=>{}).catch(()=>{});
              }catch(_e){}
            }
          }
        }).catch(()=>{});
      });
    });
  }
  setInterval(refreshDashboard,5000);
  refreshDashboard();
  initKanbanDnD();
})();
