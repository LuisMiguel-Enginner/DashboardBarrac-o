<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);
$host = getenv('BARRACAO_DB_HOST') ?: '127.0.0.1';
$user = getenv('BARRACAO_DB_USER') ?: 'root';
$pass = getenv('BARRACAO_DB_PASS') ?: '';
$schemaFile = __DIR__ . DIRECTORY_SEPARATOR . 'schema.sql';
if (!file_exists($schemaFile)) {
  http_response_code(500);
  echo "schema.sql não encontrado";
  exit;
}
try {
  $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  ]);
  $sql = file_get_contents($schemaFile);
  $pdo->exec($sql);
  echo "Banco instalado com sucesso.";
} catch (Throwable $e) {
  http_response_code(500);
  echo "Erro ao instalar: " . htmlspecialchars($e->getMessage());
}
