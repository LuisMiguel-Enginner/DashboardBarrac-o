<?php $requiresAuth=true; include __DIR__.'/includes/header.php'; include __DIR__.'/data/mock.php'; ?>
<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$start = isset($_GET['start']) ? $_GET['start'] : date('Y-m-01');
$end = isset($_GET['end']) ? $_GET['end'] : date('Y-m-t');
$nome='Mecânico'; $especialidade='—'; $tipoServ='—'; $tempoMedio=0.0; $demands=0; $finalizadas=0; $andamento=0; $pendentes=0;
$weeklyLabels=[]; $weeklyValues=[];
try {
  $pdo = barracao_db();
  $m = $pdo->prepare('SELECT id,name,specialty FROM mechanics WHERE id=?');
  $m->execute([$id]); $mech = $m->fetch();
  if ($mech) {
    $nome = $mech['name']; $especialidade = $mech['specialty']?:'—';
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM work_orders wo INNER JOIN work_order_assignments a ON a.work_order_id=wo.id WHERE a.mechanic_id=? AND DATE(wo.created_at) BETWEEN ? AND ?');
    $stmt->execute([$id,$start,$end]); $demands = (int)$stmt->fetchColumn();
    $stmtF = $pdo->prepare("SELECT COUNT(*) FROM work_orders wo INNER JOIN work_order_assignments a ON a.work_order_id=wo.id WHERE a.mechanic_id=? AND wo.status='Finalizado' AND DATE(wo.created_at) BETWEEN ? AND ?");
    $stmtF->execute([$id,$start,$end]); $finalizadas = (int)$stmtF->fetchColumn();
    $stmtA = $pdo->prepare("SELECT COUNT(*) FROM work_orders wo INNER JOIN work_order_assignments a ON a.work_order_id=wo.id WHERE a.mechanic_id=? AND wo.status IN ('Em Execução','Teste de Rua') AND DATE(wo.created_at) BETWEEN ? AND ?");
    $stmtA->execute([$id,$start,$end]); $andamento = (int)$stmtA->fetchColumn();
    $stmtP = $pdo->prepare("SELECT COUNT(*) FROM work_orders wo INNER JOIN work_order_assignments a ON a.work_order_id=wo.id WHERE a.mechanic_id=? AND wo.status='Aguardando' AND DATE(wo.created_at) BETWEEN ? AND ?");
    $stmtP->execute([$id,$start,$end]); $pendentes = (int)$stmtP->fetchColumn();
    $stmtT = $pdo->prepare("SELECT AVG(seconds) FROM time_logs WHERE mechanic_id=? AND DATE(start_at) BETWEEN ? AND ? AND end_at IS NOT NULL");
    $stmtT->execute([$id,$start,$end]); $avgSecs = (float)$stmtT->fetchColumn(); $tempoMedio = $avgSecs ? round($avgSecs/3600,1) : 0.0;
    $stmtS = $pdo->prepare("SELECT COALESCE(st.name,'Sem tipo') AS name, COUNT(*) c FROM work_orders wo LEFT JOIN service_types st ON st.id=wo.service_type_id INNER JOIN work_order_assignments a ON a.work_order_id=wo.id WHERE a.mechanic_id=? AND DATE(wo.created_at) BETWEEN ? AND ? GROUP BY name ORDER BY c DESC LIMIT 1");
    $stmtS->execute([$id,$start,$end]); $rowS = $stmtS->fetch(); $tipoServ = $rowS ? $rowS['name'] : '—';
    $stmtW = $pdo->prepare("SELECT DATE_FORMAT(MIN(wo.created_at),'%d/%m') label, COUNT(*) c FROM work_orders wo INNER JOIN work_order_assignments a ON a.work_order_id=wo.id WHERE a.mechanic_id=? AND DATE(wo.created_at) BETWEEN ? AND ? GROUP BY YEARWEEK(wo.created_at,1) ORDER BY MIN(wo.created_at)");
    $stmtW->execute([$id,$start,$end]); foreach ($stmtW->fetchAll() as $rw){ $weeklyLabels[]=$rw['label']; $weeklyValues[]=(int)$rw['c']; }
  } else {
    foreach ($mechanics as $mk) { if ($mk['id']===$id) { $nome=$mk['nome']; $especialidade=$mk['especialidade']; break; } }
    foreach ($mechStats as $ms) { if ($ms['id']===$id) { $demands=$ms['demands']; $finalizadas=$ms['finalizadas_mes']; $andamento=$ms['andamento']; $pendentes=$ms['pendentes']; $tempoMedio=$ms['tempo_medio']; $tipoServ=$ms['tipo_servico']; break; } }
    $weeklyLabels=['Período']; $weeklyValues=[$demands];
  }
} catch (Throwable $e) {}
?>
<div class="row center">
  <div class="panel narrow">
    <div class="branding">
      <img src="/dashboard barracão/assets/img/chiptronic.png" alt="Chiptronic">
    </div>
    <h2><?php echo htmlspecialchars($nome); ?></h2>
    <form class="form compact" method="get" style="margin-top:8px">
      <input type="hidden" name="id" value="<?php echo $id; ?>">
      <label>Período</label>
      <div class="actions">
        <input type="date" name="start" value="<?php echo htmlspecialchars($start); ?>">
        <input type="date" name="end" value="<?php echo htmlspecialchars($end); ?>">
        <button class="btn">Aplicar</button>
      </div>
    </form>
    <div class="grid" style="grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-top:8px">
      <div class="card"><h3>Demandas no mês</h3><div class="value"><?php echo $demands; ?></div></div>
      <div class="card"><h3>Finalizadas</h3><div class="value"><?php echo $finalizadas; ?></div></div>
      <div class="card"><h3>Em andamento</h3><div class="value"><?php echo $andamento; ?></div></div>
      <div class="card"><h3>Pendentes</h3><div class="value"><?php echo $pendentes; ?></div></div>
    </div>
    <div style="margin-top:10px">
      <div>Especialidade: <?php echo htmlspecialchars($especialidade); ?></div>
      <div>Tipo de serviço mais frequente: <?php echo htmlspecialchars($tipoServ); ?></div>
      <div>Tempo médio p/ concluir O.S.: <?php echo number_format($tempoMedio,1,',','.'); ?>h</div>
    </div>
    <canvas id="chartPerfil" class="chart"></canvas>
    <canvas id="chartWeekly" class="chart"></canvas>
  </div>
</div>
<script>
(function(){
  function sizeCanvas(c){
    if(!c) return;
    try{
      var w=c.clientWidth||c.offsetWidth||760;
      var h=c.clientHeight||c.offsetHeight||240;
      c.width=w; c.height=h;
    }catch(e){}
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
      ctx.fillStyle=colors[i%colors.length];
      ctx.fill();
      start+=angle;
    }
    ctx.globalCompositeOperation='destination-out';
    ctx.beginPath();
    ctx.arc(cx,cy,innerR,0,Math.PI*2);
    ctx.fill();
    ctx.globalCompositeOperation='source-over';
  }
  function drawLineFallback(c,labels,data){
    if(!c) return;
    const w=c.width,h=c.height,pad={left:40,right:20,top:20,bottom:40};
    const ctx=c.getContext('2d');
    ctx.clearRect(0,0,w,h);
    ctx.strokeStyle='#2a313d';ctx.lineWidth=1;
    ctx.beginPath();ctx.moveTo(pad.left,h-pad.bottom);ctx.lineTo(w-pad.right,h-pad.bottom);ctx.stroke();
    ctx.beginPath();ctx.moveTo(pad.left,h-pad.bottom);ctx.lineTo(pad.left,pad.top);ctx.stroke();
    const max=Math.max.apply(null,(data||[]).concat([1]));
    const innerW=w-pad.left-pad.right; const n=Math.max(1,(data||[]).length);
    const stepX=(n>1)?innerW/(n-1):innerW;
    ctx.strokeStyle='#60a5fa';ctx.lineWidth=2;ctx.beginPath();
    for(let i=0;i<n;i++){
      const xx=pad.left+stepX*i;
      const yy=pad.top+(h-pad.top-pad.bottom)*(1-((data[i]||0)/max));
      if(i===0)ctx.moveTo(xx,yy);else ctx.lineTo(xx,yy);
    }
    ctx.stroke();
  }
  const cPerfil=document.getElementById('chartPerfil');
  const cWeekly=document.getElementById('chartWeekly');
  sizeCanvas(cPerfil); sizeCanvas(cWeekly);
  const labelsPerfil=['Finalizadas','Em andamento','Pendentes'];
  const dataPerfil=[<?php echo $finalizadas; ?>,<?php echo $andamento; ?>,<?php echo $pendentes; ?>];
  const colorsPerfil=['#34d399','#60a5fa','#f59e0b'];
  try{
    new Chart(cPerfil,{type:'doughnut',data:{labels:labelsPerfil,datasets:[{data:dataPerfil,backgroundColor:colorsPerfil,hoverOffset:8}]},options:{plugins:{legend:{labels:{color:'#cfd3da'}}},animation:{animateScale:true,animateRotate:true}}});
  }catch(e){
    drawDoughnutFallback(cPerfil,labelsPerfil,dataPerfil,colorsPerfil);
  }
  const labelsWeekly=<?php echo json_encode($weeklyLabels); ?>;
  const dataWeekly=<?php echo json_encode($weeklyValues); ?>;
  try{
    new Chart(cWeekly,{type:'line',data:{labels:labelsWeekly,datasets:[{label:'Demandas/semana',data:dataWeekly,borderColor:'#60a5fa'}]},options:{plugins:{legend:{labels:{color:'#cfd3da'}}},scales:{x:{ticks:{color:'#cfd3da'}},y:{ticks:{color:'#cfd3da'}}}}});
  }catch(e){
    drawLineFallback(cWeekly,labelsWeekly,dataWeekly);
  }
})();
</script>
<?php include __DIR__.'/includes/footer.php'; ?>
