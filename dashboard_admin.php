<?php
session_start();
require_once "config.php";
if (!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "admin") {
  header("Location: index.html");
  exit;
}

$sql = "
  SELECT
    o.order_id,
    o.order_date,
    o.total_amount,
    COALESCE(o.rush_fee,0) AS rush_fee,
    COALESCE((
      SELECT t.status FROM order_tracking t
      WHERE t.order_id=o.order_id
      ORDER BY t.tracking_id DESC LIMIT 1
    ), 'pending_admin') AS status,
    COALESCE((
      SELECT t.tracking_id FROM order_tracking t
      WHERE t.order_id=o.order_id
      ORDER BY t.tracking_id DESC LIMIT 1
    ), 0) AS tracking_id,
    c.full_name AS customer_name,
    c.email     AS customer_email
  FROM `order` o
  LEFT JOIN customer c ON c.customer_id = o.customer_id
  ORDER BY o.order_date DESC, o.order_id DESC
  LIMIT 100
";
$orders = mysqli_query($conn, $sql);

$counts = ['pending_admin'=>0,'processing'=>0,'ready_for_pickup'=>0,'completed'=>0,'paid'=>0];
$totalRevenue = 0.00;
$rows = [];
if ($orders) {
  while ($r = mysqli_fetch_assoc($orders)) {
    $rows[] = $r;
    $s = strtolower(trim($r['status'] ?: 'pending_admin'));
    if (isset($counts[$s])) $counts[$s]++;
    $totalRevenue += (float)$r['total_amount'] + (float)($r['rush_fee'] ?? 0);
  }
}

$dailyIncome = 0.00;
$qDaily = mysqli_query($conn, "
  SELECT SUM(o.total_amount + COALESCE(o.rush_fee,0)) AS amt
  FROM `order` o
  WHERE DATE(o.order_date) = CURDATE()
    AND EXISTS (
      SELECT 1 FROM order_tracking t
      WHERE t.order_id = o.order_id
        AND UPPER(t.status) IN ('PAID','PROCESSING')
    )
");
if ($qDaily && ($r = mysqli_fetch_assoc($qDaily))) $dailyIncome = (float)$r['amt'];

$monthlyIncome = 0.00;
$qMonth = mysqli_query($conn, "
  SELECT SUM(o.total_amount + COALESCE(o.rush_fee,0)) AS amt
  FROM `order` o
  WHERE o.order_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
    AND o.order_date <= LAST_DAY(CURDATE())
    AND EXISTS (
      SELECT 1 FROM order_tracking t
      WHERE t.order_id = o.order_id
        AND UPPER(t.status) IN ('PAID','PROCESSING')
    )
");
if ($qMonth && ($r2 = mysqli_fetch_assoc($qMonth))) $monthlyIncome = (float)$r2['amt'];

function product_list(mysqli $db, $oid) {
  $list = [];
  $q = mysqli_query($db, "
    SELECT p.service_name, oi.quantity
    FROM order_item oi
    LEFT JOIN products p ON p.products_id = oi.products_id
    WHERE oi.order_id = ".(int)$oid."
    LIMIT 2
  ");
  if ($q) {
    while ($x = mysqli_fetch_assoc($q)) {
      $name = $x['service_name'] ?: '';
      $qty  = (int)$x['quantity'];
      $list[] = $qty > 0 ? "$name ($qty)" : $name;
    }
  }
  return $list ? implode(', ', $list) : '—';
}

function badge_class($s) {
  $s = strtolower($s);
  if ($s === 'processing')          return 'status-processing';
  if ($s === 'ready_for_pickup')    return 'status-processing';
  if ($s === 'completed')           return 'status-completed';
  if ($s === 'paid')                return 'status-completed';
  return 'status-pending';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin Panel</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="dashboard_admin.css?v=<?= time() ?>">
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

<div class="main-container">
  <div class="stats-grid">
    <div class="stat-card pending">
      <div class="stat-value"><?= (int)$counts['pending_admin'] ?></div>
      <div class="stat-label">Pending Orders</div>
    </div>
    <div class="stat-card processing">
      <div class="stat-value"><?= (int)$counts['processing'] ?></div>
      <div class="stat-label">Processing Orders</div>
    </div>
    <div class="stat-card completed">
      <div class="stat-value"><?= (int)$counts['ready_for_pickup'] ?></div>
      <div class="stat-label">Ready for Pick-Up</div>
    </div>
    <div class="stat-card revenue">
      <div class="stat-value">₱<?= number_format($totalRevenue, 2) ?></div>
      <div class="stat-label">Total Revenue</div>
    </div>
    <div class="stat-card revenue">
      <div class="stat-value">₱<?= number_format($dailyIncome, 2) ?></div>
      <div class="stat-label">Daily Income</div>
    </div>
    <div class="stat-card revenue">
      <div class="stat-value">₱<?= number_format($monthlyIncome, 2) ?></div>
      <div class="stat-label">Monthly Income</div>
    </div>
  </div>

  <div class="export-bar">
    <div class="export-row">
      <div class="export-title">Export Report</div>
      <label class="export-opt"><input type="radio" name="exp_mode" value="today" checked><span>Today</span></label>
      <label class="export-opt"><input type="radio" name="exp_mode" value="month"><span>This Month</span></label>
      <input type="date" id="exp_date" class="exp-input" value="<?= date('Y-m-d') ?>">
      <input type="month" id="exp_month" class="exp-input" value="<?= date('Y-m') ?>" style="display:none">
      <button type="button" id="btnExport" class="btn-export">Export PDF</button>
    </div>
  </div>

  <div class="orders-section">
    <div class="section-header">
      <div class="section-title">Order Management</div>
      <div class="filter-controls">
        <input class="search-input" type="search" placeholder="Search orders…" oninput="filterOrders(this.value)">
      </div>
    </div>

    <div class="orders-table-container">
      <table class="orders-table" id="ordersTable">
        <thead>
          <tr>
            <th>Order No.</th>
            <th>Tracking ID</th>
            <th>Customer</th>
            <th>Date</th>
            <th>Products</th>
            <th>Total</th>
            <th>Status</th>
            <th style="text-align:center">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($rows): foreach ($rows as $r):
            $oid    = (int)$r['order_id'];
            $odate  = htmlspecialchars(date("M d, Y", strtotime($r['order_date'])));
            $totalWithRush = (float)$r['total_amount'] + (float)($r['rush_fee'] ?? 0);
            $total  = number_format($totalWithRush, 2);
            $status = $r['status'] ?: 'pending_admin';
            $prod   = htmlspecialchars(product_list($conn, $oid));
            $cust   = htmlspecialchars($r['customer_name'] ?: '—');
            $email  = htmlspecialchars($r['customer_email'] ?: '');
            $badge  = badge_class($status);
            $tid    = (int)($r['tracking_id'] ?? 0);
          ?>
          <tr>
            <td>JP-<?= str_pad($oid, 6, '0', STR_PAD_LEFT) ?></td>
            <td><?= $tid ? 'TID-' . $tid : '—' ?></td>
            <td>
              <div class="customer-info">
                <span class="customer-name"><?= $cust ?></span>
                <?php if ($email): ?><span class="customer-email"><?= $email ?></span><?php endif; ?>
              </div>
            </td>
            <td><?= $odate ?></td>
            <td><div class="product-list"><?= $prod ?></div></td>
            <td>₱<?= $total ?></td>
            <td><span class="status-badge <?= $badge ?>"><?= strtoupper(str_replace('_',' ', $status)) ?></span></td>
            <td>
              <div class="action-buttons">
                <button type="button" class="btn-action btn-edit" onclick="openEdit(<?= $oid ?>,'<?= htmlspecialchars(strtolower($status), ENT_QUOTES) ?>')">Edit</button>
                <button type="button" class="btn-action btn-view" onclick="openView(<?= $oid ?>)">View</button>
              </div>
            </td>
          </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="8" style="text-align:center;padding:24px">No orders found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal-overlay" id="editModal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Update Order Status</h3>
      <button type="button" class="modal-close" onclick="closeEdit()">×</button>
    </div>
    <div class="modal-body">
      <form method="post" action="admin_update_status.php">
        <input type="hidden" name="order_id" id="edit_order_id">
        <label class="form-label" for="edit_status">New Status</label>
        <select class="form-input" name="status" id="edit_status" required>
          <option value="processing">PROCESSING</option>
          <option value="ready_for_pickup">READY FOR PICK-UP</option>
          <option value="completed">COMPLETED</option>
          <option value="paid">PAID</option>
        </select>
        <div class="modal-footer">
          <button type="button" class="btn-secondary" onclick="closeEdit()">Cancel</button>
          <button type="submit" class="btn-primary">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal-overlay" id="viewModal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Order Details</h3>
      <button type="button" class="modal-close" onclick="closeView()">×</button>
    </div>
    <div class="modal-body" id="viewModalBody">
      <div style="padding:10px;opacity:.7">Loading…</div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn-secondary" onclick="closeView()">Close</button>
    </div>
  </div>
</div>

<script src="dashboard_admin.js?v=<?= time() ?>"></script>
</body>
</html>
