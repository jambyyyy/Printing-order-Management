<?php
session_start();
require_once "config.php";
if (!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "admin") {
  header("Location: index.html"); exit;
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) { header("Location: products_manage.php"); exit; }

// Check if product is referenced by any order items
$refCount = 0;
if ($stmt = $conn->prepare("SELECT COUNT(*) FROM order_item WHERE products_id=?")) {
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $stmt->bind_result($refCount);
  $stmt->fetch();
  $stmt->close();
}

if ($refCount > 0) {
  // Cannot delete because of FK. Show friendly page.
  ?>
  <!doctype html>
  <html>
  <head>
    <meta charset="utf-8">
    <title>Cannot delete product</title>
    <link rel="stylesheet" href="dashboard_admin.css">
    <style>
      body{background:#f5f7fb}
      .wrap{max-width:760px;margin:60px auto;background:#fff;padding:24px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.06)}
      .actions{margin-top:16px;display:flex;gap:8px}
      .btn{background:#2563eb;color:#fff;padding:10px 14px;border-radius:10px;text-decoration:none;display:inline-block}
      .ghost{background:#f3f4f6;color:#111827}
    </style>
  </head>
  <body>
    <div class="wrap">
      <h2>Product is in use</h2>
      <p>This product is referenced by <strong><?= (int)$refCount ?></strong> order item(s), so it can’t be deleted.</p>
      <ul>
        <li><strong>Edit</strong> it to update details, or</li>
        <li><strong>Hide/rename</strong> it if you no longer want to sell it.</li>
      </ul>
      <div class="actions">
        <a class="btn ghost" href="products_manage.php">Back to Products</a>
        <a class="btn" href="product_edit.php?id=<?= (int)$id ?>">Edit this Product</a>
      </div>
    </div>
  </body>
  </html>
  <?php
  exit;
}

// Not referenced: delete image (optional) + product row
$img = null;
if ($stmt = $conn->prepare("SELECT image_path FROM products WHERE products_id=?")) {
  $stmt->bind_param("i",$id);
  $stmt->execute();
  $stmt->bind_result($img);
  $stmt->fetch();
  $stmt->close();
}
if ($img && is_file($img)) { @unlink($img); }

$stmt = $conn->prepare("DELETE FROM products WHERE products_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

header("Location: products_manage.php");
exit;
