<?php include __DIR__.'/includes/header.php'; require_once __DIR__.'/includes/db.php'; include __DIR__.'/data/mock.php'; $role = isset($_SESSION['user_role'])?$_SESSION['user_role']:''; ?>
<?php
$mechanics = isset($mechanics) ? $mechanics : [];
try {
  $pdo = barracao_db();
  $rows = $pdo->query('SELECT id,name,specialty FROM mechanics WHERE active=1 ORDER BY name')->fetchAll();
  $mechanics = [];
  foreach ($rows as $row) {
    $mid = (int)$row['id'];
    $stmt = $pdo->prepare("SELECT AVG(secs) AS avg_secs FROM (
      SELECT COALESCE(SUM(t.seconds),0) AS secs
      FROM work_orders wo
      INNER JOIN work_order_assignments a ON a.work_order_id=wo.id AND a.mechanic_id=?
      LEFT JOIN time_logs t ON t.work_order_id=wo.id AND (t.mechanic_id=? OR t.mechanic_id IS NULL)
      WHERE wo.status='Finalizado'
      GROUP BY wo.id
    ) x");
    $stmt->execute([$mid,$mid]);
    $avgSecs = (float)$stmt->fetchColumn();
    $avgHours = $avgSecs > 0 ? round($avgSecs/3600,1) : 0.0;
    $mechanics[] = [
      'id'=>$mid,
      'nome'=>$row['name'],
      'especialidade'=>$row['specialty']?:'—',
      'ocupacao'=>0,
      'avg_hours'=>$avgHours
    ];
  }
} catch (Throwable $e) {
  foreach ($mechanics as &$m) {
    $m['avg_hours'] = isset($m['avg_hours']) ? $m['avg_hours'] : 0.0;
  }
  unset($m);
}
?>
<div class="row">
  <div class="panel">
    <h3>Equipe</h3>
    <?php if ($role==='admin') { ?>
      <div class="actions">
        <a class="btn cta" href="#">Adicionar membro</a>
      </div>
    <?php } ?>
    <ul class="list">
      <?php foreach ($mechanics as $m) { ?>
        <li>
          <div class="task">
            <div class="title"><?php echo htmlspecialchars($m['nome']); ?></div>
            <div><?php echo htmlspecialchars($m['especialidade']); ?></div>
            <div>Ocupação: <?php echo $m['ocupacao']; ?>%</div>
            <div class="actions">
              <a class="btn" href="/dashboard barracão/team_member.php?id=<?php echo $m['id']; ?>">Ver perfil</a>
              <a class="btn" href="/dashboard barracão/team_history.php?id=<?php echo $m['id']; ?>&period=dia">Histórico</a>
            </div>
          </div>
        </li>
      <?php } ?>
    </ul>
  </div>
  <div class="panel">
    <h3>Ranking de Produtividade</h3>
    <canvas id="chartProd" class="chart"></canvas>
  </div>
</div>
<script>
const prodCtx=document.getElementById('chartProd');
new Chart(prodCtx,{type:'bar',data:{labels:[<?php foreach($mechanics as $i=>$m){echo ($i? ',':'')."'".$m['nome']."'";} ?>],datasets:[{label:'Média de horas para finalizar',data:[<?php foreach($mechanics as $i=>$m){echo ($i? ',':'').(isset($m['avg_hours'])?$m['avg_hours']:0); } ?>],backgroundColor:'#34d399'}]},options:{plugins:{legend:{labels:{color:'#cfd3da'}}},scales:{x:{ticks:{color:'#cfd3da'}},y:{ticks:{color:'#cfd3da'}}}}});
</script>
<?php include __DIR__.'/includes/footer.php'; ?>
