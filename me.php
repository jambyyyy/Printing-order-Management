<?php
session_start();
include 'config.php';
$dbc = null;
if (isset($mysqli) && $mysqli instanceof mysqli) $dbc = $mysqli;
elseif (isset($conn) && $conn instanceof mysqli) $dbc = $conn;

function fetch_customer(mysqli $db, int $cid): ?array {
  $stmt = $db->prepare("SELECT customer_id, full_name, email FROM customer WHERE customer_id = ? LIMIT 1");
  $stmt->bind_param("i", $cid);
  $stmt->execute();
  $res = $stmt->get_result();
  $row = $res ? $res->fetch_assoc() : null;
  $stmt->close();
  return $row ?: null;
}

$user = $_SESSION['user'] ?? null;
if (is_array($user) && ($user['role'] ?? '') === 'customer') {
  $cid   = isset($user['customer_id']) ? (int)$user['customer_id'] : 0;
  $name  = trim($user['full_name']  ?? '');
  $email = trim($user['email']      ?? '');

  if (($name === '' || $email === '') && $cid > 0 && $dbc instanceof mysqli) {
    if ($row = fetch_customer($dbc, $cid)) {
      if ($name  === '' && !empty($row['full_name'])) $name  = trim($row['full_name']);
      if ($email === '' && !empty($row['email']))     $email = trim($row['email']);
    }
  }

  if ($name === '')  $name = 'Customer';
  if ($email === '') { echo 'ERR:Not logged in'; exit; }

  $_SESSION['customer_id'] = $cid;
  $_SESSION['full_name']   = $name;
  $_SESSION['email']       = $email;

  echo "OK:{$name}|{$email}";
  exit;
}

if (is_array($user) && ($user['role'] ?? '') === 'admin') {
  $username = trim($user['username'] ?? 'admin');
  echo "OK:{$username}|";
  exit;
}

if (!empty($_SESSION['customer_id']) && !empty($_SESSION['email'])) {
  $name  = $_SESSION['full_name'] ?? 'Customer';
  $email = $_SESSION['email'];
  echo "OK:{$name}|{$email}";
  exit;
}

echo 'ERR:Not logged in';
exit;
