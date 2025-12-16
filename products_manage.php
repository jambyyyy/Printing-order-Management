<?php
session_start();
require_once 'config.php';
if (!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "admin") { header("Location: index.html"); exit; }

$hardcoded = [
  ["image"=>"photos/Postcard1.jpg","name"=>"Postcards","base"=>25.00,"size"=>"4 x 6 in","material"=>"14 pt. Gloss"],
  ["image"=>"photos/flyers.avif","name"=>"Flyers","base"=>45.00,"size"=>"8.5 x 11 in","material"=>"100 lb. Gloss Text"],
  ["image"=>"photos/Brochure.webp","name"=>"Brochure","base"=>45.00,"size"=>"A4","material"=>"Gloss 150gsm"],
  ["image"=>"photos/sticker.png","name"=>"Stickers","base"=>12.00,"size"=>"2\" Circle","material"=>"Gloss Polypropylene"],
  ["image"=>"photos/roll_label.jpg","name"=>"Roll Label","base"=>12.00,"size"=>"1 x 2 in","material"=>"Gloss BOPP"],
  ["image"=>"photos/businesscard.webp","name"=>"Business Cards","base"=>20.00,"size"=>"3.5 x 2 in","material"=>"14 pt. Gloss"],
  ["image"=>"photos/tarp.jpg","name"=>"Tarpaulin","base"=>30.00,"size"=>"2 x 3 ft","material"=>"13 oz. Vinyl"],
  ["image"=>"photos/weeding.jpg","name"=>"Invitations","base"=>35.00,"size"=>"5 x 7 in","material"=>"120 lb. Smooth Matte"],
  ["image"=>"photos/calendar.webp","name"=>"Calendar","base"=>12.00,"size"=>"5 x 7 in","material"=>"Matte"],
  ["image"=>"photos/booklets-2.webp","name"=>"Booklets","base"=>95.00,"size"=>"8.5x11","material"=>"80 lb. Text"],
];

function norm($s){
  $s = trim($s ?? '');
  $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
  if (function_exists('iconv')) { $t = @iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s); if ($t !== false) $s = $t; }
  $s = preg_replace('/\band\b/i','and',$s);
  $s = str_ireplace('&','and',$s);
  $s = strtolower($s);
  return preg_replace('/[^a-z0-9]+/','', $s);
}

$ban = [];
foreach ($hardcoded as $h) $ban[norm($h['name'])] = true;
$variants = [
  'catalogsandbooklets','catalogsbooklets','booklets','catalogs',
  'invitationsandstationery','invitationsstationery','stationery','invitations',
  'bannersandsigns','signsandbanners','banners','signs','tarpaulin',
  'flyersandbrochures','flyersbrochures','flyers','brochure',
  'stickersandlabels','stickerslabels','labels','stickers',
  'businesscards','postcards','rolllabel','calendar',
  'customgiftsdecor','customgiftsdeco','customgifts'
];
foreach ($variants as $v) $ban[$v] = true;


$nameList = array_map(function($x){ return $x['name']; }, $hardcoded);
$placeholders = implode(',', array_fill(0, count($nameList), '?'));
$map = []; 
if ($placeholders) {
  $types = str_repeat('s', count($nameList));
  $sql = "SELECT products_id, service_name FROM products WHERE service_name IN ($placeholders)";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param($types, ...$nameList);
  $stmt->execute();
  $res = $stmt->get_result();
  while ($row = $res->fetch_assoc()) {
    $map[trim($row['service_name'])] = (int)$row['products_id'];
  }
  $stmt->close();
}

$dbItems = [];
$q = mysqli_query($conn,"SELECT products_id, service_name, base_price, size, materials, image_path FROM products ORDER BY products_id DESC");
if ($q) {
  while ($r = mysqli_fetch_assoc($q)) {
    $name = trim($r["service_name"] ?? '');
    if ($name === '') continue;
    if (isset($ban[norm($name)])) continue; 
    $dbItems[] = [
      "id"       => (int)$r["products_id"],
      "image"    => ($r["image_path"] ?? '') !== '' ? $r["image_path"] : "photos/placeholder.png",
      "name"     => $name,
      "base"     => (float)($r["base_price"] ?? 0),
      "size"     => $r["size"] ?? "",
      "material" => $r["materials"] ?? ""
    ];
  }
}

?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Products</title>
<link rel="stylesheet" href="dashboard_admin.css">
<link rel="stylesheet" href="admin_products.css">
</head>
<body>
<div class="header">
  <div class="container">
    <div class="logo-section">
      <div class="logo"><img src="photos/logo.jpg" alt="Logo"></div>
      <div class="company-name">JULBERT PRINTING PRESS INC.</div>
    </div>
    <div class="auth-buttons">
      <a class="nav-item" href="auth_logout.php">Logout</a>
    </div>
  </div>
</div>

<aside class="admin-sidebar">
  <nav class="sb-nav">
    <a href="dashboard_admin.php" class="sb-link" data-match="dashboard_admin.php">Manage Order</a>
    <a href="products_manage.php" class="sb-link" data-match="products_manage.php,product_add.php,product_edit.php">Manage Product</a>
  </nav>
</aside>

<div class="wrap" style="margin-left:220px">
  <div class="top">
    <h2>Products</h2>
    <a class="btn" href="product_add.php">+ Add Product</a>
  </div>

  <table class="table">
    <thead>
      <tr><th>#</th><th>Image</th><th>Name</th><th>Base</th><th>Size</th><th>Material</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php
      $i=1;
      foreach ($hardcoded as $p):
        $name = $p['name'];
        $dbid = $map[$name] ?? 0;
      ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><img class="thumb" src="<?= htmlspecialchars($p['image']) ?>" alt=""></td>
        <td><?= htmlspecialchars($name) ?></td>
        <td>₱<?= number_format((float)$p['base'],2) ?></td>
        <td><?= htmlspecialchars($p['size']) ?></td>
        <td><?= htmlspecialchars($p['material']) ?></td>
        <td>
          <?php if ($dbid): ?>
            <a class="btn ghost" href="product_edit.php?id=<?= (int)$dbid ?>">Edit</a>
          <?php else: ?>
            <a class="btn ghost" href="product_edit.php?name=<?= urlencode($name) ?>">Edit</a>
          <?php endif; ?>
          <a class="btn danger" href="#" onclick="return false;" title="Protected">Delete</a>
        </td>
      </tr>
      <?php endforeach; ?>

      <?php foreach ($dbItems as $p): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><img class="thumb" src="<?= htmlspecialchars($p['image']) ?>" alt=""></td>
        <td><?= htmlspecialchars($p['name']) ?></td>
        <td>₱<?= number_format((float)$p['base'],2) ?></td>
        <td><?= htmlspecialchars($p['size']) ?></td>
        <td><?= htmlspecialchars($p['material']) ?></td>
        <td>
          <a class="btn ghost" href="product_edit.php?id=<?= (int)$p['id'] ?>">Edit</a>
          <a class="btn danger" href="product_delete.php?id=<?= (int)$p['id'] ?>" onclick="return confirm('Delete this product?')">Delete</a>
        </td>
      </tr>
      <?php endforeach; ?>

      <?php if ($i===1): ?>
      <tr><td colspan="7" class="empty">No products.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script src="dashboard_admin.js"></script>
</body>
</html>
