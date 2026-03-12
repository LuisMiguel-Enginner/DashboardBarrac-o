<?php include __DIR__.'/includes/header.php'; $role = isset($_SESSION['user_role'])?$_SESSION['user_role']:''; ?>
<?php
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='create_schedule'){
  $errors=[];
  $dia=trim($_POST['day']??'');
  $hora=trim($_POST['time']??'');
  $nome=trim($_POST['customer_name']??'');
  $foneRaw=$_POST['customer_phone']??'';
  $fone=preg_replace('/\D+/','',$foneRaw);
  $email=trim($_POST['customer_email']??'');
  $placa=strtoupper(trim($_POST['plate']??''));
  $marca=trim($_POST['brand']??'');
  $modelo=trim($_POST['model']??'');
  $yearStr=$_POST['year']??'';
  $servIdStr=$_POST['service_type_id']??'';
  $servNome=trim($_POST['service_type_name']??'');
  $prior=trim($_POST['priority']??'Média');
  $confSel=trim($_POST['confirmed_status']??'');
  if($dia==='') $errors[]='Dia é obrigatório';
  if($hora==='') $errors[]='Hora é obrigatória';
  if($nome==='') $errors[]='Nome do cliente é obrigatório';
  if(!$fone || strlen($fone)<10 || strlen($fone)>11) $errors[]='Telefone deve ter 10 ou 11 dígitos';
  if(!$email || !filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='E-mail inválido';
  if(!preg_match('/^(?:[A-Z]{3}-\d{4}|[A-Z]{3}\d[A-Z]\d{2})$/',$placa)) $errors[]='Placa inválida (ABC-1234 ou ABC1D23)';
  if($marca==='') $errors[]='Montadora é obrigatória';
  if($modelo==='') $errors[]='Modelo é obrigatório';
  if($yearStr==='') $errors[]='Ano é obrigatório';
  $ano = $yearStr!=='' ? intval($yearStr) : null;
  if($yearStr!=='' && ($ano<1900 || $ano>2099)) $errors[]='Ano deve estar entre 1900 e 2099';
  if(!in_array($prior,['Baixa','Média','Alta'])) $errors[]='Prioridade inválida';
  if(!in_array($confSel,['0','1'])) $errors[]='Confirmação é obrigatória';
  $servId = $servIdStr!=='' ? intval($servIdStr) : null;
  if(!$servId && $servNome==='') $errors[]='Tipo de serviço é obrigatório';
  if(count($errors)>0){
    $err=implode('<br>', $errors);
  }else{
    try{
      $pdo=barracao_db();
      $cid=null;
      $s=$pdo->prepare('SELECT id FROM customers WHERE email=?'); $s->execute([$email]); $r=$s->fetch(); if($r) $cid=(int)$r['id'];
      if(!$cid){
        $s=$pdo->prepare('SELECT id FROM customers WHERE phone=?'); $s->execute([$fone]); $r=$s->fetch(); if($r) $cid=(int)$r['id'];
      }
      if(!$cid){
        $s=$pdo->prepare('SELECT id FROM customers WHERE name LIKE ? LIMIT 1'); $s->execute([$nome]); $r=$s->fetch(); if($r) $cid=(int)$r['id'];
      }
      if(!$cid){
        $i=$pdo->prepare('INSERT INTO customers (name,phone,email) VALUES (?,?,?)');
        $i->execute([$nome, $fone, $email]);
        $cid=(int)$pdo->lastInsertId();
      }
      $vid=null;
      $s=$pdo->prepare('SELECT id FROM vehicles WHERE plate=?'); $s->execute([$placa]); $r=$s->fetch(); if($r) $vid=(int)$r['id'];
      if(!$vid){
        $i=$pdo->prepare('INSERT INTO vehicles (customer_id,plate,brand,model,year,vin,qr_token) VALUES (?,?,?,?,?,?,?)');
        $i->execute([$cid,$placa,$marca,$modelo,$ano, null, null]);
        $vid=(int)$pdo->lastInsertId();
      }
      if(!$servId && $servNome!==''){
        $s=$pdo->prepare('SELECT id FROM service_types WHERE name=?'); $s->execute([$servNome]); $r=$s->fetch();
        if($r){ $servId=(int)$r['id']; }
        else{ $i=$pdo->prepare('INSERT INTO service_types (name) VALUES (?)'); $i->execute([$servNome]); $servId=(int)$pdo->lastInsertId(); }
      }
      $conf = $confSel==='1' ? 1 : 0;
      $ins=$pdo->prepare('INSERT INTO schedule_slots (day,time,customer_id,vehicle_id,service_type_id,priority,confirmed) VALUES (?,?,?,?,?,?,?)');
      $ins->execute([$dia,$hora,$cid,$vid,$servId?:null,$prior,$conf]);
    header('Location: /dashboard barracão/schedule.php?dia='.$dia.'&ok=1');
      exit;
    }catch(Throwable $e){
      $err=$e->getMessage();
    }
  }
}
?>
<?php $dia = isset($_GET['dia']) ? $_GET['dia'] : date('Y-m-d'); ?>
<div class="row">
  <div class="panel">
    <h3>Novo Agendamento</h3>
    <?php if(isset($err)){ ?><div class="alert err"><?php echo htmlspecialchars($err); ?></div><?php } ?>
    <form class="form" method="post">
      <input type="hidden" name="action" value="create_schedule">
      <label>Dia</label>
      <input type="date" name="day" value="<?php echo htmlspecialchars($dia); ?>" required>
      <label>Hora</label>
      <input type="time" name="time" value="09:00" required>
      <h4>Cliente</h4>
      <label>Nome</label>
      <input type="text" name="customer_name" placeholder="Nome do cliente" required value="<?php echo htmlspecialchars($_POST['customer_name']??''); ?>">
      <label>Telefone</label>
      <input type="tel" name="customer_phone" placeholder="(00) 00000-0000" inputmode="numeric" required value="<?php echo htmlspecialchars($_POST['customer_phone']??''); ?>">
      <label>E-mail</label>
      <input type="email" name="customer_email" placeholder="email@exemplo.com" required value="<?php echo htmlspecialchars($_POST['customer_email']??''); ?>">
      <h4>Veículo</h4>
      <label>Placa</label>
      <input type="text" name="plate" placeholder="ABC-1234 ou ABC1D23" pattern="^(?:[A-Z]{3}-\d{4}|[A-Z]{3}\d[A-Z]\d{2})$" title="ABC-1234 ou ABC1D23" required value="<?php echo htmlspecialchars($_POST['plate']??''); ?>">
      <label>Montadora</label>
      <input type="text" name="brand" placeholder="Marca" required value="<?php echo htmlspecialchars($_POST['brand']??''); ?>">
      <label>Modelo</label>
      <input type="text" name="model" placeholder="Modelo" required value="<?php echo htmlspecialchars($_POST['model']??''); ?>">
      <label>Ano</label>
      <input type="number" name="year" min="1900" max="2099" step="1" required value="<?php echo htmlspecialchars($_POST['year']??''); ?>">
      <h4>Serviço</h4>
      <?php
        $servicos=[];
        try{ 
          $pdo=barracao_db(); 
          $defaults=[
            'Sistema de Propulsão (Motor)',
            'Sistema de Alimentação / Injeção de Combustível',
            'Sistema de Transmissão',
            'Sistema de Freios',
            'Sistema de Direção',
            'Sistema de Suspensão',
            'Sistema Elétrico',
            'Sistema Eletrônico Embarcado',
            'Sistema de Arrefecimento',
            'Sistema de Escape / Pós-tratamento',
            'Sistema de Combustível (Armazenamento e Abastecimento)',
            'Sistema Pneumático (principalmente em veículos pesados)',
            'Sistema de Climatização',
            'Sistema de Segurança',
            'Sistema de Comunicação / Rede CAN'
          ];
          foreach($defaults as $nm){
            $ck=$pdo->prepare('SELECT id FROM service_types WHERE name=?'); $ck->execute([$nm]);
            if(!$ck->fetch()){
              $ins=$pdo->prepare('INSERT INTO service_types (name) VALUES (?)'); $ins->execute([$nm]);
            }
          }
          $placeholders = implode(',', array_fill(0, count($defaults), '?'));
          $stmtList = $pdo->prepare("SELECT id,name FROM service_types WHERE name IN ($placeholders) ORDER BY name");
          $stmtList->execute($defaults);
          $servicos = $stmtList->fetchAll(); 
        }catch(Throwable $e){}
      ?>
      <label>Tipo de serviço</label>
      <?php $selServ = isset($_POST['service_type_id']) ? intval($_POST['service_type_id']) : 0; ?>
      <select name="service_type_id">
        <option value="">Selecione...</option>
        <?php foreach($servicos as $s){ ?><option value="<?php echo (int)$s['id']; ?>" <?php echo $selServ===(int)$s['id']?'selected':''; ?>><?php echo htmlspecialchars($s['name']); ?></option><?php } ?>
      </select>
      <label>Tipo de problemas</label>
      <input type="text" name="service_type_name" placeholder="Ex.: Troca de pneus" value="<?php echo htmlspecialchars($_POST['service_type_name']??''); ?>">
      <label>Prioridade</label>
      <?php $selPri = isset($_POST['priority']) ? $_POST['priority'] : 'Média'; ?>
      <select name="priority" required>
        <option <?php echo $selPri==='Baixa'?'selected':''; ?>>Baixa</option>
        <option <?php echo $selPri==='Média'?'selected':''; ?>>Média</option>
        <option <?php echo $selPri==='Alta'?'selected':''; ?>>Alta</option>
      </select>
      <label>Confirmação</label>
      <?php $selConf = isset($_POST['confirmed_status']) ? $_POST['confirmed_status'] : ''; ?>
      <select name="confirmed_status" required>
        <option value="">Selecione...</option>
        <option value="1" <?php echo $selConf==='1'?'selected':''; ?>>Confirmado</option>
        <option value="0" <?php echo $selConf==='0'?'selected':''; ?>>Reserva Pendente</option>
      </select>
      <div class="actions">
        <button class="btn cta">Salvar</button>
        <a class="btn" href="/dashboard barracão/schedule.php?dia=<?php echo urlencode($dia); ?>">Cancelar</a>
      </div>
    </form>
  </div>
  <div class="panel">
    <h3>Dicas</h3>
    <ul class="list">
      <li><div class="task"><div class="title">Se o cliente existir, será reutilizado</div></div></li>
      <li><div class="task"><div class="title">Placa identifica o veículo</div></div></li>
      <li><div class="task"><div class="title">Você pode criar um novo tipo de serviço</div></div></li>
    </ul>
  </div>
  </div>
<script>
(function(){
  var tel=document.querySelector('input[name="customer_phone"]');
  var plate=document.querySelector('input[name="plate"]');
  function formatTel(v){
    v=String(v||'').replace(/\D+/g,'').slice(0,11);
    if(v.length<=10){ return v.replace(/(\d{2})(\d{4})(\d{0,4})/,'($1) $2-$3'); }
    return v.replace(/(\d{2})(\d{5})(\d{0,4})/,'($1) $2-$3');
  }
  function formatPlate(v){
    v=String(v||'').toUpperCase().replace(/[^A-Z0-9]/g,'');
    if(v.length>7) v=v.slice(0,7);
    if(/^[A-Z]{3}\d{4}$/.test(v)){ v=v.slice(0,3)+'-'+v.slice(3); }
    return v;
  }
  if(tel){
    function validateTel(){ 
      tel.value=formatTel(tel.value); 
      var digits=tel.value.replace(/\D+/g,'');
      if(digits.length===10 || digits.length===11){ tel.setCustomValidity(''); }
      else{ tel.setCustomValidity('Use 10 ou 11 dígitos'); }
    }
    tel.addEventListener('input',validateTel);
    tel.addEventListener('blur',validateTel);
  }
  if(plate){
    plate.addEventListener('input',function(){ plate.value=formatPlate(plate.value); });
    plate.addEventListener('blur',function(){ plate.value=formatPlate(plate.value); });
  }
})();
</script>
<?php include __DIR__.'/includes/footer.php'; ?>
