<?php
require_once 'config.php';
header('Content-Type: text/plain; charset=utf-8');

$mysqli = $conn ?? null;
if (!$mysqli) {
  $mysqli = @new mysqli('127.0.0.1', 'root', '', 'ordering_julbert');
}
if ($mysqli->connect_errno) {
  http_response_code(500);
  echo 'ERR';
  exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) { echo 'ERR'; exit; }

$hasSoft = false;
$chk = $mysqli->query("SHOW COLUMNS FROM products LIKE 'is_deleted'");
if ($chk && $chk->num_rows > 0) $hasSoft = true;

if ($hasSoft) {
  $stmt = $mysqli->prepare("UPDATE products SET is_deleted = 1 WHERE id = ?");
} else {
  $stmt = $mysqli->prepare("DELETE FROM products WHERE id = ?");
}
if (!$stmt) { echo 'ERR'; exit; }
$stmt->bind_param('i', $id);
$ok = $stmt->execute();
$stmt->close();

echo $ok ? 'OK' : 'ERR';
