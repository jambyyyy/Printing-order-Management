<?php
session_start();
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['customer_id'])) { http_response_code(403); exit; }

$cid = (int)$_SESSION['customer_id'];
$oid = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($oid <= 0) { http_response_code(400); exit; }

$q = mysqli_query($conn, "
  SELECT 
    o.order_id,
    o.order_date,
    o.total_amount,
    COALESCE(o.rush_fee,0) AS rush_fee,
    o.requested_delivery_date,
    c.full_name,
    (SELECT t.tracking_id FROM order_tracking t 
      WHERE t.order_id=o.order_id ORDER BY t.tracking_id DESC LIMIT 1) AS tracking_id,
    (SELECT t.status FROM order_tracking t 
      WHERE t.order_id=o.order_id ORDER BY t.tracking_id DESC LIMIT 1) AS status
  FROM `order` o
  LEFT JOIN customer c ON c.customer_id = o.customer_id
  WHERE o.order_id = {$oid} AND o.customer_id = {$cid}
  LIMIT 1
");
$h = $q ? mysqli_fetch_assoc($q) : null;
if (!$h) { http_response_code(404); exit; }

$items = mysqli_query($conn, "
  SELECT 
    p.service_name,
    oi.quantity,
    oi.price,
    s.size,
    s.material_type,
    s.finishing_option,
    s.color,
    s.type
  FROM order_item oi
  LEFT JOIN products p ON p.products_id = oi.products_id
  LEFT JOIN order_specification s ON s.order_id = oi.order_id
  WHERE oi.order_id = {$oid}
  ORDER BY oi.order_item_id ASC
");

function peso($n){ return '₱' . number_format((float)$n, 2); }

$total_with_rush = (float)$h['total_amount'] + (float)$h['rush_fee'];
?>
<div style="padding:16px">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
    <div style="font-size:18px;font-weight:700">Receipt</div>
    <div style="opacity:.8">JP-<?php echo str_pad($h['order_id'],6,'0',STR_PAD_LEFT); ?></div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px 16px;margin-bottom:14px">
    <div><strong>Tracking ID:</strong> <?php echo (int)($h['tracking_id'] ?? 0); ?></div>
    <div><strong>Order ID:</strong> <?php echo (int)$h['order_id']; ?></div>
    <div><strong>Date of Order:</strong> <?php echo htmlspecialchars($h['order_date'] ?? ''); ?></div>
    <div><strong>Requested Delivery:</strong> <?php echo htmlspecialchars($h['requested_delivery_date'] ?? ''); ?></div>
    <div><strong>Status:</strong> <?php echo htmlspecialchars($h['status'] ?? ''); ?></div>
    <div><strong>Total:</strong> <?php echo peso($total_with_rush); ?></div>
  </div>

  <div style="overflow:auto;border:1px solid #eee;border-radius:8px">
    <table style="width:100%;border-collapse:collapse">
      <thead>
        <tr style="background:#f7f7f7">
          <th style="text-align:left;padding:10px;border-bottom:1px solid #eee">Product</th>
          <th style="text-align:left;padding:10px;border-bottom:1px solid #eee">Specifications</th>
          <th style="text-align:right;padding:10px;border-bottom:1px solid #eee">Qty</th>
          <th style="text-align:right;padding:10px;border-bottom:1px solid #eee">Line Total</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($items && mysqli_num_rows($items)>0): ?>
          <?php while($it = mysqli_fetch_assoc($items)): 
            $spec = [];
            if (!empty($it['size'])) $spec[] = $it['size'];
            if (!empty($it['material_type'])) $spec[] = $it['material_type'];
            if (!empty($it['finishing_option'])) $spec[] = $it['finishing_option'];
            if (!empty($it['color'])) $spec[] = $it['color'];
            if (!empty($it['type'])) $spec[] = $it['type'];
          ?>
          <tr>
            <td style="padding:10px;border-bottom:1px solid #f0f0f0"><?php echo htmlspecialchars($it['service_name'] ?: ''); ?></td>
            <td style="padding:10px;border-bottom:1px solid #f0f0f0"><?php echo $spec ? htmlspecialchars(implode(' • ', $spec)) : '—'; ?></td>
            <td style="padding:10px;border-bottom:1px solid #f0f0f0;text-align:right"><?php echo (int)$it['quantity']; ?></td>
            <td style="padding:10px;border-bottom:1px solid #f0f0f0;text-align:right"><?php echo peso($it['price']); ?></td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="4" style="padding:12px;text-align:center">No items.</td></tr>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="3" style="padding:10px;text-align:right">Product Cost</td>
          <td style="padding:10px;text-align:right"><?php echo peso((float)$h['total_amount']); ?></td>
        </tr>
        <tr>
          <td colspan="3" style="padding:10px;text-align:right">Rush Fee</td>
          <td style="padding:10px;text-align:right"><?php echo peso((float)$h['rush_fee']); ?></td>
        </tr>
        <tr>
          <td colspan="3" style="padding:10px;text-align:right;font-weight:700">Total</td>
          <td style="padding:10px;text-align:right;font-weight:700"><?php echo peso($total_with_rush); ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
</div>
