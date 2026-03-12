<?php $requiresAuth=true; include __DIR__.'/includes/header.php'; $role = isset($_SESSION['user_role'])?$_SESSION['user_role']:''; if($role!=='gestor'){ header('Location: /dashboard barracão/index.php'); exit; } ?>
<?php
if($_SERVER['REQUEST_METHOD']==='POST'){
  require_once __DIR__.'/includes/db.php';
  $cliente=isset($_POST['cliente'])?trim($_POST['cliente']):'';
  $email=isset($_POST['email'])?trim($_POST['email']):'';
  $telefone=isset($_POST['telefone'])?trim($_POST['telefone']):'';
  $placa=isset($_POST['placa'])?trim($_POST['placa']):'';
  $marca=isset($_POST['marca'])?trim($_POST['marca']):'';
  $modelo=isset($_POST['modelo'])?trim($_POST['modelo']):'';
  $ano=isset($_POST['ano'])?intval($_POST['ano']):null;
  $servIdStr=isset($_POST['service_type_id'])?$_POST['service_type_id']:'';
  $servId=$servIdStr!==''?intval($servIdStr):null;
  $servico=isset($_POST['servico'])?trim($_POST['servico']):'';
  $prioridade=isset($_POST['prioridade'])?$_POST['prioridade']:'Média';
  $due=isset($_POST['due_date'])?$_POST['due_date']:null;
  $problema=isset($_POST['reported_problem'])?trim($_POST['reported_problem']):'';
  $combustivel=isset($_POST['fuel'])?trim($_POST['fuel']):'';
  $segmento=isset($_POST['segmento'])?trim($_POST['segmento']):'';
  $segments=['Leves','Pesados','Agricola','Florestal','Construção'];
  if(!$cliente||!$email||!$telefone||!$marca||!$modelo||!$ano||(!$servId && !$servico)||!$prioridade||!$due||!$problema||!$combustivel||!$segmento){
    header('Location: /dashboard barracão/add_os.php?erro=Preencha todos os campos obrigatórios'); exit;
  }
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)){
    header('Location: /dashboard barracão/add_os.php?erro=E-mail inválido'); exit;
  }
  $telDigits=preg_replace('/\D+/','',$telefone);
  if(strlen($telDigits)!==10 && strlen($telDigits)!==11){
    header('Location: /dashboard barracão/add_os.php?erro=Telefone inválido (use 10 ou 11 dígitos)'); exit;
  }
  $placa=strtoupper($placa);
  if(in_array($segmento,['Leves','Pesados'])){
    $isOld = preg_match('/^[A-Z]{3}-\d{4}$/',$placa);
    $isNew = preg_match('/^[A-Z]{3}\d[A-Z]\d{2}$/',$placa);
    if(!$isOld && !$isNew){
      header('Location: /dashboard barracão/add_os.php?erro=Placa deve ser ABC-1234 ou ABC1D23'); exit;
    }
  }else{
    if($placa!==''){
      header('Location: /dashboard barracão/add_os.php?erro=Placa inválida para este segmento'); exit;
    }
  }
  $y=(int)date('Y'); if($ano<1950||$ano>$y+1){
    header('Location: /dashboard barracão/add_os.php?erro=Ano do veículo inválido'); exit;
  }
  if(!in_array($prioridade,['Baixa','Média','Alta'])){
    header('Location: /dashboard barracão/add_os.php?erro=Prioridade inválida'); exit;
  }
  $dObj=DateTime::createFromFormat('Y-m-d',$due);
  if(!$dObj){
    header('Location: /dashboard barracão/add_os.php?erro=Data prevista inválida'); exit;
  }
  if(!in_array($segmento,$segments)){
    header('Location: /dashboard barracão/add_os.php?erro=Segmento do veículo inválido'); exit;
  }
  try{
    $pdo=barracao_db();
    $pdo->beginTransaction();
    $stmtC=$pdo->prepare('INSERT INTO customers (name,phone,email) VALUES (?,?,?)');
    $stmtC->execute([$cliente?:'Cliente', $telDigits?:null, $email?:null]);
    $cid=(int)$pdo->lastInsertId();
    $stmtV=$pdo->prepare('INSERT INTO vehicles (customer_id,plate,brand,model,year,vin,qr_token) VALUES (?,?,?,?,?,?,?)');
    $stmtV->execute([$cid,$placa?:'PLACA', $marca?:null, $modelo?:null, $ano?:null, null, null]);
    $vid=(int)$pdo->lastInsertId();
    if($combustivel){
      $dbName=getenv('BARRACAO_DB_NAME')?:'barracao';
      $stmt=$pdo->prepare('SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME="vehicles" AND COLUMN_NAME="fuel"');
      $stmt->execute([$dbName]); $exists=$stmt->fetchColumn();
      if(!$exists){ $pdo->exec('ALTER TABLE vehicles ADD COLUMN fuel VARCHAR(40) NULL'); }
      $pdo->prepare('UPDATE vehicles SET fuel=? WHERE id=?')->execute([$combustivel,$vid]);
    }
    $dbName=getenv('BARRACAO_DB_NAME')?:'barracao';
    $stSeg=$pdo->prepare('SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME="vehicles" AND COLUMN_NAME="segment"');
    $stSeg->execute([$dbName]); $segExists=$stSeg->fetchColumn();
    if(!$segExists){ $pdo->exec('ALTER TABLE vehicles ADD COLUMN segment VARCHAR(40) NULL'); }
    $pdo->prepare('UPDATE vehicles SET segment=? WHERE id=?')->execute([$segmento,$vid]);
    if(!$servId && $servico){
      $s=$pdo->prepare('SELECT id FROM service_types WHERE name=?'); $s->execute([$servico]); $r=$s->fetch();
      if($r){ $servId=(int)$r['id']; }
      else{ $i=$pdo->prepare('INSERT INTO service_types (name) VALUES (?)'); $i->execute([$servico]); $servId=(int)$pdo->lastInsertId(); }
    }
    $stmtO=$pdo->prepare('INSERT INTO work_orders (customer_id,vehicle_id,service_type_id,status,priority,reported_problem,resolved_problem,estimated_value,due_date) VALUES (?,?,?,?,?,?,?,?,?)');
    $stmtO->execute([$cid,$vid,$servId?:null,'Aguardando',$prioridade,$problema,null,0.0,$due?:null]);
    $oid=(int)$pdo->lastInsertId();
    $pdo->commit();
    header('Location: /dashboard barracão/os.php?id='.$oid);
    exit;
  }catch(Throwable $e){
    if(isset($pdo) && method_exists($pdo,'inTransaction') && $pdo->inTransaction()){ $pdo->rollBack(); }
    header('Location: /dashboard barracão/add_os.php?erro=Erro ao criar O.S.');
    exit;
  }
}
?>
<div class="row center">
  <div class="panel narrow">
    <h3>Adicionar O.S.</h3>
    <?php if (!empty($_GET['erro'])) { ?><div id="globalError" class="task"><div class="title"><?php echo htmlspecialchars($_GET['erro']); ?></div></div><?php } ?>
    <form class="form compact" id="formAddOS" method="post">
      <label>Cliente</label>
      <input type="text" name="cliente" placeholder="Nome do cliente" required>
      <label>E-mail</label>
      <input type="email" name="email" placeholder="email@cliente" required>
      <div class="input-status"><span id="emailStatus" class="pill err" hidden>E-mail inválido</span></div>
      <label>Telefone</label>
      <input type="text" name="telefone" placeholder="(00) 00000-0000" maxlength="15" inputmode="numeric" required>
      <div class="input-status"><span id="phoneStatus" class="pill err" hidden>Telefone inválido</span></div>
      <label>Segmento do veículo</label>
      <select name="segmento" required>
        <option>Leves</option>
        <option>Pesados</option>
        <option>Agricola</option>
        <option>Florestal</option>
        <option>Construção</option>
      </select>
      <label>Placa</label>
      <input type="text" name="placa" placeholder="ABC-1234 ou ABC1D23" style="text-transform:uppercase" pattern="([A-Z]{3}-[0-9]{4}|[A-Z]{3}[0-9][A-Z][0-9]{2})" required>
      <div class="input-status"><span id="placaStatus" class="pill err" hidden>Placa inválida para este segmento</span></div>
      <div class="input-status"><span id="placaFormatStatus" class="pill err" hidden>Formato de placa inválido (ABC-1234)</span></div>
      <div class="grid" style="grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-top:8px">
        <input type="text" name="marca" placeholder="Marca" required>
        <input type="text" name="modelo" placeholder="Modelo" required>
        <input type="text" name="fuel" placeholder="Combustível" required>
        <input type="number" name="ano" placeholder="Ano" min="1950" max="<?php echo date('Y')+1; ?>" required>
      </div>
      <div class="grid" style="grid-template-columns:2fr 1fr 1fr;gap:8px;margin-top:8px">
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
        <div style="grid-column:1 / -1">
          <label>Tipo de serviço</label>
          <select name="service_type_id" required style="width:100%">
            <option value="">Selecione...</option>
            <?php foreach($servicos as $s){ ?><option value="<?php echo (int)$s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option><?php } ?>
          </select>
        </div>
        <div>
          <label>Tipo de problemas</label>
          <input type="text" name="servico" placeholder="Ex.: Troca de pneus">
        </div>
        <div>
          <label>Prioridade</label>
          <select name="prioridade" required>
            <option>Média</option>
            <option>Baixa</option>
            <option>Alta</option>
          </select>
        </div>
        <div>
          <label>Previsto</label>
          <input type="date" name="due_date" required>
        </div>
      </div>
      <label>Problema relatado</label>
      <textarea name="reported_problem" rows="3" placeholder="Descrição do problema" required></textarea>
      <div class="actions">
        <button class="btn cta" type="submit">Criar O.S.</button>
        <a class="btn" href="/dashboard barracão/os.php">Voltar</a>
      </div>
    </form>
  </div>
 </div>
<script>
(function(){
  var tel=document.querySelector('input[name="telefone"]');
  var plate=document.querySelector('input[name="placa"]');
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
