<?php
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');
error_reporting(E_ALL);

session_start();

include "config.php";
header('Content-Type: text/html; charset=UTF-8');
$mysqli = null;
if (isset($mysqli) && $mysqli instanceof mysqli) {
} elseif (isset($conn) && $conn instanceof mysqli) {
  $mysqli = $conn;
} else {
  http_response_code(500);
  exit('DB connection not available. Check config.php on the server.');
}

$customer_id = null;

if (!empty($_SESSION['customer_id'])) {
  $customer_id = (int)$_SESSION['customer_id'];
}

if (!$customer_id && !empty($_SESSION['user']) && is_array($_SESSION['user'])) {
  if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'customer') {
    $customer_id = (int)($_SESSION['user']['customer_id'] ?? 0);
  }
}
if (!$customer_id && !empty($_SESSION['email'])) {
  $stmt = $mysqli->prepare("SELECT customer_id FROM customer WHERE email = ? LIMIT 1");
  $stmt->bind_param("s", $_SESSION['email']);
  $stmt->execute();
  $stmt->bind_result($cid);
  if ($stmt->fetch()) $customer_id = (int)$cid;
  $stmt->close();
}

if (!$customer_id) {
  http_response_code(401);
  exit('Please log in first.');
}

$cart_count     = (int)($_POST['cart_count'] ?? 0);
$total_amount   = (float)($_POST['total_amount'] ?? 0);
$rush_fee_total = (float)($_POST['rush_fee'] ?? 0);
$req_date       = $_POST['requested_delivery_date'] ?? null;

if ($cart_count <= 0) { echo 'No items to submit.'; exit; }

$ord = $mysqli->prepare(
  "INSERT INTO `order` (customer_id, order_date, total_amount, rush_fee, requested_delivery_date)
   VALUES (?, CURDATE(), ?, ?, ?)"
);
$ord->bind_param("idds", $customer_id, $total_amount, $rush_fee_total, $req_date);
$ord->execute();
$order_id = $ord->insert_id;
$ord->close();

if (!$order_id) { http_response_code(500); exit('Could not create order'); }

function canonical_service_from_title($t) {
  $t = strtolower(trim((string)$t));
  $map = [
    'postcards'                => 'Postcards',
    'flyers'                   => 'Flyers & Brochures',
    'brochure'                 => 'Flyers & Brochures',
    'brochures'                => 'Flyers & Brochures',
    'stickers'                 => 'Stickers & Labels',
    'roll label'               => 'Stickers & Labels',
    'stickers & labels'        => 'Stickers & Labels',
    'business cards'           => 'Business Cards',
    'tarpaulin'                => 'Banners & Signs',
    'banners & signs'          => 'Banners & Signs',
    'invitations'              => 'Invitations & Stationery',
    'invitations & stationery' => 'Invitations & Stationery',
    'calendar'                 => 'Custom Gifts & Decor',
    'custom gifts & decor'     => 'Custom Gifts & Decor',
    'custom gifts & decor'     => 'Custom Gifts & Decor',
  ];
  if (isset($map[$t])) return $map[$t];
  foreach ($map as $k => $v) {
    if ($k !== '' && strpos($t, $k) !== false) return $v;
  }
  return $t;
}

function find_pid(mysqli $db, $title) {
  $original = trim((string)$title);
  $svc = canonical_service_from_title($title);

  $try = function($label) use ($db) {
    if ($label === '') return 0;
    $q = $db->prepare('SELECT products_id FROM products WHERE service_name = ? LIMIT 1');
    $q->bind_param('s', $label);
    $q->execute();
    $q->bind_result($pid);
    if ($q->fetch()) { $q->close(); return (int)$pid; }
    $q->close();

    $like = "%{$label}%";
    $q = $db->prepare('SELECT products_id FROM products WHERE service_name LIKE ? LIMIT 1');
    $q->bind_param('s', $like);
    $q->execute();
    $q->bind_result($pid2);
    if ($q->fetch()) { $q->close(); return (int)$pid2; }
    $q->close();

    return 0;
  };

  $pid = $try($original); if ($pid) return $pid;
  $pid = $try($svc);      if ($pid) return $pid;

  foreach (['Décor'=>'Decor','Decor'=>'Décor'] as $a=>$b) {
    $pid = $try(str_replace($a,$b,$original)); if ($pid) return $pid;
    $pid = $try(str_replace($a,$b,$svc));      if ($pid) return $pid;
  }

  return 0;
}

function infer_spec_type($prod, $size, $finishing='') {
  $p = strtolower((string)$prod);

  if (strpos($p,'roll label') !== false) return 'Roll Label';
  if (strpos($p,'sticker') !== false || strpos($p,'label') !== false) return 'Circle Sticker';

  if (strpos($p,'brochure') !== false) return 'Brochure';
  if (strpos($p,'flyer')    !== false) return 'Flyers';

  if (strpos($p,'business card') !== false) return 'Business Cards';
  if (strpos($p,'postcard')      !== false) return 'Postcards';
  if (strpos($p,'banner') !== false || strpos($p,'tarpaulin') !== false || strpos($p,'sign') !== false) return 'Tarpaulin';
  if (strpos($p,'invitation')    !== false) return 'Invitations';

  if (strpos($p,'calendar') !== false) return 'Calendar';

  if (strpos($p,'booklet') !== false || strpos($p,'catalog') !== false) return 'Booklet';

  return NULL;
}

function infer_spec_color($sides){
  if (stripos($sides,'full color')!==false) return 'Full Color';
  return NULL;
}

$itemStmt = $mysqli->prepare('INSERT INTO order_item (order_id, products_id, quantity, price, file_path) VALUES (?, ?, ?, ?, ?)');
$specStmt = $mysqli->prepare('INSERT INTO order_specification (order_id, size, material_type, finishing_option, color, type) VALUES (?, ?, ?, ?, ?, ?)');
$trkStmt  = $mysqli->prepare('INSERT INTO order_tracking (order_id, status) VALUES (?, "pending_admin")');

for ($i=0; $i<$cart_count; $i++) {
  $product   = $_POST["item_{$i}_product"]   ?? '';
  $qty       = (int)($_POST["item_{$i}_qty"] ?? 0);
  $size      = $_POST["item_{$i}_size"]      ?? '';
  $material  = $_POST["item_{$i}_material"]  ?? '';
  $finishing = $_POST["item_{$i}_finishing"] ?? '';
  $sides     = $_POST["item_{$i}_sides"]     ?? '';
  $file_path = isset($_POST["item_{$i}_file_path"]) ? (string)$_POST["item_{$i}_file_path"] : '';
  $lineTotal = (float)($_POST["item_{$i}_total"] ?? 0);

  $pid = 0;
  if (!empty($_POST["item_{$i}_products_id"]) && ctype_digit($_POST["item_{$i}_products_id"])) {
    $pid = (int)$_POST["item_{$i}_products_id"];
  }
  if ($pid === 0) $pid = find_pid($mysqli, $product);

  if ($pid <= 0) {
    http_response_code(400);
    echo "Checkout error: product not found for item ".($i+1).". Please ensure products.service_name contains a row for '".htmlspecialchars($product,ENT_QUOTES)."'";
    exit;
  }

  $itemStmt->bind_param('iiids', $order_id, $pid, $qty, $lineTotal, $file_path);
  $itemStmt->execute();

  $typeFromPost =
      $_POST["item_{$i}_type"] ??
      $_POST["item_{$i}_sticker_type"] ??
      $_POST["item_{$i}_shape"] ?? '';
  $type  = ($typeFromPost !== '') ? (string)$typeFromPost : infer_spec_type($product, $size, $finishing);
  $color = infer_spec_color($sides);

  $specStmt->bind_param('isssss', $order_id, $size, $material, $finishing, $color, $type);
  $specStmt->execute();
}

$trkStmt->bind_param('i', $order_id);
$trkStmt->execute();

$itemStmt->close(); $specStmt->close(); $trkStmt->close();

header("Location: checkout_confirm.php?order_id=" . (int)$order_id);
exit;
