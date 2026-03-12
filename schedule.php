<?php include __DIR__.'/data/mock.php'; require_once __DIR__.'/includes/db.php'; $isAjax = isset($_GET['ajax']); $role = isset($_SESSION['user_role'])?$_SESSION['user_role']:''; if(!$isAjax){ include __DIR__.'/includes/header.php'; } ?>
<?php
$dia = isset($_GET['dia']) ? $_GET['dia'] : date('Y-m-d');
$modo = isset($_GET['modo']) ? $_GET['modo'] : 'todos';
$slots = [];
$canEdit = in_array(strtolower($role), ['supervisor','admin'], true);
// Atualização de agendamento (somente supervisor)
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='update_slot' && $canEdit){
  try{
    $pdo=barracao_db();
    $id = intval($_POST['id']??0);
    $d = $_POST['edit_dia']??'';
    $h = $_POST['edit_hora']??'';
    $p = $_POST['edit_prioridade']??'Média';
    $c = isset($_POST['edit_confirmado']) ? 1 : 0;
    if($id>0 && preg_match('/^\d{4}-\d{2}-\d{2}$/',$d) && preg_match('/^\d{2}:\d{2}$/',$h)){
      $st=$pdo->prepare("UPDATE schedule_slots SET day=?, time=?, priority=?, confirmed=? WHERE id=?");
      $st->execute([$d,$h,$p,$c,$id]);
      header("Location: /dashboard barracão/schedule.php?dia=".urlencode($dia)."&modo=".urlencode($modo)."&ok=1");
      exit;
    }
  }catch(Throwable $e){}
}
// Carrega slot para edição
$editId = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
$slotEdit = null;
if($canEdit && $editId>0){
  try{
    $pdo=barracao_db();
    $q=$pdo->prepare("SELECT id, day AS dia, DATE_FORMAT(time,'%H:%i') AS hora, priority AS prioridade, confirmed AS confirmado FROM schedule_slots WHERE id=?");
    $q->execute([$editId]); $slotEdit=$q->fetch(PDO::FETCH_ASSOC);
  }catch(Throwable $e){}
}
try{
  $pdo=barracao_db();
  $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  $sql="SELECT ss.id, ss.day AS dia, DATE_FORMAT(ss.time,'%H:%i') AS hora, COALESCE(c.name,'—') AS cliente, COALESCE(st.name,'—') AS servico, ss.priority AS prioridade, ss.confirmed AS confirmado
        FROM schedule_slots ss
        LEFT JOIN customers c ON c.id=ss.customer_id
        LEFT JOIN service_types st ON st.id=ss.service_type_id";
  if($modo==='dia'){ $sql.=" WHERE ss.day=?"; }
  $sql.=" ORDER BY ss.day ASC, ss.time ASC";
  $q=$pdo->prepare($sql);
  if($modo==='dia'){ $q->execute([$dia]); } else { $q->execute(); }
  $slots=$q->fetchAll(PDO::FETCH_ASSOC);
  if(!$slots || !count($slots)){
    $q2=$pdo->query("SELECT ss.id, ss.day AS dia, DATE_FORMAT(ss.time,'%H:%i') AS hora, '—' AS cliente, '—' AS servico, ss.priority AS prioridade, ss.confirmed AS confirmado FROM schedule_slots ss ORDER BY ss.day ASC, ss.time ASC");
    $slots=$q2 ? $q2->fetchAll(PDO::FETCH_ASSOC) : [];
  }
  if(!$slots || !count($slots)){ $slots=$scheduleSlots; }
  // Pré-carrega lista completa para render inicial das listas por período
  $qAll=$pdo->query("SELECT ss.day AS dia, DATE_FORMAT(ss.time,'%H:%i') AS hora, COALESCE(c.name,'—') AS cliente, COALESCE(st.name,'—') AS servico, ss.priority AS prioridade, ss.confirmed AS confirmado FROM schedule_slots ss LEFT JOIN customers c ON c.id=ss.customer_id LEFT JOIN service_types st ON st.id=ss.service_type_id ORDER BY ss.day ASC, ss.time ASC");
  $all=$qAll->fetchAll(PDO::FETCH_ASSOC);
  if(!$all || !count($all)){ $all=$scheduleSlots; }
  if($isAjax){
    $hoje = date('Y-m-d');
    $iniSemana = date('Y-m-d',strtotime('-6 days'));
    $iniMes = date('Y-m-01'); $fimMes = date('Y-m-t');
    $iniMesAnt = date('Y-m-d',strtotime('first day of last month'));
    $fimMesAnt = date('Y-m-d',strtotime('last day of last month'));
    $fn=function($s){ return ['id'=>$s['id']??null,'dia'=>$s['dia'],'hora'=>$s['hora'],'cliente'=>$s['cliente'],'servico'=>$s['servico'],'prioridade'=>$s['prioridade'],'confirmado'=>(int)$s['confirmado']]; };
    $qAll=$pdo->query("SELECT ss.id, ss.day AS dia, DATE_FORMAT(ss.time,'%H:%i') AS hora, COALESCE(c.name,'—') AS cliente, COALESCE(st.name,'—') AS servico, ss.priority AS prioridade, ss.confirmed AS confirmado FROM schedule_slots ss LEFT JOIN customers c ON c.id=ss.customer_id LEFT JOIN service_types st ON st.id=ss.service_type_id ORDER BY ss.day ASC, ss.time ASC");
    $all=$qAll->fetchAll(PDO::FETCH_ASSOC);
    if(!$all || !count($all)){ $all=$scheduleSlots; }
    $diaL=array_values(array_map($fn, array_filter($all,function($s) use($hoje){ return $s['dia']===$hoje; })));
    $semanaL=array_values(array_map($fn, array_filter($all,function($s) use($iniSemana,$hoje){ return $s['dia']>=$iniSemana && $s['dia']<=$hoje; })));
    $mesL=array_values(array_map($fn, array_filter($all,function($s) use($iniMes,$fimMes){ return $s['dia']>=$iniMes && $s['dia']<=$fimMes; })));
    $mesAntL=array_values(array_map($fn, array_filter($all,function($s) use($iniMesAnt,$fimMesAnt){ return $s['dia']>=$iniMesAnt && $s['dia']<=$fimMesAnt; })));
    header('Content-Type: application/json');
    echo json_encode(['slots'=>$slots,'period'=>['dia'=>$diaL,'semana'=>$semanaL,'mes'=>$mesL,'mesAnterior'=>$mesAntL]]);
    exit;
  }
}catch(Throwable $e){
  $slots=$scheduleSlots;
  if($isAjax){
    $hoje = date('Y-m-d');
    $iniSemana = date('Y-m-d',strtotime('-6 days'));
    $iniMes = date('Y-m-01'); $fimMes = date('Y-m-t');
    $iniMesAnt = date('Y-m-d',strtotime('first day of last month'));
    $fimMesAnt = date('Y-m-d',strtotime('last day of last month'));
    $rangeFilter=function($items,$start,$end){ $out=[]; foreach($items as $s){ if($s['dia']>=$start && $s['dia']<=$end){ $out[]=$s; } } return $out; };
    $lDia=$rangeFilter($scheduleSlots,$hoje,$hoje);
    $lSemana=$rangeFilter($scheduleSlots,$iniSemana,$hoje);
    $lMes=$rangeFilter($scheduleSlots,$iniMes,$fimMes);
    $lMesAnt=$rangeFilter($scheduleSlots,$iniMesAnt,$fimMesAnt);
    header('Content-Type: application/json');
    echo json_encode(['slots'=>$slots,'period'=>['dia'=>$lDia,'semana'=>$lSemana,'mes'=>$lMes,'mesAnterior'=>$lMesAnt]]);
    exit;
  }
}
?>
<div class="row">
  <div class="panel">
    <h3>Agenda</h3>
    <?php if (!empty($_GET['ok'])) { ?>
      <div class="task"><div class="title"><span class="pill ok">Sucesso</span> Cadastro realizado com sucesso</div></div>
    <?php } ?>
    <form class="form" method="get">
      <label>Dia</label>
      <input type="date" name="dia" value="<?php echo $dia; ?>">
      <label>Mostrar</label>
      <select name="modo">
        <option value="dia" <?php echo $modo==='dia'?'selected':''; ?>>Dia selecionado</option>
        <option value="todos" <?php echo $modo==='todos'?'selected':''; ?>>Todos os agendamentos</option>
      </select>
      <div class="actions">
        <button class="btn">Buscar</button>
      </div>
    </form>
    <table class="table">
      <thead>
        <tr><th>Dia</th><th>Hora</th><th>Cliente</th><th>Serviço</th><th>Prioridade</th><th>Status</th><?php if($canEdit){ ?><th>Ações</th><?php } ?></tr>
      </thead>
      <tbody id="scheduleBody">
        <?php foreach ($slots as $s) { ?>
          <tr>
            <td><?php echo htmlspecialchars($s['dia']); ?></td>
            <td><?php echo $s['hora']; ?></td>
            <td><?php echo htmlspecialchars($s['cliente']); ?></td>
            <td><?php echo htmlspecialchars($s['servico']); ?></td>
            <td><span class="pill prio <?php echo strtolower($s['prioridade']); ?>"><?php echo $s['prioridade']; ?></span></td>
            <td><span class="pill <?php echo $s['confirmado'] ? 'ok' : 'err'; ?>"><?php echo $s['confirmado'] ? 'Confirmado' : 'Reserva Pendente'; ?></span></td>
            <?php if($canEdit){ ?>
              <td><a class="btn" href="/dashboard barracão/schedule.php?dia=<?php echo urlencode($dia); ?>&modo=<?php echo urlencode($modo); ?>&edit=<?php echo (int)$s['id']; ?>">Editar</a></td>
            <?php } ?>
          </tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
  <?php if ($role!=='admin') { ?>
    <div class="panel">
      <h3>Triagem Rápida</h3>
      <form class="form">
        <label>Tipo de serviço</label>
        <select>
          <option>Troca de óleo</option>
          <option>Alinhamento</option>
          <option>Diagnóstico injeção</option>
        </select>
        <label>Prioridade</label>
        <select>
          <option>Baixa</option>
          <option>Média</option>
          <option>Alta</option>
        </select>
        <div class="actions">
          <a class="btn cta" href="/dashboard barracão/add_schedule.php?dia=<?php echo urlencode($dia); ?>">Adicionar</a>
        </div>
      </form>
    </div>
  <?php } ?>
</div>
<?php if ($role==='admin') { ?>
<div class="row" style="margin-top:12px">
  <div class="panel">
    <h3>Listas por período</h3>
    <?php
      function rangeFilter($slots,$start,$end){
        $out=[]; foreach($slots as $s){ if($s['dia']>=$start && $s['dia']<=$end){ $out[]=$s; } } return $out;
      }
      $hoje = date('Y-m-d');
      $iniSemana = date('Y-m-d',strtotime('-6 days'));
      $iniMes = date('Y-m-01'); $fimMes = date('Y-m-t');
      $iniMesAnt = date('Y-m-d',strtotime('first day of last month'));
      $fimMesAnt = date('Y-m-d',strtotime('last day of last month'));
      if(isset($all) && is_array($all)){
        $lDia = array_values(array_filter($all,function($s) use($hoje){ return $s['dia']===$hoje; }));
        $lSemana = array_values(array_filter($all,function($s) use($iniSemana,$hoje){ return $s['dia']>=$iniSemana && $s['dia']<=$hoje; }));
        $lMes = array_values(array_filter($all,function($s) use($iniMes,$fimMes){ return $s['dia']>=$iniMes && $s['dia']<=$fimMes; }));
        $lMesAnt = array_values(array_filter($all,function($s) use($iniMesAnt,$fimMesAnt){ return $s['dia']>=$iniMesAnt && $s['dia']<=$fimMesAnt; }));
      } else {
        $lDia = rangeFilter($scheduleSlots,$hoje,$hoje);
        $lSemana = rangeFilter($scheduleSlots,$iniSemana,$hoje);
        $lMes = rangeFilter($scheduleSlots,$iniMes,$fimMes);
        $lMesAnt = rangeFilter($scheduleSlots,$iniMesAnt,$fimMesAnt);
      }
      function renderList($items,$title,$id){
        echo '<div style="margin-top:8px"><h4>'.$title.'</h4><ul class="list" id="'.$id.'">';
        if(count($items)===0){ echo '<li><div class="task"><div class="title">Sem agendamentos</div></div></li>'; }
        foreach($items as $s){
          echo '<li><div class="task"><div class="title">'.htmlspecialchars($s['cliente']).' • '.$s['hora'].' • '.htmlspecialchars($s['servico']).'</div><div><span class="pill '.strtolower($s['prioridade']).'">'.$s['prioridade'].'</span> • '.($s['confirmado']?'Confirmado':'Reserva Pendente').'</div></div></li>';
        }
        echo '</ul></div>';
      }
    ?>
    <?php renderList($lDia,'Dia','listDia'); ?>
    <?php renderList($lSemana,'Semana','listSemana'); ?>
    <?php renderList($lMes,'Mês','listMes'); ?>
    <?php renderList($lMesAnt,'Último mês','listMesAnt'); ?>
  </div>
</div>
<?php } ?>
<script>
(function(){
  var canEdit = <?php echo json_encode($canEdit); ?>;
  function updateList(el, items){
    while(el.firstChild){ el.removeChild(el.firstChild); }
    if(!items || !items.length){
      var li=document.createElement('li'); var d=document.createElement('div'); d.className='task'; var t=document.createElement('div'); t.className='title'; t.textContent='Sem agendamentos'; d.appendChild(t); li.appendChild(d); el.appendChild(li); return;
    }
    for(var i=0;i<items.length;i++){
      var s=items[i];
      var li=document.createElement('li');
      var d=document.createElement('div'); d.className='task';
      var t=document.createElement('div'); t.className='title'; t.textContent=String(s.cliente||'—')+' • '+String(s.hora||'')+' • '+String(s.servico||'—');
      var info=document.createElement('div');
      var pr=document.createElement('span'); pr.className='pill prio '+String((s.prioridade||'').toLowerCase()); pr.textContent=String(s.prioridade||'—');
      var st=document.createElement('span'); st.className='pill '+(s.confirmado? 'ok':'err'); st.textContent=(s.confirmado? 'Confirmado':'Reserva Pendente');
      info.appendChild(pr); info.appendChild(document.createTextNode(' • ')); info.appendChild(st);
      d.appendChild(t); d.appendChild(info); li.appendChild(d); el.appendChild(li);
    }
  }
  function refresh(){
    var params=new URLSearchParams(); params.set('ajax','1'); params.set('dia',document.querySelector('input[name="dia"]').value||''); params.set('modo',document.querySelector('select[name="modo"]').value||'todos');
    fetch(encodeURI('/dashboard barracão/schedule.php')+'?'+params.toString())
      .then(function(r){ return r.text(); })
      .then(function(txt){ var j={}; try{ j=JSON.parse(txt||'{}'); }catch(e){} 
        var body=document.getElementById('scheduleBody');
        if(body){
          while(body.firstChild){ body.removeChild(body.firstChild); }
          var arr=j.slots||[];
          for(var i=0;i<arr.length;i++){
            var s=arr[i]; var tr=document.createElement('tr');
            var td1=document.createElement('td'); td1.textContent=String(s.dia||'');
            var td2=document.createElement('td'); td2.textContent=String(s.hora||'');
            var td3=document.createElement('td'); td3.textContent=String(s.cliente||'—');
            var td4=document.createElement('td'); td4.textContent=String(s.servico||'—');
            var td5=document.createElement('td'); var sp1=document.createElement('span'); sp1.className='pill prio '+String((s.prioridade||'').toLowerCase()); sp1.textContent=String(s.prioridade||'—'); td5.appendChild(sp1);
            var td6=document.createElement('td'); var sp2=document.createElement('span'); sp2.className='pill '+(s.confirmado? 'ok':'err'); sp2.textContent=(s.confirmado? 'Confirmado':'Reserva Pendente'); td6.appendChild(sp2);
            tr.appendChild(td1); tr.appendChild(td2); tr.appendChild(td3); tr.appendChild(td4); tr.appendChild(td5); tr.appendChild(td6);
            if(canEdit){
              var td7=document.createElement('td'); var a=document.createElement('a'); a.className='btn'; a.href='/dashboard barracão/schedule.php?dia='+encodeURIComponent('<?php echo $dia; ?>')+'&modo='+encodeURIComponent('<?php echo $modo; ?>')+'&edit='+(s.id||''); a.textContent='Editar'; td7.appendChild(a); tr.appendChild(td7);
            }
            body.appendChild(tr);
          }
        }
        var p=j.period||{};
        var ld=document.getElementById('listDia'); if(ld) updateList(ld,p.dia||[]);
        var ls=document.getElementById('listSemana'); if(ls) updateList(ls,p.semana||[]);
        var lm=document.getElementById('listMes'); if(lm) updateList(lm,p.mes||[]);
        var la=document.getElementById('listMesAnt'); if(la) updateList(la,p.mesAnterior||[]);
      }).catch(function(){});
  }
  var form=document.querySelector('.panel form.form');
  if(form){
    form.addEventListener('submit',function(e){
      e.preventDefault();
      refresh();
    });
    var sel=document.querySelector('select[name="modo"]');
    var inp=document.querySelector('input[name="dia"]');
    if(sel){ sel.addEventListener('change',refresh); }
    if(inp){ inp.addEventListener('change',refresh); }
  }
  setInterval(refresh,5000);
  refresh();
})();
</script>
<?php if ($canEdit && $slotEdit) { ?>
<div class="row" style="margin-top:12px">
  <div class="panel">
    <h3>Editar agendamento</h3>
    <form class="form" method="post">
      <input type="hidden" name="action" value="update_slot">
      <input type="hidden" name="id" value="<?php echo (int)$slotEdit['id']; ?>">
      <label>Dia</label>
      <input type="date" name="edit_dia" value="<?php echo htmlspecialchars($slotEdit['dia']); ?>">
      <label>Hora</label>
      <input type="time" name="edit_hora" value="<?php echo htmlspecialchars($slotEdit['hora']); ?>">
      <label>Prioridade</label>
      <select name="edit_prioridade">
        <?php foreach(['Baixa','Média','Alta'] as $p){ ?>
          <option value="<?php echo $p; ?>" <?php echo ($slotEdit['prioridade']===$p)?'selected':''; ?>><?php echo $p; ?></option>
        <?php } ?>
      </select>
      <label>Status</label>
      <label style="display:flex;align-items:center;gap:8px"><input type="checkbox" name="edit_confirmado" value="1" <?php echo !empty($slotEdit['confirmado'])?'checked':''; ?>> Confirmado</label>
      <div class="actions">
        <button class="btn cta">Salvar</button>
        <a class="btn" href="/dashboard barracão/schedule.php?dia=<?php echo urlencode($dia); ?>&modo=<?php echo urlencode($modo); ?>">Cancelar</a>
      </div>
    </form>
  </div>
</div>
<?php } ?>
<?php if(!$isAjax){ include __DIR__.'/includes/footer.php'; } ?>
