<?php
session_start();
require_once 'config.php';
if (!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "admin") { header("Location: index.html"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['service_name'] ?? '');
  $base = floatval($_POST['base_price'] ?? 0);
  $sizes_text = trim($_POST['size'] ?? '');       
  $blocks_text = trim($_POST['materials'] ?? '');  

  $img = null;
  if (!empty($_FILES['image_path']['name'])) {
    $dir = 'photos/'; @mkdir($dir,0777,true);
    $fn  = time().'_'.preg_replace('/[^A-Za-z0-9._-]/','_',$_FILES['image_path']['name']);
    if (move_uploaded_file($_FILES['image_path']['tmp_name'], $dir.$fn)) $img = $dir.$fn;
  }

  $stmt = $conn->prepare("INSERT INTO products (admin_id, service_name, base_price, size, materials, image_path) VALUES (1,?,?,?,?,?)");
  $stmt->bind_param("sdsss", $name, $base, $sizes_text, $blocks_text, $img);
  $stmt->execute(); $stmt->close();

  header("Location: products_manage.php"); exit;
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Add Product</title>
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
  <h2>Add Product</h2>

  <form method="post" enctype="multipart/form-data" class="form" id="prodForm">
    <label>Product Name<input name="service_name" required placeholder="e.g. Custom Sticker"></label>

    <div class="row" style="grid-template-columns:1fr 1fr">
      <label>Base Price<input name="base_price" type="number" step="0.01" value="0" required></label>
      <label>Image<input type="file" name="image_path" accept=".png,.jpg,.jpeg,.webp"></label>
    </div>

    <div class="spec-card" id="sec-size">
      <div class="spec-head"><div class="spec-title">Sizes (each needs a base price)</div></div>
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
      <button class="btn" type="submit">Save Product</button>
    </div>
  </form>
</div>

<script>
function el(tag,cls){var e=document.createElement(tag); if(cls) e.className=cls; return e;}
function addRow(kind, labelVal, priceVal){
  var box = document.getElementById("rows-"+kind);
  var r = el('div','row');
  var t = el('input'); t.type='text'; t.placeholder='e.g. 3" Circle'; t.value=labelVal||'';
  var p = el('input'); p.type='number'; p.step='0.01'; p.placeholder='Price'; p.value=priceVal||'';
  var b = el('button','btn-mini btn danger'); b.type='button'; b.textContent='Remove';
  b.onclick=function(){ r.parentNode.removeChild(r); };
  r.appendChild(t); r.appendChild(p); r.appendChild(b);
  box.appendChild(r);
}
["size","type","material","finish","sides"].forEach(function(k){ addRow(k); });

document.getElementById('prodForm').addEventListener('submit', function(ev){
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
