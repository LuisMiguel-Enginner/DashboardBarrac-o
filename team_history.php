<?php $requiresAuth=true; include __DIR__.'/includes/header.php'; include __DIR__.'/data/mock.php'; ?>
<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$period = isset($_GET['period']) ? $_GET['period'] : 'dia';
$today = date('Y-m-d');
if ($period==='dia') { $start=$today; $end=$today; }
elseif ($period==='semana') { $start=date('Y-m-d',strtotime('-6 days')); $end=$today; }
else { $start=date('Y-m-01'); $end=date('Y-m-t'); }
$nome='Mecânico';
$rows=[];
try {
  $pdo = barracao_db();
  $m = $pdo->prepare('SELECT id,name FROM mechanics WHERE id=?');
  $m->execute([$id]); $mech = $m->fetch();
  if ($mech) { $nome = $mech['name']; }
  $q = $pdo->prepare("SELECT wo.id, wo.created_at, wo.status, COALESCE(st.name,'Sem tipo') AS tipo, COALESCE(SUM(t.seconds),0) AS secs
                      FROM work_orders wo
                      INNER JOIN work_order_assignments a ON a.work_order_id=wo.id
                      LEFT JOIN service_types st ON st.id=wo.service_type_id
                      LEFT JOIN time_logs t ON t.work_order_id=wo.id AND (t.mechanic_id=a.mechanic_id OR t.mechanic_id IS NULL)
                      WHERE a.mechanic_id=? AND DATE(wo.created_at) BETWEEN ? AND ?
                      GROUP BY wo.id, wo.created_at, wo.status, tipo
                      ORDER BY wo.created_at DESC");
  $q->execute([$id,$start,$end]); $rows = $q->fetchAll();
} catch (Throwable $e) {
  foreach ($osList as $o) {
    if (isset($o['responsavel']) && $o['responsavel'] && $id>0) {
      foreach ($mechanics as $mk) {
        if ($mk['id']===$id && $o['responsavel']===$mk['nome'] && $o['previsto']>=$start && $o['previsto']<=$end) {
          $rows[] = ['id'=>$o['id'],'created_at'=>$o['previsto'],'status'=>$o['status'],'tipo'=>'—','secs'=>0];
        }
      }
    }
  }
}
?>
<div class="row">
  <div class="panel">
    <h3>Histórico de <?php echo htmlspecialchars($nome); ?></h3>
    <form class="form compact" method="get" style="margin-top:8px">
      <input type="hidden" name="id" value="<?php echo $id; ?>">
      <label>Período</label>
      <div class="actions">
        <select name="period">
          <option value="dia" <?php echo $period==='dia'?'selected':''; ?>>Dia</option>
          <option value="semana" <?php echo $period==='semana'?'selected':''; ?>>Semana</option>
          <option value="mes" <?php echo $period==='mes'?'selected':''; ?>>Mês</option>
        </select>
        <button class="btn">Aplicar</button>
      </div>
    </form>
    <ul class="list" style="margin-top:8px">
      <?php foreach ($rows as $r) { ?>
        <li>
          <div class="task">
            <div class="title">O.S. #<?php echo $r['id']; ?> • <?php echo date('d/m',strtotime($r['created_at'])); ?></div>
            <div><?php echo htmlspecialchars($r['tipo']); ?> • <?php echo $r['status']; ?></div>
            <div>Tempo total: <?php echo number_format(($r['secs']/3600),1,',','.'); ?>h</div>
            <div class="actions">
              <a class="btn" href="/dashboard barracão/os.php?id=<?php echo $r['id']; ?>">Abrir O.S.</a>
            </div>
          </div>
        </li>
      <?php } ?>
      <?php if (count($rows)===0) { ?>
        <li>
          <div class="task">
            <div class="title">Sem registros no período selecionado</div>
          </div>
        </li>
      <?php } ?>
    </ul>
  </div>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
