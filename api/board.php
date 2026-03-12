<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/db.php';
try {
  $pdo = barracao_db();
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'DB indisponível']);
  exit;
}
$data = ['ok'=>true,'columns'=>['Aguardando'=>[],'Em Execução'=>[],'Teste de Rua'=>[],'Finalizado'=>[]],'counts'=>['abertas'=>0,'patio'=>0],'alerts'=>[]];
try {
  $q=$pdo->query("SELECT wo.id, wo.status, wo.priority, wo.due_date, v.plate, v.brand, v.model, m.name AS mechanic
                  FROM work_orders wo
                  LEFT JOIN work_order_assignments a 
                    ON a.work_order_id=wo.id 
                    AND a.assigned_at=(SELECT MAX(assigned_at) FROM work_order_assignments WHERE work_order_id=wo.id)
                  LEFT JOIN mechanics m ON m.id=a.mechanic_id
                  INNER JOIN vehicles v ON v.id=wo.vehicle_id
                  ORDER BY wo.created_at DESC");
  $rows=$q->fetchAll();
  foreach($rows as $r){
    $item=[
      'id'=>(int)$r['id'],
      'title'=>($r['plate']?:'—'),
      'brand'=>($r['brand']?:'—'),
      'priority'=>($r['priority']?:''),
      'mechanic'=>($r['mechanic']?:'Sem responsável'),
      'status'=>$r['status']
    ];
    $data['columns'][$r['status']][]=$item;
  }
  $s=$pdo->query("SELECT SUM(status<>'Finalizado') AS abertas, SUM(status IN ('Aguardando','Em Execução','Teste de Rua')) AS patio FROM work_orders");
  $c=$s->fetch();
  $data['counts']['abertas']=(int)$c['abertas'];
  $data['counts']['patio']=(int)$c['patio'];
  $al=$pdo->query("SELECT wo.priority, wo.status, wo.due_date, v.plate, v.brand, v.model 
                   FROM work_orders wo 
                   INNER JOIN vehicles v ON v.id=wo.vehicle_id 
                   WHERE wo.status IN ('Aguardando','Em Execução','Teste de Rua')");
  foreach($al->fetchAll() as $r){
    $over = (!empty($r['due_date']) && strtotime($r['due_date'])<time());
    if(($r['priority']==='Alta') || $over){
      $data['alerts'][]=[
        'plate'=>$r['plate']?:'—',
        'priority'=>$r['priority']?:'',
        'overdue'=>$over?1:0
      ];
    }
  }
} catch (Throwable $e) {}
echo json_encode($data);
