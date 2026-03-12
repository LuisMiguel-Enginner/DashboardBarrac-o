<?php $requiresAuth=true; include __DIR__.'/includes/header.php'; $role = isset($_SESSION['user_role'])?$_SESSION['user_role']:''; if($role==='mecanico'){ header('Location: /dashboard barracão/os.php'); exit; } ?>
<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$msg = '';
try{
  $pdo=barracao_db();
  if($_SERVER['REQUEST_METHOD']==='POST'){
    $action=isset($_POST['action'])?$_POST['action']:'';
    if($action==='update'){
      $status=isset($_POST['status'])?$_POST['status']:'Aguardando';
      $priority=isset($_POST['priority'])?$_POST['priority']:'Média';
      $due=isset($_POST['due_date'])?$_POST['due_date']:null;
      $reported=isset($_POST['reported_problem'])?trim($_POST['reported_problem']):null;
      $resolved=isset($_POST['resolved_problem'])?trim($_POST['resolved_problem']):null;
      if(!in_array($status,['Aguardando','Em Execução','Teste de Rua','Finalizado'])){ $status='Aguardando'; }
      if(!in_array($priority,['Baixa','Média','Alta'])){ $priority='Média'; }
      try{
        $dbName = getenv('BARRACAO_DB_NAME') ?: 'barracao';
        foreach(['started_at','test_started_at','finalized_at'] as $col){
          $chk=$pdo->prepare('SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME="work_orders" AND COLUMN_NAME=?');
          $chk->execute([$dbName,$col]);
          if(!(int)$chk->fetchColumn()){
            $pdo->exec('ALTER TABLE work_orders ADD COLUMN '.$col.' DATETIME NULL');
          }
        }
      }catch(Throwable $_e){}
      $cur=$pdo->prepare('SELECT status, started_at, test_started_at, finalized_at FROM work_orders WHERE id=?'); $cur->execute([$id]); $row=$cur->fetch();
      if($status==='Em Execução'){
        $u=$pdo->prepare('UPDATE work_orders SET status=?, priority=?, due_date=?, reported_problem=?, resolved_problem=?, started_at=NOW() WHERE id=?');
        $u->execute([$status,$priority,$due?:null,$reported?:null,$resolved?:null,$id]);
      }elseif($status==='Teste de Rua'){
        $u=$pdo->prepare('UPDATE work_orders SET status=?, priority=?, due_date=?, reported_problem=?, resolved_problem=?, test_started_at=NOW(), started_at=COALESCE(started_at, NOW()) WHERE id=?');
        $u->execute([$status,$priority,$due?:null,$reported?:null,$resolved?:null,$id]);
      }elseif($status==='Finalizado'){
        $u=$pdo->prepare('UPDATE work_orders SET status=?, priority=?, due_date=?, reported_problem=?, resolved_problem=?, finalized_at=COALESCE(finalized_at, NOW()) WHERE id=?');
        $u->execute([$status,$priority,$due?:null,$reported?:null,$resolved?:null,$id]);
      }else{
        $u=$pdo->prepare('UPDATE work_orders SET status=?, priority=?, due_date=?, reported_problem=?, resolved_problem=? WHERE id=?');
        $u->execute([$status,$priority,$due?:null,$reported?:null,$resolved?:null,$id]);
      }
      $msg='Alterações salvas';
    }elseif($action==='delete'){
      $d=$pdo->prepare('DELETE FROM work_orders WHERE id=?');
      $d->execute([$id]);
      header('Location: /dashboard barracão/os.php'); exit;
    }
  }
  $q=$pdo->prepare('SELECT id,status,priority,reported_problem,resolved_problem,estimated_value,due_date FROM work_orders WHERE id=?');
  $q->execute([$id]); $os=$q->fetch();
}catch(Throwable $e){ $os=null; }
?>
<div class="row center">
  <div class="panel narrow">
    <h3>Editar O.S. #<?php echo (int)$id; ?></h3>
    <?php if($msg){ ?><div class="task"><div class="title"><span class="pill ok">Sucesso</span> <?php echo htmlspecialchars($msg); ?></div></div><?php } ?>
    <?php if($os){ ?>
      <form id="updateForm" class="form compact" method="post">
        <input type="hidden" name="action" value="update">
        <label>Status</label>
        <?php $st=$os['status']; ?>
        <select name="status">
          <option <?php echo $st==='Aguardando'?'selected':''; ?>>Aguardando</option>
          <option <?php echo $st==='Em Execução'?'selected':''; ?>>Em Execução</option>
          <option <?php echo $st==='Teste de Rua'?'selected':''; ?>>Teste de Rua</option>
          <option <?php echo $st==='Finalizado'?'selected':''; ?>>Finalizado</option>
        </select>
        <label>Prioridade</label>
        <?php $pr=$os['priority']; ?>
        <select name="priority">
          <option <?php echo $pr==='Baixa'?'selected':''; ?>>Baixa</option>
          <option <?php echo $pr==='Média'?'selected':''; ?>>Média</option>
          <option <?php echo $pr==='Alta'?'selected':''; ?>>Alta</option>
        </select>
        <label>Previsto</label>
        <input type="date" name="due_date" value="<?php echo htmlspecialchars((string)$os['due_date']); ?>">
        <label>Problema relatado</label>
        <textarea name="reported_problem" rows="3"><?php echo htmlspecialchars((string)$os['reported_problem']); ?></textarea>
        <label>Problema resolvido</label>
        <textarea name="resolved_problem" rows="3"><?php echo htmlspecialchars((string)$os['resolved_problem']); ?></textarea>
      </form>
      <div class="actions center">
        <button class="btn cta" type="submit" form="updateForm">Salvar</button>
        <a class="btn" href="/dashboard barracão/os.php?id=<?php echo (int)$id; ?>">Voltar</a>
        <button type="button" id="deleteTrigger" class="btn" style="background:linear-gradient(135deg,#3b1a1a,#6b2b2b)">Excluir</button>
      </div>
      <form id="deleteForm" method="post" style="display:none">
        <input type="hidden" name="action" value="delete">
      </form>
      <div id="confirmModal" class="modal" hidden>
        <div class="box">
          <h3>Confirmar exclusão</h3>
          <p>Tem certeza que deseja excluir esta O.S. #<?php echo (int)$id; ?>?</p>
          <div class="actions center">
            <button id="cancelDelete" class="btn alt">Cancelar</button>
            <button id="confirmDelete" class="btn danger">Excluir</button>
          </div>
        </div>
      </div>
      <script>
        (function(){
          var trigger=document.getElementById('deleteTrigger');
          var modal=document.getElementById('confirmModal');
          var box=modal?modal.querySelector('.box'):null;
          var confirmBtn=document.getElementById('confirmDelete');
          var cancelBtn=document.getElementById('cancelDelete');
          var form=document.getElementById('deleteForm');
          function open(){
            modal.hidden=false;
            document.body.style.overflow='hidden';
          }
          function close(){ modal.hidden=true; document.body.style.overflow=''; }
          if(trigger){ trigger.addEventListener('click',function(e){ e.preventDefault(); open(); }); }
          if(cancelBtn){ cancelBtn.addEventListener('click',function(){ close(); }); }
          if(confirmBtn){ confirmBtn.addEventListener('click',function(){ form.submit(); }); }
          document.addEventListener('keydown',function(e){ if(e.key==='Escape'){ close(); } });
          document.addEventListener('click',function(e){ if(modal.hidden) return; if(e.target===modal){ close(); } }, true);
        })();
      </script>
    <?php } else { ?>
      <div class="task"><div class="title"><span class="pill err">Erro</span> O.S. não encontrada</div></div>
    <?php } ?>
  </div>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
