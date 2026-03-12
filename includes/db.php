<?php
function barracao_db() {
  static $pdo = null;
  if ($pdo) return $pdo;
  $host = getenv('BARRACAO_DB_HOST') ?: '127.0.0.1';
  $db   = getenv('BARRACAO_DB_NAME') ?: 'barracao';
  $user = getenv('BARRACAO_DB_USER') ?: 'root';
  $pass = getenv('BARRACAO_DB_PASS') ?: '';
  $charset = 'utf8mb4';
  $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
  $options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
  ];
  try {
    $pdo = new PDO($dsn, $user, $pass, $options);
  } catch (Throwable $e) {
    throw $e;
  }
  return $pdo;
}
