<?php include __DIR__.'/includes/header.php'; include __DIR__.'/data/mock.php'; $role = isset($_SESSION['user_role'])?$_SESSION['user_role']:''; $userName = isset($_SESSION['user_name'])?$_SESSION['user_name']:''; $userEmail = isset($_SESSION['user_email'])?$_SESSION['user_email']:''; if(!$userName && $userEmail){ $userName = ucfirst(strtok($userEmail,'@')); $_SESSION['user_name']=$userName; } ?>
<?php
function barracao_get_plate_from_veiculo($v){
  if(!$v) return '';
  if(preg_match('/[A-Z]{3}-\\d{4}/', $v, $m)) return $m[0];
  return '';
}
function barracao_guess_brand($v){
  if(!$v) return '';
  $parts=preg_split('/\s+/', trim($v));
  return $parts ? $parts[0] : '';
}
function barracao_guess_model($v){
  if(!$v) return '';
  $plate=barracao_get_plate_from_veiculo($v);
  $s=str_replace($plate,'',trim($v));
  $parts=preg_split('/\s+/', $s);
  if(!$parts || count($parts)<2) return '';
  array_shift($parts);
  return trim(implode(' ',$parts));
}
function barracao_priority_class($p){
  $s=strtolower(trim((string)$p));
  $s=strtr($s,['á'=>'a','à'=>'a','ã'=>'a','â'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ú'=>'u','ü'=>'u','ç'=>'c']);
  if($s==='alta') return 'alta';
  if($s==='media') return 'media';
  if($s==='baixa') return 'baixa';
  return '';
}
?>
<?php
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='save_vehicle' && $role!=='admin'){
  try{
    $pdo=barracao_db();
    $dbName=getenv('BARRACAO_DB_NAME')?:'barracao';
    $stmt=$pdo->prepare('SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME="vehicles" AND COLUMN_NAME="fuel"');
    $stmt->execute([$dbName]); $exists=$stmt->fetchColumn();
    if(!$exists){ $pdo->exec('ALTER TABLE vehicles ADD COLUMN fuel VARCHAR(40) NULL'); }
    $vid=isset($_POST['vehicle_id'])?intval($_POST['vehicle_id']):0;
    $brand=isset($_POST['brand'])?trim($_POST['brand']):null;
    $model=isset($_POST['model'])?trim($_POST['model']):null;
    $fuel=isset($_POST['fuel'])?trim($_POST['fuel']):null;
    $year=isset($_POST['year'])?intval($_POST['year']):null;
    if($vid>0){
      $u=$pdo->prepare('UPDATE vehicles SET brand=?, model=?, year=?, fuel=? WHERE id=?');
      $u->execute([$brand?:null,$model?:null,($year?:null),$fuel?:null,$vid]);
    }
  }catch(Throwable $e){}
  header('Location: /dashboard barracão/os.php?id='.intval(isset($_POST['id'])?$_POST['id']:0));
  exit;
}
?>
<?php
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='assign_self'){
  $idAssign = isset($_POST['os_id']) ? intval($_POST['os_id']) : 0;
  try{
    $pdo=barracao_db();
    $dbName=getenv('BARRACAO_DB_NAME')?:'barracao';
    $pdo->exec("CREATE TABLE IF NOT EXISTS mechanics (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, specialty VARCHAR(120), photo_url VARCHAR(255), active TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS work_order_assignments (id INT AUTO_INCREMENT PRIMARY KEY, work_order_id INT NOT NULL, mechanic_id INT NOT NULL, assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    $nameLike = (isset($_SESSION['user_name']) && $_SESSION['user_name']) ? $_SESSION['user_name'] : ($userEmail ? ucfirst(strtok($userEmail,'@')) : '');
    $m=$pdo->prepare('SELECT id FROM mechanics WHERE name LIKE ? LIMIT 1');
    $m->execute([$nameLike?:'%']); $mr=$m->fetch();
    $mechId = $mr ? (int)$mr['id'] : 0;
    if($mechId===0 && $nameLike){
      $insM=$pdo->prepare('INSERT INTO mechanics (name,specialty) VALUES (?,?)');
      $insM->execute([$nameLike,null]);
      $mechId=(int)$pdo->lastInsertId();
    }
    if($idAssign>0 && $mechId>0){
      $exists=$pdo->prepare('SELECT id FROM work_order_assignments WHERE work_order_id=? AND mechanic_id=? ORDER BY assigned_at DESC LIMIT 1');
      $exists->execute([$idAssign,$mechId]);
      $er=$exists->fetch();
      if(!$er){
        $ins=$pdo->prepare('INSERT INTO work_order_assignments (work_order_id, mechanic_id, assigned_at) VALUES (?,?,NOW())');
        $ins->execute([$idAssign,$mechId]);
      }
      $_SESSION['flash'] = 'O.S. #'.$idAssign.' assinada por '.$nameLike.'.';
    }
  }catch(Throwable $e){}
  header('Location: /dashboard barracão/os.php?id='.$idAssign);
  exit;
}
?>
<?php
$rows=[];
$mechId=null;
try{
  $pdo=barracao_db();
  if($role==='mecanico'){
    $nameLike = $userName ?: ($userEmail ? ucfirst(strtok($userEmail,'@')) : '');
    $m=$pdo->prepare('SELECT id FROM mechanics WHERE name LIKE ? LIMIT 1');
    $m->execute([$nameLike?:'%']);
    $mr=$m->fetch(); if($mr){ $mechId=(int)$mr['id']; }
  }
  if($role==='mecanico' && $mechId){
    $q=$pdo->prepare("SELECT wo.id, wo.status, wo.priority, wo.created_at, wo.due_date, v.plate, v.brand, v.model, v.year, v.fuel FROM work_orders wo INNER JOIN work_order_assignments a ON a.work_order_id=wo.id INNER JOIN vehicles v ON v.id=wo.vehicle_id WHERE a.mechanic_id=? ORDER BY wo.created_at DESC");
    $q->execute([$mechId]); $rows=$q->fetchAll();
  }else{
    $q=$pdo->query("SELECT wo.id, wo.status, wo.priority, wo.created_at, wo.due_date, v.plate, v.brand, v.model, v.year, v.fuel FROM work_orders wo INNER JOIN vehicles v ON v.id=wo.vehicle_id ORDER BY wo.created_at DESC");
    $rows=$q->fetchAll();
  }
}catch(Throwable $e){
  foreach($osList as $o){
    if($role==='mecanico'){
      if(isset($o['responsavel']) && $o['responsavel'] && $userName && stripos($o['responsavel'],$userName)!==false){
        $rows[]=['id'=>$o['id'],'status'=>$o['status'],'priority'=>$o['prioridade'],'created_at'=>date('Y-m-d'),'due_date'=>$o['due'],'plate'=>barracao_get_plate_from_veiculo($o['veiculo']),'brand'=>barracao_guess_brand($o['veiculo']),'model'=>barracao_guess_model($o['veiculo']),'year'=>null,'fuel'=>null];
      }
    }else{
      $rows[]=['id'=>$o['id'],'status'=>$o['status'],'priority'=>$o['prioridade'],'created_at'=>date('Y-m-d'),'due_date'=>$o['due'],'plate'=>barracao_get_plate_from_veiculo($o['veiculo']),'brand'=>barracao_guess_brand($o['veiculo']),'model'=>barracao_guess_model($o['veiculo']),'year'=>null,'fuel'=>null];
    }
  }
}
?>
<?php if (!empty($_SESSION['flash'])) { ?><div class="row"><div class="panel"><div class="task"><div class="title"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div></div></div></div><?php } ?>
<div class="row">
  <div class="panel">
    <h2>Ordens de Serviço</h2>
    <?php if ($role==='gestor') { ?>
      <div class="actions"><a class="btn cta" href="/dashboard barracão/add_os.php">Adicionar O.S.</a></div>
    <?php } ?>
    <table class="table">
      <thead>
        <tr><th>#</th><th>Placa</th><th>Montadora</th><th>Modelo</th><th>Combustível</th><th>Ano</th><th>Status</th><th>Prioridade</th><th>Criado</th><th>Previsto</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach($rows as $r){ ?>
          <tr>
            <td><?php echo (int)$r['id']; ?></td>
            <td><?php echo htmlspecialchars($r['plate']?:'—'); ?></td>
            <td><?php echo htmlspecialchars(($r['brand']??'') ?: '—'); ?></td>
            <td><?php echo htmlspecialchars(($r['model']??'') ?: '—'); ?></td>
            <td><?php echo htmlspecialchars(($r['fuel']??'') ?: '—'); ?></td>
            <td><?php echo htmlspecialchars(($r['year']??'') ?: '—'); ?></td>
            <td><?php echo htmlspecialchars($r['status']); ?></td>
            <td><span class="pill prio <?php echo barracao_priority_class($r['priority']); ?>"><?php echo htmlspecialchars($r['priority']); ?></span></td>
            <td><?php echo htmlspecialchars(substr((string)$r['created_at'],0,10)); ?></td>
            <td><?php echo htmlspecialchars((string)$r['due_date']); ?></td>
            <td>
              <a class="btn" href="/dashboard barracão/os.php?id=<?php echo (int)$r['id']; ?>">Abrir</a>
              <?php if ($role!=='mecanico') { ?>
                <a class="btn" href="/dashboard barracão/edit_os.php?id=<?php echo (int)$r['id']; ?>">Editar</a>
              <?php } ?>
            </td>
          </tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : (isset($rows[0]['id'])?(int)$rows[0]['id']:0);
$os = null;
try{
  if(isset($pdo)){
    $d=$pdo->prepare("SELECT wo.id, wo.status, wo.priority, wo.reported_problem, wo.resolved_problem, v.id AS vehicle_id, v.plate, v.brand, v.model, v.year, v.fuel FROM work_orders wo INNER JOIN vehicles v ON v.id=wo.vehicle_id WHERE wo.id=?");
    $d->execute([$id]); $os=$d->fetch();
  }
}catch(Throwable $e){}
if(!$os){
  foreach($osList as $o){ if($o['id']===$id){ $os=['id'=>$o['id'],'status'=>$o['status'],'priority'=>$o['prioridade'],'reported_problem'=>$o['problema_relato'],'resolved_problem'=>$o['problema_resolvido'],'vehicle_id'=>0,'plate'=>barracao_get_plate_from_veiculo($o['veiculo']),'veiculo'=>$o['veiculo'],'brand'=>null,'model'=>null,'year'=>null,'fuel'=>null]; break; } }
}
if($os){
  $assignedMechName = null; $assignedMechId = null; $assignedToMe=false;
  try{
    if(isset($pdo)){
      $a=$pdo->prepare("SELECT a.mechanic_id, m.name 
                        FROM work_order_assignments a 
                        LEFT JOIN mechanics m ON m.id=a.mechanic_id 
                        WHERE a.work_order_id=? 
                        ORDER BY a.assigned_at DESC LIMIT 1");
      $a->execute([$os['id']]); $ar=$a->fetch();
      if($ar){ $assignedMechId=(int)$ar['mechanic_id']; $assignedMechName=$ar['name']; }
      if($mechId && $assignedMechId && $mechId===$assignedMechId){ $assignedToMe=true; }
    }
  }catch(Throwable $e){}
?>
<div class="row" style="margin-top:12px">
  <div class="panel">
    <h2>O.S. #<?php echo $os['id']; ?></h2>
    <div><?php echo htmlspecialchars(isset($os['veiculo'])?$os['veiculo']:$os['plate']); ?></div>
    <div>Status: <span id="statusValue"><?php echo $os['status']; ?></span> <span class="pill prio <?php echo barracao_priority_class($os['priority']); ?>"><?php echo $os['priority']; ?></span></div>
    <?php if($assignedMechName){ ?><div style="margin-top:4px"><strong>Responsável:</strong> <?php echo htmlspecialchars($assignedMechName); ?></div><?php } ?>
    <div style="margin-top:8px">
      <div>Montadora: <?php echo htmlspecialchars(($os['brand']??'') ?: barracao_guess_brand(isset($os['veiculo'])?$os['veiculo']:'')) ?: '—'; ?></div>
      <div>Modelo: <?php echo htmlspecialchars(($os['model']??'') ?: barracao_guess_model(isset($os['veiculo'])?$os['veiculo']:'')) ?: '—'; ?></div>
      <div>Combustível: <?php echo htmlspecialchars($os['fuel']??'—'); ?></div>
      <div>Ano: <?php echo htmlspecialchars($os['year']??'—'); ?></div>
    </div>
    <?php if ($role==='mecanico') { ?>
      <?php if(!$assignedToMe){ ?>
        <form class="form" method="post" style="margin-top:8px">
          <input type="hidden" name="action" value="assign_self">
          <input type="hidden" name="os_id" value="<?php echo (int)$os['id']; ?>">
          <div class="actions">
            <button class="btn cta" type="submit">Assinar esta O.S.</button>
          </div>
        </form>
      <?php } else { ?>
        <div class="timer" style="margin-top:8px">
          <span data-timer-display="<?php echo $os['id']; ?>">00:00:00</span>
          <button class="btn" data-action="play-timer" data-os-id="<?php echo $os['id']; ?>">Play</button>
          <button class="btn" data-action="pause-timer" data-os-id="<?php echo $os['id']; ?>">Pause</button>
        </div>
      <?php } ?>
    <?php } ?>
  </div>
  <div class="panel">
    <h3>Diagnóstico</h3>
    <form class="form">
      <label>Problema Relatado</label>
      <textarea rows="3" <?php echo $role==='admin'?'readonly':''; ?>><?php echo htmlspecialchars($os['reported_problem']??''); ?></textarea>
      <label>Problema Resolvido</label>
      <textarea rows="3" <?php echo $role==='admin'?'readonly':''; ?>><?php echo htmlspecialchars($os['resolved_problem']??''); ?></textarea>
      <?php if ($role==='mecanico') { ?>
        <div class="actions">
          <button type="button" class="btn">Salvar</button>
        </div>
      <?php } ?>
    </form>
  </div>
</div>
<?php } ?>
<?php include __DIR__.'/includes/footer.php'; ?>
