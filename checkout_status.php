<?php
$useSandbox = true; 
$ipnVerifyUrl = $useSandbox
  ? "https://ipnpb.sandbox.paypal.com/cgi-bin/webscr"
  : "https://ipnpb.paypal.com/cgi-bin/webscr";


$raw = file_get_contents("php://input");
if (!$raw) { http_response_code(400); exit; }

$req = 'cmd=_notify-validate&' . $raw;

$ch = curl_init($ipnVerifyUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $req);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Connection: Close', 'User-Agent: PHP-IPN']);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($ch, CURLOPT_FORBID_REUSE, true);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
$res = curl_exec($ch);
curl_close($ch);

if ($res !== "VERIFIED") { http_response_code(200); exit; }

$post = [];
parse_str($raw, $post);

$order_id = isset($post['custom']) ? (int)$post['custom'] : 0;
$pstatus  = isset($post['payment_status']) ? strtolower($post['payment_status']) : '';
$gross    = isset($post['mc_gross']) ? (float)$post['mc_gross'] : 0.00;
$currency = isset($post['mc_currency']) ? $post['mc_currency'] : '';

if ($order_id <= 0) { http_response_code(200); exit; }
if ($pstatus !== 'completed') { http_response_code(200); exit; }

require "config.php";

$expected = 0.00;
if (isset($pdo)) { 
  $stmt = $pdo->prepare("SELECT total_amount, COALESCE(rush_fee,0) AS rush_fee FROM `order` WHERE order_id=?");
  $stmt->execute([$order_id]);
  if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $expected = (float)$row['total_amount'] + (float)$row['rush_fee'];
  } else { http_response_code(200); exit; }
} elseif (isset($conn)) { 
  $oid = (int)$order_id;
  $res = mysqli_query($conn, "SELECT total_amount, COALESCE(rush_fee,0) AS rush_fee FROM `order` WHERE order_id=$oid");
  if ($res && ($row = mysqli_fetch_assoc($res))) {
    $expected = (float)$row['total_amount'] + (float)$row['rush_fee'];
  } else { http_response_code(200); exit; }
} else {
  http_response_code(200); exit;
}

if (abs($expected - $gross) > 0.01) { http_response_code(200); exit; }

$already = false;
if (isset($pdo)) {
  $chk = $pdo->prepare("SELECT 1 FROM payment WHERE order_id=? LIMIT 1");
  $chk->execute([$order_id]);
  $already = (bool)$chk->fetch();
} else {
  $res = mysqli_query($conn, "SELECT 1 FROM payment WHERE order_id=".(int)$order_id." LIMIT 1");
  $already = (bool)($res && mysqli_fetch_row($res));
}
if ($already) { http_response_code(200); exit; }

if (isset($pdo)) {
  $ins = $pdo->prepare("INSERT INTO payment(order_id, amount, payment_method, payment_date) VALUES(?, ?, 'paypal', CURDATE())");
  $ins->execute([$order_id, $gross]);

  $trk = $pdo->prepare("INSERT INTO order_tracking(order_id, status) VALUES(?, 'paid')");
  $trk->execute([$order_id]);
} else {
  mysqli_query($conn, "INSERT INTO payment(order_id, amount, payment_method, payment_date) VALUES (".(int)$order_id.", ".floatval($gross).", 'paypal', CURDATE())");
  mysqli_query($conn, "INSERT INTO order_tracking(order_id, status) VALUES (".(int)$order_id.", 'paid')");
}

http_response_code(200);
echo "OK";
