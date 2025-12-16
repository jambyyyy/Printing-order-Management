<?php
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');
error_reporting(E_ALL);

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($order_id <= 0) { die("Invalid order."); }

require "config.php";

$amount = 0.00;
if (isset($pdo)) {
  $stmt = $pdo->prepare("SELECT total_amount, COALESCE(rush_fee,0) AS rush_fee FROM `order` WHERE order_id=?");
  $stmt->execute([$order_id]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$row) { die("Order not found."); }
  $amount = (float)$row['total_amount'] + (float)$row['rush_fee'];
} elseif (isset($conn)) {
  $oid = (int)$order_id;
  $res = mysqli_query($conn, "SELECT total_amount, COALESCE(rush_fee,0) AS rush_fee FROM `order` WHERE order_id=$oid");
  if (!$res || !($row = mysqli_fetch_assoc($res))) { die("Order not found."); }
  $amount = (float)$row['total_amount'] + (float)$row['rush_fee'];
} else {
  die("DB connection not available.");
}

function absolute_url($path){
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
  $host   = $_SERVER['HTTP_HOST'];
  $base   = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
  if (preg_match('#^https?://#i', $path)) return $path;
  return $scheme . "://" . $host . $base . "/" . ltrim($path, "/");
}

$after_paid_url = absolute_url("dashboard_julbert.html");
$cancel_url     = absolute_url("checkout_cancel.php?order_id=".$order_id);
$amountStr      = number_format($amount, 2, '.', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Checkout</title>
  <style>
    body { font-family: system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif; margin:0; padding:24px; }
    #paypal-button-container { max-width: 520px; margin: 24px auto; }
    .meta { max-width:520px; margin:0 auto; }
  </style>
</head>
<body>
  <div class="meta">
    <h2>Order #<?php echo (int)$order_id; ?></h2>
    <p>Total: <strong><?php echo htmlspecialchars($amountStr, ENT_QUOTES); ?> PHP</strong></p>
  </div>

  <div id="paypal-button-container"></div>
  <p class="meta" id="result-message"></p>
  <p class="meta"><a href="<?php echo htmlspecialchars($cancel_url); ?>">Cancel and return</a></p>


  <script src="https://www.paypal.com/sdk/js?client-id=Ab-zOCJL-syCYWz8aY9SPYNVQxeFDK3XBGCC_vZWGjS1VjLSqSO4-iigcv--yO5e_XGb9zZI0667V3Vd&currency=PHP"></script>

  <script>
    window.__ORDER_ID__        = <?php echo (int)$order_id; ?>;
    window.__ORDER_AMOUNT__    = "<?php echo $amountStr; ?>";
    window.__ORDER_CURRENCY__  = "PHP";
    window.__AFTER_PAID_URL__  = "<?php echo $after_paid_url; ?>";
    window.__CANCEL_URL__      = "<?php echo $cancel_url; ?>";
  </script>

  <script src="./app.js?v=3"></script>
</body>
</html>
