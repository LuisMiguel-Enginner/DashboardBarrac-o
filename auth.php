<?php
session_start();
require __DIR__.'/includes/db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = isset($_POST['email']) ? trim(strtolower($_POST['email'])) : '';
  $password = isset($_POST['password']) ? $_POST['password'] : '';
  $validDomain = strpos($email, '@injetron') !== false || strpos($email, '@chiptronic') !== false;
  if ($validDomain && $password) {
    try {
      $pdo = barracao_db();
      $stmt = $pdo->prepare('SELECT id,email,password_hash,role,name,sector FROM users WHERE email=?');
      $stmt->execute([$email]);
      $user = $stmt->fetch();
      if ($user && !empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_email'] = $email;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_sector'] = $user['sector'];
        header('Location: /dashboard barracão/index.php');
        exit;
      }
    } catch (Throwable $e) {}
  }
}
header('Location: /dashboard barracão/login.php?erro=1');
