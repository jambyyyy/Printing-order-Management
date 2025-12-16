<?php

$order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
$amount   = isset($_POST['amount']) ? (float)$_POST['amount'] : 0.00;
$method   = isset($_POST['method']) ? $_POST['method'] : 'paypal';

if ($order_id <= 0 || $amount <= 0) {
  http_response_code(400);
  echo "Invalid payment data";
  exit;
}

require "config.php";

$already = false;
if (isset($pdo)) {
  $chk = $pdo->prepare("SELECT 1 FROM payment WHERE order_id=? LIMIT 1");
  $chk->execute([$order_id]);
  $already = (bool)$chk->fetch();
} elseif (isset($conn)) {
  $res = mysqli_query($conn, "SELECT 1 FROM payment WHERE order_id=".(int)$order_id." LIMIT 1");
  $already = (bool)($res && mysqli_fetch_row($res));
}

if (!$already) {
  if (isset($pdo)) {
    $ins = $pdo->prepare("INSERT INTO payment(order_id, amount, payment_method, payment_date) VALUES(?, ?, ?, CURDATE())");
    $ins->execute([$order_id, $amount, $method]);

    $trk = $pdo->prepare("INSERT INTO order_tracking(order_id, status) VALUES(?, 'paid')");
    $trk->execute([$order_id]);
  } else {
    mysqli_query($conn, "INSERT INTO payment(order_id, amount, payment_method, payment_date) VALUES (".(int)$order_id.", ".floatval($amount).", '".mysqli_real_escape_string($conn,$method)."', CURDATE())");
    mysqli_query($conn, "INSERT INTO order_tracking(order_id, status) VALUES (".(int)$order_id.", 'paid')");
  }
}

http_response_code(200);
echo "OK";
