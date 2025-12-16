<?php
require_once 'config.php';
header('Content-Type: text/html; charset=utf-8');

$mysqli = $conn ?? null;
if (!$mysqli) {
  $mysqli = @new mysqli('127.0.0.1', 'root', '', 'ordering_julbert');
}
if ($mysqli->connect_errno) {
  http_response_code(500);
  echo '';
  exit;
}

$sql = "SELECT id, service_name, COALESCE(image_path,'') AS image_path FROM products WHERE is_deleted = 0 OR is_deleted IS NULL ORDER BY id DESC";
$res = $mysqli->query($sql);
if (!$res) { echo ''; exit; }

$out = '';
while ($row = $res->fetch_assoc()) {
  $id = (int)$row['id'];
  $name = trim($row['service_name'] ?? '');
  if ($name === '') continue;
  $img = trim($row['image_path'] ?? '');
  if ($img === '') $img = 'photos/sticker.png';
  $href = 'order_form.html?pid=' . $id . '&product=' . rawurlencode($name) . '&img=' . rawurlencode($img);
  $out .= '<div class="product-card" data-category="custom" onclick="location.href=\'' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '\'">';
  $out .=   '<div class="product-image"><img src="' . htmlspecialchars($img, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"></div>';
  $out .=   '<div class="product-info"><h3 class="product-title">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</h3></div>';
  $out .= '</div>';
}
echo $out;
