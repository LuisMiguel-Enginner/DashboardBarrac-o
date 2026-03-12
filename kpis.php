<?php include __DIR__.'/includes/header.php'; require_once __DIR__.'/includes/db.php'; include __DIR__.'/data/mock.php'; $role = isset($_SESSION['user_role'])?$_SESSION['user_role']:''; ?>
<?php
$isAjax = isset($_GET['ajax']);
$services = [];
$tempoLabels = []; $tempoValues = [];
try {
  $pdo = barracao_db();
  $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  try{
    $dbName = getenv('BARRACAO_DB_NAME') ?: 'barracao';
    foreach(['started_at','test_started_at','finalized_at'] as $col){
      $chk=$pdo->prepare('SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME="work_orders" AND COLUMN_NAME=?');
      $chk->execute([$dbName,$col]);
      $exists=(int)$chk->fetchColumn();
      if(!$exists){ $pdo->exec('ALTER TABLE work_orders ADD COLUMN '.$col.' DATETIME NULL'); }
    }
    $chkSt=$pdo->prepare('SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME="service_types" AND COLUMN_NAME="id"');
    $chkSt->execute([$dbName]);
    $hasId=(int)$chkSt->fetchColumn();
    if(!$hasId){
      $pdo->exec('ALTER TABLE service_types ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST');
    }
  }catch(Throwable $_e){}
  $qS = $pdo->query("SELECT COALESCE(st.name,'Sem tipo') AS servico, COUNT(*) AS qtd
                     FROM work_orders wo
                     LEFT JOIN service_types st ON st.id=wo.service_type_id
                     WHERE wo.status='Finalizado'
                     GROUP BY servico
                     ORDER BY qtd DESC");
  $services = $qS->fetchAll();
  $qT = $pdo->query("SELECT COALESCE(st.name,'Sem tipo') AS tipo,
                            AVG(TIMESTAMPDIFF(MINUTE,
                                              COALESCE(wo.started_at, wo.test_started_at, wo.created_at),
                                              COALESCE(wo.finalized_at, wo.updated_at, NOW())
                            )) AS minutos
                     FROM work_orders wo
                     LEFT JOIN service_types st ON st.id=wo.service_type_id
                     WHERE wo.status='Finalizado'
                     GROUP BY tipo
                     ORDER BY minutos DESC");
  $tempo = $qT->fetchAll();
  foreach($tempo as $r){ $tempoLabels[]=$r['tipo']; $tempoValues[]=(int)round((float)$r['minutos']); }
  $finLabels=[]; $finValues=[];
  $qF = $pdo->query("SELECT CONCAT('OS #',wo.id,' - ',COALESCE(st.name,'Sem tipo')) AS lbl,
                            TIMESTAMPDIFF(MINUTE,
                              COALESCE(wo.started_at, wo.test_started_at, wo.created_at),
                              COALESCE(wo.finalized_at, wo.updated_at, NOW())
                            ) AS minutos
                     FROM work_orders wo
                     LEFT JOIN service_types st ON st.id=wo.service_type_id
                     WHERE wo.status='Finalizado'
                     ORDER BY COALESCE(wo.finalized_at, wo.updated_at, wo.created_at) DESC");
  foreach($qF->fetchAll() as $row){ if(isset($row['minutos']) && $row['minutos']!==null && $row['minutos']>=0){ $finLabels[]=$row['lbl']; $finValues[]=(int)$row['minutos']; } }
} catch (Throwable $e) {
  $services = isset($kpiServices) ? $kpiServices : [];
  $tempoLabels = ['Elétrica','Suspensão','Injeção']; $tempoValues = [2.5,1.8,3.2];
}
if ($isAjax) {
  header('Content-Type: application/json');
  echo json_encode(['services'=>$services,'tempo'=>['labels'=>$tempoLabels,'values'=>$tempoValues],'finalizados'=>['labels'=>$finLabels,'values'=>$finValues]]);
  exit;
}
?>
<div class="row center">
  <div class="panel narrow">
    <h3>Tabela de Serviços</h3>
    <table class="table" id="tblServicos">
      <thead><tr><th>Serviço</th><th>Quantidade</th></tr></thead>
      <tbody>
        <?php foreach ($services as $s) { ?>
          <tr><td><?php echo htmlspecialchars($s['servico']); ?></td><td><?php echo $s['qtd']; ?></td></tr>
        <?php } ?>
      </tbody>
    </table>
    <div class="actions center">
      <button class="btn" data-export="tblServicos">Exportar Excel</button>
      <button class="btn" onclick="window.print()">Exportar PDF</button>
    </div>
  </div>
</div>
<div class="row" style="margin-top:12px">
  <div class="panel">
    <h3>Todos Finalizados</h3>
    <canvas id="chartFinalizados" class="chart"></canvas>
  </div>
</div>
<div class="row" style="margin-top:12px">
  <div class="panel">
    <h3>Tempo Médio por Tipo de Serviço</h3>
    <canvas id="chartTempo" class="chart"></canvas>
  </div>
</div>
<script>
const tempoCtx=document.getElementById('chartTempo');
const finCtx=document.getElementById('chartFinalizados');
function fmtHM(m){ var mm=parseInt(m,10); if(isNaN(mm)||mm<0) mm=0; var h=Math.floor(mm/60), mi=mm%60; return h+':'+String(mi).padStart(2,'0'); }
function scaleFor(values){ var d=Array.isArray(values)?values:[]; var mx=0; for(var i=0;i<d.length;i++){ var v=parseInt(d[i]||0,10); if(!isNaN(v) && v>mx) mx=v; } var step = mx<=60?10:(mx<=180?30:60); var max = Math.ceil((mx+step)/step)*step; return {step:step,max:max}; }
var initVals = <?php echo json_encode($tempoValues); ?>;
var sc = scaleFor(initVals);
const chartTempo=new Chart(tempoCtx,{type:'bar',data:{labels:<?php echo json_encode($tempoLabels); ?>,datasets:[{label:'Tempo médio (h:mm)',data:initVals,backgroundColor:'#60a5fa'}]},options:{plugins:{legend:{labels:{color:'#cfd3da'}}},scales:{x:{ticks:{color:'#cfd3da'}},y:{beginAtZero:true,min:0,max:sc.max,ticks:{color:'#cfd3da',stepSize:sc.step,precision:0,callback:(v)=>fmtHM(v)}}}}});
var initFinVals = <?php echo json_encode($finValues); ?>;
var scFin = scaleFor(initFinVals);
const chartFinalizados=new Chart(finCtx,{type:'bar',data:{labels:<?php echo json_encode($finLabels); ?>,datasets:[{label:'Tempo por O.S. (h:mm)',data:initFinVals,backgroundColor:'#34d399'}]},options:{indexAxis:'y',plugins:{legend:{labels:{color:'#cfd3da'}}},scales:{x:{beginAtZero:true,min:0,max:scFin.max,ticks:{color:'#cfd3da',stepSize:scFin.step,precision:0,callback:(v)=>fmtHM(v)}},y:{ticks:{color:'#cfd3da'}}}}});
document.querySelectorAll('[data-export]').forEach(b=>{
  b.addEventListener('click',()=>exportTableToCsv(b.dataset.export,b.dataset.export+'.csv'));
});
function exportTableToCsv(tableId, filename){
  const rows=[...document.querySelectorAll('#'+tableId+' tr')];
  const data=rows.map(r=>[...r.children].map(c=>('\"'+c.textContent.replace(/\"/g,'\"\"')+'\"')).join(',')).join('\\n');
  const blob=new Blob([data],{type:'text/csv;charset=utf-8;'});
  const url=URL.createObjectURL(blob);
  const a=document.createElement('a');a.href=url;a.download=filename;a.click();
  URL.revokeObjectURL(url);
}
function refreshKpis(){
  fetch('kpis.php?ajax=1&ts='+Date.now())
    .then(r=>r.json())
    .then(j=>{
      const tbody=document.querySelector('#tblServicos tbody');
      if(tbody){
        while(tbody.firstChild){ tbody.removeChild(tbody.firstChild); }
        const arr=j.services||[];
        if(!arr.length){
          const tr=document.createElement('tr'); const td=document.createElement('td'); td.colSpan=2; td.textContent='Sem dados'; tr.appendChild(td); tbody.appendChild(tr);
        } else {
          arr.forEach(s=>{
            const tr=document.createElement('tr');
            const td1=document.createElement('td'); td1.textContent=String(s.servico||'Sem tipo');
            const td2=document.createElement('td'); td2.textContent=String(s.qtd||0);
            tr.appendChild(td1); tr.appendChild(td2); tbody.appendChild(tr);
          });
        }
      }
      const tempo=j.tempo||{labels:[],values:[]};
      chartTempo.data.labels = tempo.labels||[];
      chartTempo.data.datasets[0].data = tempo.values||[];
      var sc2 = scaleFor(tempo.values||[]);
      if(chartTempo.options && chartTempo.options.scales && chartTempo.options.scales.y){
        chartTempo.options.scales.y.min = 0;
        chartTempo.options.scales.y.max = sc2.max;
        chartTempo.options.scales.y.ticks.stepSize = sc2.step;
        chartTempo.options.scales.y.ticks.precision = 0;
      }
      chartTempo.update();
      const fin=j.finalizados||{labels:[],values:[]};
      chartFinalizados.data.labels = fin.labels||[];
      chartFinalizados.data.datasets[0].data = fin.values||[];
      var scf = scaleFor(fin.values||[]);
      if(chartFinalizados.options && chartFinalizados.options.scales && chartFinalizados.options.scales.x){
        chartFinalizados.options.scales.x.min = 0;
        chartFinalizados.options.scales.x.max = scf.max;
        chartFinalizados.options.scales.x.ticks.stepSize = scf.step;
        chartFinalizados.options.scales.x.ticks.precision = 0;
      }
      chartFinalizados.update();
    }).catch(()=>{});
}
try{
  if('BroadcastChannel' in window){
    var ch=new BroadcastChannel('barracao-events');
    ch.onmessage=function(e){ if(e && e.data && e.data.type==='os-finalizada'){ refreshKpis(); } };
  }
}catch(_e){}
window.addEventListener('storage',function(ev){ if(ev && ev.key==='barracaoOsFinalizada'){ refreshKpis(); } });
setInterval(refreshKpis,2000);
refreshKpis();
</script>
<?php include __DIR__.'/includes/footer.php'; ?>
