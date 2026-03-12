<?php
session_start();
$current = basename($_SERVER['SCRIPT_NAME']);
require_once __DIR__.'/db.php';
$isMinimal = in_array($current, ['register.php','login.php']);
try {
  $pdo = barracao_db();
  $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
  if ($count === 0 && $current !== 'register.php') {
    header('Location: /dashboard barracão/register.php');
    exit;
  }
} catch (Throwable $e) {}
$requiresAuth = isset($requiresAuth) ? $requiresAuth : true;
if ($requiresAuth && empty($_SESSION['user_email'])) {
  header('Location: /dashboard barracão/login.php');
  exit;
}
$role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';
$isAdmin = in_array($role, ['admin','analise','supervisor']);
$isMecanico = $role==='mecanico';
if ($isMecanico && in_array($current,['team.php','kpis.php','reports.php','faturamento.php'])) {
  if (empty($_GET['ajax'])) {
    header('Location: /dashboard barracão/index.php');
    exit;
  }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Barracão</title>
  <link rel="stylesheet" href="/dashboard barracão/assets/css/styles.css">
  <?php if ($current==='register.php') { ?>
    <link rel="stylesheet" href="/dashboard barracão/assets/css/register.css">
  <?php } elseif ($current==='login.php') { ?>
    <link rel="stylesheet" href="/dashboard barracão/assets/css/login.css">
  <?php } ?>
  <script src="/dashboard barracão/assets/js/chart.umd.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js" onload="(function(){var el=document.getElementById('cdnStatus');if(el){el.textContent='CDN OK';el.className='pill ok'};if(window.Chart){console.log('Chart.js CDN carregado')}})();" onerror="(function(){var el=document.getElementById('cdnStatus');if(el){el.textContent='CDN bloqueado';el.className='pill err'};var s=document.createElement('script');s.src='https://unpkg.com/chart.js@4.4.1/dist/chart.umd.js';s.onload=function(){var el2=document.getElementById('cdnStatus');if(el2){el2.textContent='unpkg OK';el2.className='pill ok'};console.log('Chart.js unpkg carregado')};document.head.appendChild(s);})();"></script>
</head>
<body class="dark">
  <header class="topbar">
    <div class="logo">Barracão</div>
    <?php if (!$isMinimal) { ?>
      <nav class="nav">
        <a href="/dashboard barracão/index.php" class="<?php echo $current==='index.php'?'active':''; ?>">Dashboard</a>
        <?php if ($isAdmin) { ?>
          <a href="/dashboard barracão/team.php" class="<?php echo $current==='team.php'?'active':''; ?>">Equipe</a>
        <?php } ?>
        <a href="/dashboard barracão/os.php" class="<?php echo $current==='os.php'?'active':''; ?>">O.S.</a>
        <a href="/dashboard barracão/schedule.php" class="<?php echo $current==='schedule.php'?'active':''; ?>">Agendamento</a>
        <?php if (!$isMecanico) { ?>
          <a href="/dashboard barracão/kpis.php" class="<?php echo $current==='kpis.php'?'active':''; ?>">KPIs</a>
        <?php } ?>
        <?php if ($isAdmin) { ?>
          <a href="/dashboard barracão/reports.php" class="<?php echo $current==='reports.php'?'active':''; ?>">Relatórios</a>
        <?php } ?>
        <?php if (empty($_SESSION['user_email'])) { ?>
          <a href="/dashboard barracão/register.php" class="<?php echo $current==='register.php'?'active':''; ?>">Cadastro</a>
        <?php } ?>
      </nav>
      <div class="user">
        <?php $userName=isset($_SESSION['user_name'])?$_SESSION['user_name']:''; $userEmail=isset($_SESSION['user_email'])?$_SESSION['user_email']:''; $userSector=isset($_SESSION['user_sector'])?$_SESSION['user_sector']:''; $initials=strtoupper(substr($userName?:$userEmail,0,1)); ?>
        <div class="profile">
          <button id="profileToggle" class="avatar" aria-label="Perfil"><?php echo htmlspecialchars($initials?:'U'); ?></button>
          <div id="profileMenu" class="profile-menu" hidden>
            <div class="item"><strong>Nome</strong> <?php echo htmlspecialchars($userName?:'—'); ?></div>
            <div class="item"><strong>E-mail</strong> <?php echo htmlspecialchars($userEmail?:'—'); ?></div>
            <div class="item"><strong>Perfil</strong> <?php echo htmlspecialchars($role?:'—'); ?></div>
            <div class="item"><strong>Setor</strong> <?php echo htmlspecialchars($userSector?:'—'); ?></div>
            <div class="actions">
              <a href="/dashboard barracão/logout.php" class="btn">Sair</a>
            </div>
          </div>
        </div>
      </div>
    <?php } ?>
  </header>
  <main class="<?php echo $isMinimal ? 'container minimal' : 'container'; ?>">
