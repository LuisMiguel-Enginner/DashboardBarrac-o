<?php
if (isset($_GET['ajax'])) {
  header('Content-Type: application/json');
  require_once __DIR__.'/includes/db.php';
  include __DIR__.'/data/mock.php';
  if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='update_status'){
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $status = isset($_POST['status']) ? $_POST['status'] : '';
    $allowed = ['Aguardando','Em Execução','Teste de Rua','Finalizado'];
    $ok = $id>0 && in_array($status,$allowed,true);
    try{
      if($ok){
        $pdo = barracao_db();
        try {
          $dbName = getenv('BARRACAO_DB_NAME') ?: 'barracao';
          $cols = ['started_at','test_started_at','finalized_at'];
          foreach ($cols as $col) {
            $chk = $pdo->prepare('SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME="work_orders" AND COLUMN_NAME=?');
            $chk->execute([$dbName,$col]);
            $exists = (int)$chk->fetchColumn();
            if (!$exists) {
              $pdo->exec('ALTER TABLE work_orders ADD COLUMN '.$col.' DATETIME NULL');
            }
          }
        } catch (Throwable $_e) {}
        $row = null;
        try { $c=$pdo->prepare('SELECT status, started_at, test_started_at, finalized_at FROM work_orders WHERE id=?'); $c->execute([$id]); $row=$c->fetch(); } catch (Throwable $_e) {}
        if ($status==='Em Execução') {
          $u = $pdo->prepare('UPDATE work_orders SET status=?, started_at=NOW() WHERE id=?');
          $u->execute([$status,$id]);
        } elseif ($status==='Teste de Rua') {
          $u = $pdo->prepare('UPDATE work_orders SET status=?, test_started_at=NOW(), started_at=COALESCE(started_at, NOW()) WHERE id=?');
          $u->execute([$status,$id]);
        } elseif ($status==='Finalizado') {
          $u = $pdo->prepare('UPDATE work_orders SET status=?, finalized_at=COALESCE(finalized_at, NOW()) WHERE id=?');
          $u->execute([$status,$id]);
          try {
            $cl = $pdo->prepare('UPDATE time_logs SET end_at=COALESCE(end_at,NOW()) WHERE work_order_id=? AND end_at IS NULL');
            $cl->execute([$id]);
          } catch (Throwable $_e) {}
        } else {
          $u = $pdo->prepare('UPDATE work_orders SET status=? WHERE id=?');
          $u->execute([$status,$id]);
        }
      }
    }catch(Throwable $e){ $ok=false; }
    echo json_encode(['ok'=>$ok]);
    exit;
  }
  $start = isset($_GET['start']) ? $_GET['start'] : date('Y-m-01');
  $end = isset($_GET['end']) ? $_GET['end'] : date('Y-m-t');
  $today = date('Y-m-d');
  $labelsDaily=[]; $valuesDaily=[]; $hojeA=0; $hojeE=0; $hojeT=0; $hojeF=0;
  $totE=0;$totT=0;$totP=0;$totF=0;
  $priB=0;$priM=0;$priA=0;
  $alerts=[];
  try {
    $pdo = barracao_db();
    $stDD=$pdo->prepare("SELECT DATE(created_at) d, COUNT(*) c FROM work_orders WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY d ORDER BY d");
    $stDD->execute([$start,$end]);
    foreach($stDD->fetchAll() as $r){ $labelsDaily[]=date('d/m',strtotime($r['d'])); $valuesDaily[]=(int)$r['c']; }
    $sA=$pdo->query("SELECT COUNT(*) FROM work_orders WHERE status='Aguardando'"); $hojeA=(int)$sA->fetchColumn();
    $sE=$pdo->query("SELECT COUNT(*) FROM work_orders WHERE status='Em Execução'"); $hojeE=(int)$sE->fetchColumn();
    $sT=$pdo->query("SELECT COUNT(*) FROM work_orders WHERE status='Teste de Rua'"); $hojeT=(int)$sT->fetchColumn();
    $sF=$pdo->query("SELECT COUNT(*) FROM work_orders WHERE status='Finalizado'"); $hojeF=(int)$sF->fetchColumn();
    $totE=$hojeE; $totT=$hojeT; $totP=$hojeA; $totF=$hojeF;
    $pB=$pdo->query("SELECT COUNT(*) FROM work_orders WHERE priority='Baixa'"); $priB=(int)$pB->fetchColumn();
    $pM=$pdo->query("SELECT COUNT(*) FROM work_orders WHERE priority='Média'"); $priM=(int)$pM->fetchColumn();
    $pA=$pdo->query("SELECT COUNT(*) FROM work_orders WHERE priority='Alta'"); $priA=(int)$pA->fetchColumn();
    $stA=$pdo->query("SELECT wo.priority, wo.status, wo.due_date, v.plate, v.brand, v.model FROM work_orders wo INNER JOIN vehicles v ON v.id=wo.vehicle_id WHERE wo.status IN ('Aguardando','Em Execução','Teste de Rua')");
    foreach($stA->fetchAll() as $row){
      $over=(isset($row['due_date']) && !empty($row['due_date'])) ? (strtotime($row['due_date'])<time()) : false;
      if(($row['priority']==='Alta') || $over){
        $alerts[]=[
          'plate'=>$row['plate']?:'—',
          'brand'=>$row['brand']?:'—',
          'model'=>$row['model']?:'—',
          'priority'=>$row['priority']?:'',
          'overdue'=>$over?1:0
        ];
      }
    }
  } catch (Throwable $e) {
    $labelsDaily=['Seg','Ter','Qua','Qui','Sex','Sáb']; $valuesDaily=[6,7,5,8,7,4];
    foreach($osList as $o){
      if($o['status']==='Aguardando') $hojeA++;
      elseif($o['status']==='Em Execução') $hojeE++;
      elseif($o['status']==='Teste de Rua') $hojeT++;
      elseif($o['status']==='Finalizado') $hojeF++;
      if($o['prioridade']==='Baixa') $priB++;
      elseif($o['prioridade']==='Média') $priM++;
      elseif($o['prioridade']==='Alta') $priA++;
      $inPatio = ($o['status']!=='Finalizado');
      $over = strtotime($o['due']) < time() && $o['status']!=='Finalizado';
      if($inPatio && ($o['prioridade']==='Alta' || $over)){
        $alerts[]=['plate'=>$o['veiculo'],'brand'=>'—','model'=>'—','priority'=>$o['prioridade'],'overdue'=>$over?1:0];
      }
    }
    $totE=$hojeE; $totT=$hojeT; $totP=$hojeA; $totF=$hojeF;
  }
  echo json_encode([
    'daily'=>['labels'=>$labelsDaily,'values'=>$valuesDaily],
    'today'=>['aguardando'=>$hojeA,'execucao'=>$hojeE,'teste_rua'=>$hojeT,'finalizado'=>$hojeF],
    'totals'=>['execucao'=>$totE,'teste'=>$totT,'aguardando'=>$totP,'finalizado'=>$totF,'abertas'=>$totE+$totT+$totP,'patio'=>$totE+$totT+$totP],
    'priorities'=>['baixa'=>$priB,'media'=>$priM,'alta'=>$priA],
    'alerts'=>$alerts
  ]);
  exit;
}
include __DIR__.'/includes/header.php'; include __DIR__.'/data/mock.php'; $role = isset($_SESSION['user_role'])?$_SESSION['user_role']:''; $userName = isset($_SESSION['user_name'])?$_SESSION['user_name']:''; 
$start = isset($_GET['start']) ? $_GET['start'] : date('Y-m-01');
$end = isset($_GET['end']) ? $_GET['end'] : date('Y-m-t');
try {
  $pdo = barracao_db();
  $mechs = $pdo->query('SELECT id,name,specialty FROM mechanics WHERE active=1')->fetchAll();
  if ($mechs && count($mechs)>0) {
    $mechanics = [];
    $mechStats = [];
    $start = isset($start)?$start:date('Y-m-01'); $end = isset($end)?$end:date('Y-m-t');
    foreach ($mechs as $row) {
      $mechanics[] = ['id'=>$row['id'],'nome'=>$row['name'],'especialidade'=>$row['specialty']?:'—','tipo_servico'=>'—','ocupacao'=>0,'produtividade'=>0];
      $mid = $row['id'];
      $stmtTot = $pdo->prepare('SELECT COUNT(*) FROM work_orders wo INNER JOIN work_order_assignments a ON a.work_order_id=wo.id WHERE a.mechanic_id=? AND DATE(wo.created_at) BETWEEN ? AND ?');
      $stmtTot->execute([$mid,$start,$end]); $total = (int)$stmtTot->fetchColumn();
      $stmtF = $pdo->prepare("SELECT COUNT(*) FROM work_orders wo INNER JOIN work_order_assignments a ON a.work_order_id=wo.id WHERE a.mechanic_id=? AND wo.status='Finalizado' AND DATE(wo.created_at) BETWEEN ? AND ?");
      $stmtF->execute([$mid,$start,$end]); $finalizadas = (int)$stmtF->fetchColumn();
      $stmtA = $pdo->prepare("SELECT COUNT(*) FROM work_orders wo INNER JOIN work_order_assignments a ON a.work_order_id=wo.id WHERE a.mechanic_id=? AND wo.status IN ('Em Execução','Teste de Rua') AND DATE(wo.created_at) BETWEEN ? AND ?");
      $stmtA->execute([$mid,$start,$end]); $andamento = (int)$stmtA->fetchColumn();
      $stmtP = $pdo->prepare("SELECT COUNT(*) FROM work_orders wo INNER JOIN work_order_assignments a ON a.work_order_id=wo.id WHERE a.mechanic_id=? AND wo.status='Aguardando' AND DATE(wo.created_at) BETWEEN ? AND ?");
      $stmtP->execute([$mid,$start,$end]); $pendentes = (int)$stmtP->fetchColumn();
      $stmtT = $pdo->prepare("SELECT AVG(seconds) FROM time_logs WHERE mechanic_id=? AND DATE(start_at) BETWEEN ? AND ? AND end_at IS NOT NULL");
      $stmtT->execute([$mid,$start,$end]); $avgSecs = (float)$stmtT->fetchColumn(); $tempoMedio = $avgSecs ? round($avgSecs/3600,1) : 0.0;
      $stmtS = $pdo->prepare("SELECT COALESCE(st.name,'Sem tipo') AS name, COUNT(*) c FROM work_orders wo LEFT JOIN service_types st ON st.id=wo.service_type_id INNER JOIN work_order_assignments a ON a.work_order_id=wo.id WHERE a.mechanic_id=? AND DATE(wo.created_at) BETWEEN ? AND ? GROUP BY name ORDER BY c DESC LIMIT 1");
      $stmtS->execute([$mid,$start,$end]); $rowS = $stmtS->fetch(); $tipoServ = $rowS ? $rowS['name'] : '—';
      $mechStats[] = [
        'id'=>$mid,'nome'=>$row['name'],'demands'=>$total,'finalizadas_mes'=>$finalizadas,'andamento'=>$andamento,'pendentes'=>$pendentes,
        'especialidade'=>$row['specialty']?:'—','tipo_servico'=>$tipoServ,'tempo_medio'=>$tempoMedio
      ];
    }
  }
} catch (Throwable $e) {}
/* Totais atuais por status (sem filtro de data) e lista de O.S. reais para o kanban */
$totalExecucaoAll=0;$totalTesteAll=0;$totalPendentesAll=0;$totalFinalizadosAll=0;
$rowsList=[];
try{
  if(isset($pdo)){
    $stmtGEA=$pdo->query("SELECT COUNT(*) FROM work_orders WHERE status='Em Execução'"); $totalExecucaoAll=(int)$stmtGEA->fetchColumn();
    $stmtGTA=$pdo->query("SELECT COUNT(*) FROM work_orders WHERE status='Teste de Rua'"); $totalTesteAll=(int)$stmtGTA->fetchColumn();
    $stmtGPA=$pdo->query("SELECT COUNT(*) FROM work_orders WHERE status='Aguardando'"); $totalPendentesAll=(int)$stmtGPA->fetchColumn();
    $stmtGFA=$pdo->query("SELECT COUNT(*) FROM work_orders WHERE status='Finalizado'"); $totalFinalizadosAll=(int)$stmtGFA->fetchColumn();
    $q=$pdo->query("SELECT wo.id, wo.status, wo.priority, wo.due_date, v.plate, v.brand, v.model, m.name AS mechanic
                    FROM work_orders wo
                    LEFT JOIN work_order_assignments a 
                      ON a.work_order_id=wo.id 
                      AND a.assigned_at=(SELECT MAX(assigned_at) FROM work_order_assignments WHERE work_order_id=wo.id)
                    LEFT JOIN mechanics m ON m.id=a.mechanic_id
                    INNER JOIN vehicles v ON v.id=wo.vehicle_id
                    ORDER BY wo.created_at DESC");
    $rowsList=$q->fetchAll();
  }
}catch(Throwable $e){}
/* Priority aggregates for dashboard panel */
$priBaixaAll=0;$priMediaAll=0;$priAltaAll=0;
foreach($rowsList as $r){
  $pr=isset($r['priority'])?$r['priority']:'';
  if($pr==='Baixa') $priBaixaAll++;
  elseif($pr==='Média') $priMediaAll++;
  elseif($pr==='Alta') $priAltaAll++;
}
?>
<div class="grid cards">
  <div class="card">
    <h3>Total de O.S. abertas</h3>
    <div class="value" id="valAbertas"><?php echo $totalExecucaoAll + $totalTesteAll + $totalPendentesAll; ?></div>
  </div>
  <div class="card">
    <h3>Veículos no pátio</h3>
    <div class="value" id="valPatio"><?php echo $totalExecucaoAll + $totalTesteAll + $totalPendentesAll; ?></div>
  </div>
  <?php if ($role==='mecanico') { ?>
    <div class="card">
      <h3>Concluídos hoje</h3>
      <div class="value"><?php echo count(array_filter($osList,function($o){return $o['status']==='Finalizado' && $o['previsto']==date('Y-m-d');})); ?></div>
    </div>
  <?php } ?>
</div>
<?php if ($role==='admin') { ?>
  <?php
    $totalFinalizados = 0; $totalExecucao = 0; $totalTeste = 0; $totalPendentes = 0;
    try {
      if (isset($pdo)) {
        $stmtGF = $pdo->prepare("SELECT COUNT(*) FROM work_orders WHERE status='Finalizado' AND DATE(created_at) BETWEEN ? AND ?");
        $stmtGF->execute([$start,$end]); $totalFinalizados = (int)$stmtGF->fetchColumn();
        $stmtGE = $pdo->prepare("SELECT COUNT(*) FROM work_orders WHERE status='Em Execução' AND DATE(created_at) BETWEEN ? AND ?");
        $stmtGE->execute([$start,$end]); $totalExecucao = (int)$stmtGE->fetchColumn();
        $stmtGT = $pdo->prepare("SELECT COUNT(*) FROM work_orders WHERE status='Teste de Rua' AND DATE(created_at) BETWEEN ? AND ?");
        $stmtGT->execute([$start,$end]); $totalTeste = (int)$stmtGT->fetchColumn();
        $stmtGP = $pdo->prepare("SELECT COUNT(*) FROM work_orders WHERE status='Aguardando' AND DATE(created_at) BETWEEN ? AND ?");
        $stmtGP->execute([$start,$end]); $totalPendentes = (int)$stmtGP->fetchColumn();
      } else {
        foreach ($osList as $o) {
          $d=$o['previsto']; if ($d>=$start && $d<=$end) {
            if ($o['status']==='Finalizado') $totalFinalizados++;
            elseif ($o['status']==='Em Execução') $totalExecucao++;
            elseif ($o['status']==='Teste de Rua') $totalTeste++;
            elseif ($o['status']==='Aguardando') $totalPendentes++;
          }
        }
      }
    } catch (Throwable $e) {}
  ?>
  <div class="row" style="margin-top:12px">
    <div class="panel">
      <h3>Demanda geral da mecânica</h3>
      <form class="form compact" method="get" style="margin-top:8px">
        <label>Período</label>
        <div class="actions">
          <input type="date" name="start" value="<?php echo htmlspecialchars($start); ?>">
          <input type="date" name="end" value="<?php echo htmlspecialchars($end); ?>">
          <button class="btn">Aplicar</button>
        </div>
      </form>
      <div class="grid" style="grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-top:8px">
        <div class="card"><h3>Em aberto</h3><div class="value"><?php echo $totalExecucao + $totalTeste + $totalPendentes; ?></div></div>
        <div class="card"><h3>Finalizados</h3><div class="value"><?php echo $totalFinalizados; ?></div></div>
        <div class="card"><h3>Pendentes</h3><div class="value"><?php echo $totalPendentes; ?></div></div>
      </div>
      <div class="row" style="justify-content:space-between;align-items:center;margin-top:8px">
        <div style="font-weight:600">Veículos por Status</div>
        <div>
          <select id="statusFilter" class="form-select" style="background:#0f141b;color:#e6e6e6;border:1px solid #2a313d;border-radius:8px;padding:6px">
            <option value="all">Todos os registros</option>
            <option value="aguardando">Aguardando</option>
            <option value="execucao">Em Execução</option>
            <option value="teste">Teste de Rua</option>
            <option value="concluido">Concluído</option>
          </select>
        </div>
      </div>
      <canvas id="chartGeral" class="chart"></canvas>
    </div>
  </div>
<?php } ?>
<?php
$today = date('Y-m-d');
$hojeA=0;$hojeE=0;$hojeT=0;$hojeF=0;
try{
  if(isset($pdo)){
    $sA=$pdo->prepare("SELECT COUNT(*) FROM work_orders WHERE status='Aguardando' AND DATE(created_at)=?");
    $sA->execute([$today]); $hojeA=(int)$sA->fetchColumn();
    $sE=$pdo->prepare("SELECT COUNT(*) FROM work_orders WHERE status='Em Execução' AND DATE(created_at)=?");
    $sE->execute([$today]); $hojeE=(int)$sE->fetchColumn();
    $sT=$pdo->prepare("SELECT COUNT(*) FROM work_orders WHERE status='Teste de Rua' AND DATE(created_at)=?");
    $sT->execute([$today]); $hojeT=(int)$sT->fetchColumn();
    $sF=$pdo->prepare("SELECT COUNT(*) FROM work_orders WHERE status='Finalizado' AND DATE(created_at)=?");
    $sF->execute([$today]); $hojeF=(int)$sF->fetchColumn();
  }else{
    foreach($osList as $o){ if($o['previsto']===$today){
      if($o['status']==='Aguardando') $hojeA++;
      elseif($o['status']==='Em Execução') $hojeE++;
      elseif($o['status']==='Teste de Rua') $hojeT++;
      elseif($o['status']==='Finalizado') $hojeF++;
    } }
  }
}catch(Throwable $e){}
?>
<div class="row" style="margin-top:12px">
  <div class="panel">
    <h3>Pátio hoje</h3>
    <div class="grid" style="grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-top:8px">
      <div class="card"><h3>Aguardando</h3><div class="value" id="valHojeA"><?php echo $hojeA; ?></div></div>
      <div class="card"><h3>Em execução</h3><div class="value" id="valHojeE"><?php echo $hojeE; ?></div></div>
      <div class="card"><h3>Teste de rua</h3><div class="value" id="valHojeT"><?php echo $hojeT; ?></div></div>
      <div class="card"><h3>Finalizado</h3><div class="value" id="valHojeF"><?php echo $hojeF; ?></div></div>
    </div>
  </div>
</div>
<div class="row" style="margin-top:12px">
  <div class="panel compact">
    <h3>Todas as O.S.</h3>
    <canvas id="chartTodas" class="chart" data-max="10"></canvas>
    <div style="margin-top:8px;font-weight:600">Por prioridade</div>
    <canvas id="chartTodasPrioridade" class="chart chart-small" data-max="10"></canvas>
  </div>
</div>
<div class="kanban">
  <?php foreach (['Aguardando','Em Execução','Teste de Rua','Finalizado'] as $col) { ?>
    <div class="column" data-status="<?php echo $col; ?>">
      <h4><?php echo $col; ?></h4>
      <div class="tasks">
        <?php foreach ($rowsList as $r) { if ($r['status']===$col) { ?>
          <div class="task" data-id="<?php echo (int)$r['id']; ?>">
            <div class="title"><?php echo htmlspecialchars($r['plate']?:'—'); ?></div>
            <?php if ($role==='mecanico' && !empty($r['mechanic']) && $userName && stripos($r['mechanic'],$userName)!==false) { ?>
              <div class="title" style="font-size:12px;font-weight:400;margin-top:2px">Responsável por: <?php echo htmlspecialchars($userName); ?></div>
            <?php } ?>
            <div class="badges">
              <span class="pill mec"><?php echo htmlspecialchars(!empty($r['mechanic'])?$r['mechanic']:'Sem responsável'); ?></span>
              <span class="pill prio <?php echo strtolower($r['priority']); ?>"><?php echo $r['priority']; ?></span>
              <span class="pill brand"><?php echo htmlspecialchars($r['brand']?:'—'); ?></span>
            </div>
            <div class="actions">
              <a class="btn" href="/dashboard barracão/os.php?id=<?php echo $r['id']; ?>">Abrir O.S.</a>
            </div>
          </div>
        <?php } } ?>
      </div>
    </div>
  <?php } ?>
</div>
<div class="row" style="margin-top:12px">
  <?php if ($role==='mecanico') { ?>
    <?php
      $meuHistorico = [];
      try{
        if(isset($pdo)){
          $stH=$pdo->prepare("SELECT wo.id, v.plate, wo.created_at 
                              FROM work_orders wo 
                              INNER JOIN work_order_assignments a ON a.work_order_id=wo.id 
                              INNER JOIN mechanics m ON m.id=a.mechanic_id 
                              INNER JOIN vehicles v ON v.id=wo.vehicle_id
                              WHERE m.name LIKE ? AND wo.status='Finalizado'
                              ORDER BY wo.created_at DESC LIMIT 20");
          $stH->execute([$userName?:'%']);
          $meuHistorico=$stH->fetchAll();
        }
      }catch(Throwable $e){}
      if(!$meuHistorico){
        foreach ($osList as $o) {
          if ($o['status']==='Finalizado' && $userName && (!isset($o['responsavel']) || stripos($o['responsavel'],$userName)!==false)) {
            $meuHistorico[]=['id'=>$o['id'],'plate'=>$o['veiculo'],'created_at'=>date('Y-m-d')];
          }
        }
      }
    ?>
    <div class="panel">
      <h3>Meu histórico</h3>
      <ul class="list">
        <?php foreach ($meuHistorico as $h) { ?>
          <li><?php echo htmlspecialchars(isset($h['plate'])?$h['plate']:'—'); ?> • Finalizado • <?php echo htmlspecialchars(substr((string)$h['created_at'],0,10)); ?></li>
        <?php } if(!$meuHistorico){ ?>
          <li>Sem O.S. finalizadas</li>
        <?php } ?>
      </ul>
    </div>
  <?php } ?>
  <div class="panel">
    <h3>Status geral</h3>
    <canvas id="chartStatus" class="chart"></canvas>
  </div>
  <div class="panel">
    <h3>Prioridade/ Atrasos</h3>
    <ul class="list" id="alertsList">
      <?php foreach ($rowsList as $r) {
        $inPatio = in_array($r['status'],['Aguardando','Em Execução','Teste de Rua'],true);
        $overdue = $inPatio && !empty($r['due_date']) && strtotime($r['due_date'])<time();
        if ($inPatio && ($r['priority']==='Alta' || $overdue)) { ?>
          <li>
            <?php echo htmlspecialchars($r['plate']?:'—'); ?>
            <?php if ($r['priority']==='Alta') { ?><span class="pill alta">Alta</span><?php } ?>
            <?php if ($overdue) { ?><span class="pill media">Atrasado</span><?php } ?>
          </li>
      <?php } } ?>
    </ul>
  </div>
</div>
<script src="/dashboard barracão/assets/js/dashboard.js"></script>
<?php include __DIR__.'/includes/footer.php'; ?>
