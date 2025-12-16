<?php
require_once 'config.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function norm($s){
  $s = trim($s ?? '');
  $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
  if (function_exists('iconv')) {
    $t = @iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s);
    if ($t !== false) $s = $t;
  }
  $s = preg_replace('/\band\b/i','and',$s);
  $s = str_ireplace('&','and',$s);
  $s = strtolower($s);
  return preg_replace('/[^a-z0-9]+/','', $s);
}

$hard = [
  'Postcards',
  'Flyers',
  'Brochure',
  'Stickers',
  'Roll Label',
  'Business Cards',
  'Tarpaulin',
  'Invitations',
  'Calendar',
  'Catalogs & Booklets',
  'Banners & Signs', 'Signs & Banners',
  'Flyers & Brochures',
  'Stickers & Labels',
  'Invitations & Stationery',
  'Custom Gifts & Décor', 'Custom Gifts & Decor',
];

$ban = [];
foreach ($hard as $h) {
  $n = norm($h);
  $ban[$n] = true;
  $ban[str_replace('and','', $n)] = true; 
}

$sql = "SELECT products_id, service_name, image_path FROM products ORDER BY products_id DESC";
$q = mysqli_query($conn, $sql);

while ($q && ($r = mysqli_fetch_assoc($q))) {
  $rawName = trim($r['service_name'] ?? '');
  if ($rawName === '') continue;

  if (isset($ban[norm($rawName)])) continue;

  $pid       = (int)$r['products_id'];
  $imgPath   = trim($r['image_path'] ?? '');
  if ($imgPath === '') $imgPath = 'photos/placeholder.png';

  $nameHtml  = htmlspecialchars($rawName, ENT_QUOTES, 'UTF-8');
  $imgHtml   = htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8');

  $nameQS    = rawurlencode($rawName);
  $imgQS     = rawurlencode($imgPath);

  $href = "order_form.html?pid={$pid}&product={$nameQS}&img={$imgQS}";

  echo '<div class="product-card" data-category="added" ';
  echo 'onclick="location.href=\'' . $href . '\'">';
  echo   '<div class="product-image"><img src="' . $imgHtml . '" alt="' . $nameHtml . '"></div>';
  echo   '<div class="product-info"><h3 class="product-title">' . $nameHtml . '</h3></div>';
  echo '</div>';
}
