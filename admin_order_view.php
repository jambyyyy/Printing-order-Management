<?php
session_start();
include "config.php";

header('Content-Type: text/html; charset=UTF-8');

if (!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "admin") {
  header("Location: index.html");
  exit;
}

$oid = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($oid <= 0) { echo "No order selected."; exit; }

$qh = mysqli_query($conn, "
  SELECT o.order_id, o.order_date, o.total_amount, o.requested_delivery_date, o.rush_fee,
         c.full_name, c.email
  FROM `order` o
  LEFT JOIN customer c ON c.customer_id = o.customer_id
  WHERE o.order_id = {$oid}
  LIMIT 1
");
$header = $qh ? mysqli_fetch_assoc($qh) : null;

$items = mysqli_query($conn, "
  SELECT
    oi.order_item_id,
    oi.order_id,
    oi.quantity,
    oi.price,
    oi.file_path,
    p.service_name,
    s.size,
    s.material_type,
    s.finishing_option,
    s.color,
    s.type AS spec_type
  FROM order_item oi
  LEFT JOIN products p ON p.products_id = oi.products_id
  LEFT JOIN order_specification s ON s.order_id = oi.order_id
  WHERE oi.order_id = {$oid}
  ORDER BY oi.order_item_id ASC
");

function peso($n){ return "₱" . number_format((float)$n, 2); }
function web_path($rel) {
  $p = trim((string)$rel);
  if ($p === "") return "";
  if (strpos($p, 'uploads/') !== 0 && strpos($p, '/uploads/') === false) {
    $p = 'uploads/' . ltrim($p, '/');
  }
  $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
  return ($base === '' || $base === '.') ? '/' . ltrim($p, '/') : ($base . '/' . ltrim($p, '/'));
}

function category_label($service_name) {
  $s = strtolower((string)$service_name);

  if (strpos($s,'custom gifts') !== false || strpos($s,'custom gift') !== false || strpos($s,'calendar') !== false) {
    return 'Custom Gifts & Decor';
  }
  if (strpos($s,'flyer') !== false || strpos($s,'brochure') !== false) return 'Flyers & Brochure';
  if (strpos($s,'business card') !== false) return 'Business Cards';
  if (strpos($s,'sticker') !== false || strpos($s,'label') !== false) return 'Stickers & Labels';
  if (strpos($s,'banner') !== false || strpos($s,'tarpaulin') !== false || strpos($s,'sign') !== false) return 'Signs & Banners';
  if (strpos($s,'postcard') !== false) return 'Postcards';
  if (strpos($s,'invitation') !== false) return 'Invitations';
  if (strpos($s,'booklet') !== false || strpos($s,'catalog') !== false) return 'Booklet';
  return (string)$service_name;
}

function kind_label($service_name, $spec_type, $size, $finishing) {
  $service = strtolower((string)$service_name);

  if (strpos($service, 'roll label') !== false) return 'Roll Label';

  $type = trim((string)$spec_type);
  if ($type !== '') {
    $t = strtolower($type);
    if (in_array($t, ['square sticker','rectangle sticker','die-cut sticker','die cut sticker'])) {
      return 'Circle Sticker';
    }
    if ($t === 'brochure') return 'Brochure';
    if ($t === 'flyers')   return 'Flyers';
    return $type;
  }

  if (strpos($service,'sticker') !== false || strpos($service,'label') !== false) {
    return 'Circle Sticker';
  }

  if (strpos($service,'brochure') !== false) return 'Brochure';
  if (strpos($service,'flyer')    !== false) return 'Flyers';

  if (strpos($service,'business card') !== false) return 'Business Cards';
  if (strpos($service,'postcard')      !== false) return 'Postcards';
  if (strpos($service,'banner') !== false || strpos($service,'tarpaulin') !== false || strpos($service,'sign') !== false) return 'Tarpaulin';
  if (strpos($service,'invitation')    !== false) return 'Invitations';
  if (strpos($service,'calendar')      !== false) return 'Calendar';
  if (strpos($service,'booklet') !== false || strpos($service,'catalog') !== false) return 'Booklet';

  return '';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin — Order #JP-<?php echo str_pad($oid,6,'0',STR_PAD_LEFT); ?></title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="admin_order_view.css">
</head>
<body>
  <div class="wrap">
    <div class="card">
      <div class="head">
        <h1>Order #JP-<?php echo str_pad($oid,6,'0',STR_PAD_LEFT); ?></h1>
      </div>
      <div class="grid">
        <div><span class="muted">Customer:</span> <?php echo htmlspecialchars($header['full_name'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
        <div><span class="muted">Email:</span> <?php echo htmlspecialchars($header['email'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
        <div><span class="muted">Order Date:</span> <?php echo htmlspecialchars($header['order_date'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
        <div><span class="muted">Requested Delivery:</span> <?php echo htmlspecialchars($header['requested_delivery_date'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
        <div><span class="muted">Total:</span> <strong><?php echo peso(($header['total_amount'] ?? 0) + ($header['rush_fee'] ?? 0)); ?></strong></div>
      </div>
    </div>

    <div style="height:14px"></div>

    <div class="card">
      <table>
        <thead>
          <tr>
            <th style="width:30%">Product</th>
            <th style="width:10%">Quantity</th>
            <th style="width:30%">Specs</th>
            <th style="width:15%">Total</th>
            <th style="width:15%">Design</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($items && mysqli_num_rows($items) > 0): ?>
            <?php while ($it = mysqli_fetch_assoc($items)): ?>
              <tr>
                <td>
                  <?php
                    $kind = kind_label($it['service_name'], $it['spec_type'], $it['size'], $it['finishing_option']);
                    $left = category_label($it['service_name']);
                    $label = $left . ($kind ? ' - ' . $kind : '');
                    echo htmlspecialchars($label ?: '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                  ?>
                </td>
                <td><?php echo (int)$it['quantity']; ?></td>
                <td>
                  <?php
                    $parts = array();
                    if (!empty($it['size']))             $parts[] = htmlspecialchars($it['size'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    if (!empty($it['material_type']))    $parts[] = htmlspecialchars($it['material_type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    if (!empty($it['finishing_option'])) $parts[] = htmlspecialchars($it['finishing_option'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    if (!empty($it['color']))            $parts[] = htmlspecialchars($it['color'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    echo $parts ? implode(' • ', $parts) : '—';
                  ?>
                </td>
                <td><?php echo peso($it['price']); ?></td>
                <td>
                  <?php
                    $rel = trim((string)$it['file_path']);
                    if ($rel !== '') {
                      $url = web_path($rel);
                      echo '<a class="link" href="'.htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'" target="_blank">Open Design</a>';
                      if (preg_match('/\.(png|jpe?g|gif|webp|bmp)$/i', $rel)) {
                        echo '<div style="margin-top:6px"><img class="thumb" src="'.htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'" alt="Design"></div>';
                      }
                    } else {
                      echo '—';
                    }
                  ?>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="5" class="muted">No items found for this order.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
