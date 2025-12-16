<?php
session_start();
require_once 'config.php';
if (!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "admin") { header("Location: index.html"); exit; }

$id   = isset($_GET['id'])   ? (int)$_GET['id']   : 0;
$nameQ= isset($_GET['name']) ? trim($_GET['name']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $pid   = (int)($_POST['products_id'] ?? 0);
  $pname = trim($_POST['service_name'] ?? '');
  $base  = (float)($_POST['base_price'] ?? 0);
  $sizes_text = trim($_POST['size'] ?? '');
  $blocks_text= trim($_POST['materials'] ?? '');
  $img_sql = ""; $img_val = null;

  if (!empty($_FILES['image_path']['name'])) {
    $dir = 'photos/'; @mkdir($dir,0777,true);
    $fn  = time().'_'.preg_replace('/[^A-Za-z0-9._-]/','_',$_FILES['image_path']['name']);
    if (move_uploaded_file($_FILES['image_path']['tmp_name'], $dir.$fn)) { $img_sql = ", image_path=?"; $img_val = $dir.$fn; }
  }

  if ($pid > 0) {
    if ($img_sql) {
      $stmt = $conn->prepare("UPDATE products SET service_name=?, base_price=?, size=?, materials=? $img_sql WHERE products_id=?");
      $stmt->bind_param("sdsssi", $pname, $base, $sizes_text, $blocks_text, $img_val, $pid);
    } else {
      $stmt = $conn->prepare("UPDATE products SET service_name=?, base_price=?, size=?, materials=? WHERE products_id=?");
      $stmt->bind_param("sdssi", $pname, $base, $sizes_text, $blocks_text, $pid);
    }
    $stmt->execute(); $stmt->close();
  } else {
    $exist_id = 0;
    $chk = $conn->prepare("SELECT products_id FROM products WHERE service_name=? LIMIT 1");
    $chk->bind_param("s",$pname); $chk->execute();
    $chk->bind_result($exist_id); $chk->fetch(); $chk->close();

    if ($exist_id) {
      if ($img_sql) {
        $stmt = $conn->prepare("UPDATE products SET base_price=?, size=?, materials=? $img_sql WHERE products_id=?");
        $stmt->bind_param("dsssi", $base, $sizes_text, $blocks_text, $img_val, $exist_id);
      } else {
        $stmt = $conn->prepare("UPDATE products SET base_price=?, size=?, materials=? WHERE products_id=?");
        $stmt->bind_param("dssi", $base, $sizes_text, $blocks_text, $exist_id);
      }
      $stmt->execute(); $stmt->close();
    } else {
      if ($img_sql) {
        $stmt = $conn->prepare("INSERT INTO products (admin_id, service_name, base_price, size, materials, image_path) VALUES (1,?,?,?,?,?)");
        $stmt->bind_param("sdsss", $pname, $base, $sizes_text, $blocks_text, $img_val);
      } else {
        $stmt = $conn->prepare("INSERT INTO products (admin_id, service_name, base_price, size, materials) VALUES (1,?,?,?,?)");
        $stmt->bind_param("sdss", $pname, $base, $sizes_text, $blocks_text);
      }
      $stmt->execute(); $stmt->close();
    }
  }

  header("Location: products_manage.php"); exit;
}

$service_name = ""; $base_price = 0; $sizes_text = ""; $blocks_text = ""; $image_path = "";
$editing_name = ""; $editing_id = 0;

if ($id > 0) {
  $stmt = $conn->prepare("SELECT products_id, service_name, base_price, size, materials, image_path FROM products WHERE products_id=?");
  $stmt->bind_param("i",$id); $stmt->execute();
  $stmt->bind_result($editing_id,$service_name,$base_price,$sizes_text,$blocks_text,$image_path);
  $stmt->fetch(); $stmt->close();
} else {
  $editing_name = $nameQ;
  $stmt = $conn->prepare("SELECT products_id, base_price, size, materials, image_path FROM products WHERE service_name=? LIMIT 1");
  $stmt->bind_param("s",$editing_name); $stmt->execute();
  $stmt->bind_result($editing_id,$base_price,$sizes_text,$blocks_text,$image_path);
  if ($stmt->fetch()) {
    $service_name = $editing_name;
  } else {
    $service_name = $editing_name;
    $base_price = 0; $sizes_text = ""; $blocks_text = ""; $image_path = "";
  }
  $stmt->close();
}

function parse_block($txt, $header){
  $txt = $txt ?? '';
  $lines = preg_split("/\\r?\\n/", $txt);
  $out = [];
  $mode = '';
  foreach ($lines as $ln){
    $ln = trim($ln);
    if ($ln === '') continue;
    $u = strtoupper($ln);
    if (in_array($u, ['SIZE:','TYPE:','MATERIAL:','FINISH:','SIDES:'])) {
      $mode = rtrim($u,':'); continue;
    }
    if ($mode === $header) $out[] = $ln;
  }
  return $out;
}
$sizes_arr = array_filter(preg_split("/\\r?\\n/", (string)$sizes_text));
$type_arr  = parse_block($blocks_text,'TYPE');
$mat_arr   = parse_block($blocks_text,'MATERIAL');
$fin_arr   = parse_block($blocks_text,'FINISH');
$side_arr  = parse_block($blocks_text,'SIDES');
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Edit Product</title>
<link rel="stylesheet" href="dashboard_admin.css">
<link rel="stylesheet" href="admin_products.css">
<style>
.spec-card{background:#fff;border-radius:12px;box-shadow:0 1px 3px rgba(0,0,0,.06);padding:16px;margin:12px 0}
.spec-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px}
.spec-title{font-weight:700}
.rows{display:grid;gap:8px}
.row{display:grid;grid-template-columns:1fr 140px 80px;gap:8px}
.row input{height:38px}
.row .btn-mini{height:38px}
.addline{margin-top:8px}
.note{opacity:.75;font-size:.9rem;margin-top:6px}
.preview img{max-height:80px;border-radius:10px}
</style>
</head>
<body>
<div class="header">
  <div class="container">
    <div class="logo-section">
      <div class="logo"><img src="photos/logo.jpg" alt="Logo"></div>
      <div class="company-name">JULBERT PRINTING PRESS INC.</div>
    </div>
    <div class="auth-buttons"><a class="nav-item" href="auth_logout.php">Logout</a></div>
  </div>
</div>

<aside class="admin-sidebar">
  <nav class="sb-nav">
    <a href="dashboard_admin.php" class="sb-link" data-match="dashboard_admin.php">Manage Order</a>
    <a href="products_manage.php" class="sb-link" data-match="products_manage.php,product_add.php,product_edit.php">Manage Product</a>
  </nav>
</aside>

<div class="wrap narrow" style="margin-left:220px;max-width:900px">
  <h2>Edit Product <?= $editing_id ? "#".$editing_id : htmlspecialchars($service_name) ?></h2>

  <form method="post" enctype="multipart/form-data" class="form" id="prodForm">
    <input type="hidden" name="products_id" value="<?= (int)$editing_id ?>">

    <label>Product Name
      <input name="service_name" value="<?= htmlspecialchars($service_name) ?>" required <?= $editing_name ? '' : '' ?>>
    </label>

    <div class="row" style="grid-template-columns:1fr 1fr">
      <label>Base Price
        <input name="base_price" type="number" step="0.01" value="<?= htmlspecialchars($base_price) ?>" required>
      </label>
      <label>Replace Image
        <input type="file" name="image_path" accept=".png,.jpg,.jpeg,.webp">
      </label>
    </div>
    <?php if ($image_path): ?><div class="preview"><img src="<?= htmlspecialchars($image_path) ?>"></div><?php endif; ?>

    <div class="spec-card" id="sec-size">
      <div class="spec-head"><div class="spec-title">Sizes (Label|Price per line)</div></div>
      <div class="rows" id="rows-size"></div>
      <div><button type="button" class="btn addline" onclick="addRow('size')">+ Add size</button></div>
      <div class="note">Saved in <strong>size</strong> column as lines: <code>Label|Price</code></div>
    </div>

    <div class="spec-card" id="sec-type">
      <div class="spec-head"><div class="spec-title">Type choices (+ price)</div></div>
      <div class="rows" id="rows-type"></div>
      <div><button type="button" class="btn addline" onclick="addRow('type')">+ Add type</button></div>
    </div>

    <div class="spec-card" id="sec-material">
      <div class="spec-head"><div class="spec-title">Material choices (+ price)</div></div>
      <div class="rows" id="rows-material"></div>
      <div><button type="button" class="btn addline" onclick="addRow('material')">+ Add material</button></div>
    </div>

    <div class="spec-card" id="sec-finish">
      <div class="spec-head"><div class="spec-title">Finish choices (+ price)</div></div>
      <div class="rows" id="rows-finish"></div>
      <div><button type="button" class="btn addline" onclick="addRow('finish')">+ Add finish</button></div>
    </div>

    <div class="spec-card" id="sec-sides">
      <div class="spec-head"><div class="spec-title">Sides/Color choices (+ price)</div></div>
      <div class="rows" id="rows-sides"></div>
      <div><button type="button" class="btn addline" onclick="addRow('sides')">+ Add side</button></div>
    </div>

    <input type="hidden" name="size" id="compiled_sizes">
    <input type="hidden" name="materials" id="compiled_blocks">

    <div class="actions">
      <a class="btn ghost" href="products_manage.php">Cancel</a>
      <button class="btn" type="submit">Save</button>
    </div>
  </form>
</div>

<script>
function el(tag,cls){var e=document.createElement(tag); if(cls) e.className=cls; return e;}
function addRow(kind, labelVal, priceVal){
  var box = document.getElementById("rows-"+kind);
  var r = el('div','row');
  var t = el('input'); t.type='text'; t.placeholder='Label'; t.value=labelVal||'';
  var p = el('input'); p.type='number'; p.step='0.01'; p.placeholder='Price'; p.value=priceVal||'';
  var b = el('button','btn-mini btn danger'); b.type='button'; b.textContent='Remove';
  b.onclick=function(){ r.parentNode.removeChild(r); };
  r.appendChild(t); r.appendChild(p); r.appendChild(b);
  box.appendChild(r);
}
(function preload(){
  var sizes = <?php echo json_encode(array_values($sizes_arr)); ?>;
  var type  = <?php echo json_encode(array_values($type_arr)); ?>;
  var mat   = <?php echo json_encode(array_values($mat_arr)); ?>;
  var fin   = <?php echo json_encode(array_values($fin_arr)); ?>;
  var side  = <?php echo json_encode(array_values($side_arr)); ?>;

  function fill(kind, arr){
    if (!arr || !arr.length){ addRow(kind); return; }
    arr.forEach(function(line){
      var parts = String(line).split('|');
      addRow(kind, parts[0]||'', parts[1]||'');
    });
  }
  fill('size', sizes);
  fill('type', type);
  fill('material', mat);
  fill('finish', fin);
  fill('sides', side);
})();

document.getElementById('prodForm').addEventListener('submit', function(){
  var sizes = [], parts = [];
  function collect(kind, header){
    var rows = document.querySelectorAll('#rows-'+kind+' .row');
    var out=[];
    rows.forEach(function(r){
      var label = r.children[0].value.trim();
      var price = r.children[1].value.trim();
      if(label!==""){
        out.push(label + '|' + (price===""? '0' : price));
      }
    });
    if (kind==='size') { sizes = out; }
    else { parts.push(header + ':\n' + out.join('\n')); }
  }
  collect('size','SIZE');
  collect('type','TYPE');
  collect('material','MATERIAL');
  collect('finish','FINISH');
  collect('sides','SIDES');

  document.getElementById('compiled_sizes').value = sizes.join('\n');
  document.getElementById('compiled_blocks').value = parts.join('\n');
});
</script>
<script src="dashboard_admin.js"></script>
</body>
</html>
