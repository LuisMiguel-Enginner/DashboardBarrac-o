<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/db.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok'=>false,'error'=>'Método inválido']);
  exit;
}

$action = isset($_POST['action']) ? $_POST['action'] : '';
$osId = isset($_POST['os_id']) ? intval($_POST['os_id']) : 0;
$role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';
$userName = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';
$userEmail = isset($_SESSION['user_email']) ? $_SESSION['user_email'] : '';

try {
  $pdo = barracao_db();
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'DB indisponível']);
  exit;
}

if ($action === 'start') {
  if ($osId <= 0) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'O.S. inválida']);
    exit;
  }
  // Só mecânico altera para Em Execução ao dar play
  if ($role !== 'mecanico') {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'Permissão negada']);
    exit;
  }
  try {
    $pdo->beginTransaction();
    $u = $pdo->prepare("UPDATE work_orders SET status='Em Execução', started_at=COALESCE(started_at,NOW()), updated_at=NOW() WHERE id=? AND status='Aguardando'");
    $u->execute([$osId]);
    $changed = $u->rowCount() > 0;
    // Vincular mecânico
    $nameLike = $userName ?: ($userEmail ? ucfirst(strtok($userEmail,'@')) : '');
    $mechId = null;
    if ($nameLike) {
      $selM = $pdo->prepare("SELECT id FROM mechanics WHERE name LIKE ? LIMIT 1");
      $selM->execute([$nameLike]);
      $rM = $selM->fetch();
      if ($rM) { $mechId = (int)$rM['id']; }
      if (!$mechId) {
        $insM = $pdo->prepare("INSERT INTO mechanics (name) VALUES (?)");
        $insM->execute([$nameLike]);
        $mechId = (int)$pdo->lastInsertId();
      }
    }
    // Criar time log se não existir aberto
    $open = $pdo->prepare("SELECT id FROM time_logs WHERE work_order_id=? AND end_at IS NULL ORDER BY id DESC LIMIT 1");
    $open->execute([$osId]);
    $hasOpen = (bool)$open->fetch();
    if (!$hasOpen) {
      if ($mechId) {
        $insT = $pdo->prepare("INSERT INTO time_logs (work_order_id, mechanic_id, start_at) VALUES (?,?,NOW())");
        $insT->execute([$osId,$mechId]);
      } else {
        $insT = $pdo->prepare("INSERT INTO time_logs (work_order_id, start_at) VALUES (?,NOW())");
        $insT->execute([$osId]);
      }
    }
    $pdo->commit();
    echo json_encode(['ok'=>true,'statusChanged'=>$changed,'newStatus'=>$changed?'Em Execução':null,'mechId'=>$mechId]);
    exit;
  } catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'Falha ao iniciar']);
    exit;
  }
}

if ($action === 'stop') {
  if ($osId <= 0) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'O.S. inválida']);
    exit;
  }
  if ($role !== 'mecanico') {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'Permissão negada']);
    exit;
  }
  try {
    $nameLike = $userName ?: ($userEmail ? ucfirst(strtok($userEmail,'@')) : '');
    $mechId = null;
    if ($nameLike) {
      $selM = $pdo->prepare("SELECT id FROM mechanics WHERE name LIKE ? LIMIT 1");
      $selM->execute([$nameLike]); $rM=$selM->fetch();
      if ($rM) { $mechId = (int)$rM['id']; }
    }
    // Fecha o último log aberto
    if ($mechId) {
      $up = $pdo->prepare("UPDATE time_logs SET end_at=NOW() WHERE work_order_id=? AND mechanic_id=? AND end_at IS NULL ORDER BY id DESC LIMIT 1");
      $up->execute([$osId,$mechId]);
    } else {
      $up = $pdo->prepare("UPDATE time_logs SET end_at=NOW() WHERE work_order_id=? AND end_at IS NULL ORDER BY id DESC LIMIT 1");
      $up->execute([$osId]);
    }
    echo json_encode(['ok'=>true]);
    exit;
  } catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'Falha ao encerrar']);
    exit;
  }
}

http_response_code(400);
echo json_encode(['ok'=>false,'error'=>'Ação inválida']);
