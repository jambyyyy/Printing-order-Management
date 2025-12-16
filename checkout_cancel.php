<?php
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($order_id > 0) {
  require "config.php";
  if (isset($pdo)) {
    $pdo->prepare("INSERT INTO order_tracking(order_id, status) VALUES(?, 'payment_canceled')")->execute([$order_id]);
  } elseif (isset($conn)) {
    mysqli_query($conn, "INSERT INTO order_tracking(order_id, status) VALUES (".(int)$order_id.", 'payment_canceled')");
  }
}

header("Location: dashboard_julbert.html");
exit;
