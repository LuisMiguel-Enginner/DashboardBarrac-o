<?php
session_start();
require __DIR__.'/includes/db.php';
if ($_SERVER['REQUEST_METHOD']!=='POST') {
  header('Location: /dashboard barracão/register.php');
  exit;
}
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim(strtolower($_POST['email'])) : '';
$sector = isset($_POST['sector']) ? trim($_POST['sector']) : '';
$perfil = isset($_POST['perfil']) ? trim($_POST['perfil']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$password2 = isset($_POST['password2']) ? $_POST['password2'] : '';
$validDomain = strpos($email,'@injetron')!==false || strpos($email,'@chiptronic')!==false;
if (!$name || !$email || !$sector || !$perfil || !$password || !$password2) {
  header('Location: /dashboard barracão/register.php?erro=Preencha todos os campos');
  exit;
}
if (!$validDomain) {
  header('Location: /dashboard barracão/register.php?erro=E-mail deve ser @injetron ou @chiptronic');
  exit;
}
if (strlen($password)<8) {
  header('Location: /dashboard barracão/register.php?erro=Senha deve ter ao menos 8 caracteres');
  exit;
}
if ($password!==$password2) {
  header('Location: /dashboard barracão/register.php?erro=Senhas não conferem');
  exit;
}
$role = 'gestor';
if (strcasecmp($perfil,'Mecanico')===0) $role='mecanico';
elseif (strcasecmp($perfil,'Supervisor')===0) $role='gestor';
elseif (strcasecmp($perfil,'Analise total')===0) $role='admin';
$hash = password_hash($password,PASSWORD_DEFAULT);
$pdo = barracao_db();
try {
  $dbName = getenv('BARRACAO_DB_NAME') ?: 'barracao';
  $stmt = $pdo->prepare('SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME="users" AND COLUMN_NAME="sector"');
  $stmt->execute([$dbName]);
  $exists = $stmt->fetchColumn();
  if (!$exists) {
    $pdo->exec('ALTER TABLE users ADD COLUMN sector VARCHAR(120) NULL');
  }
} catch (Throwable $e) {}
try {
  $stmt = $pdo->prepare('INSERT INTO users (name,email,role,password_hash,sector) VALUES (?,?,?,?,?)');
  $stmt->execute([$name,$email,$role,$hash,$sector]);
  header('Location: /dashboard barracão/login.php?sucesso=1');
  exit;
} catch (Throwable $e) {
  header('Location: /dashboard barracão/register.php?erro=E-mail já cadastrado ou erro no cadastro');
  exit;
}
