<?php
session_start();
require_once "config.php";
if (!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "admin") { header("Location: index.html"); exit; }

ini_set('memory_limit','512M');
set_time_limit(120);
mysqli_query($conn, "SET time_zone = '+08:00'");

$scope = isset($_GET['scope']) ? strtolower(trim($_GET['scope'])) : 'daily';
$from  = isset($_GET['from']) ? $_GET['from'] : null;
$to    = isset($_GET['to'])   ? $_GET['to']   : null;

$today = date('Y-m-d');
if ($scope === 'monthly') {
  $start = date('Y-m-01');
  $end   = date('Y-m-t');
} elseif ($scope === 'range') {
  $start = (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$from) ? $from : $today);
  $end   = (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$to)   ? $to   : $today);
  if ($start > $end) { $tmp=$start; $start=$end; $end=$tmp; }
} else {
  $start = $today;
  $end   = $today;
}

$start_sql = $conn->real_escape_string($start);
$end_sql   = $conn->real_escape_string($end);

$sql = "
  SELECT 
    o.order_id,
    o.order_date,
    o.total_amount,
    COALESCE(o.rush_fee,0) AS rush_fee,
    c.full_name AS customer_name,
    COALESCE((
      SELECT t.status 
      FROM order_tracking t 
      WHERE t.order_id = o.order_id 
      ORDER BY t.tracking_id DESC 
      LIMIT 1
    ), 'PENDING_ADMIN') AS latest_status
  FROM `order` o
  LEFT JOIN customer c ON c.customer_id = o.customer_id
  WHERE o.order_date >= '{$start_sql}' AND o.order_date <= '{$end_sql}'
    AND EXISTS (
      SELECT 1 
      FROM order_tracking x
      WHERE x.order_id = o.order_id
        AND UPPER(x.status) IN ('PAID','PROCESSING')
    )
  ORDER BY o.order_date ASC, o.order_id ASC
";
$res = mysqli_query($conn, $sql);

$rows = [];
$total_orders = 0;
$total_amount = 0.00;
$peso = '&#8369;';

if ($res) {
  while ($r = mysqli_fetch_assoc($res)) {
    $rows[] = $r;
    $total_orders++;
    $total_amount += (float)$r['total_amount'] + (float)$r['rush_fee'];
  }
}

$range_label = ($scope === 'daily')
  ? date('F j, Y', strtotime($start))
  : (($scope === 'monthly')
      ? date('F Y', strtotime($start))
      : (date('M j, Y', strtotime($start)) . " — " . date('M j, Y', strtotime($end)))
    );

$rows_html = '';
if ($rows) {
  foreach ($rows as $r) {
    $oid   = (int)$r['order_id'];
    $no    = 'JP-' . str_pad($oid, 6, '0', STR_PAD_LEFT);
    $date  = htmlspecialchars(date('M d, Y', strtotime($r['order_date'])));
    $cust  = htmlspecialchars($r['customer_name'] ?: '—');
    $stat  = strtoupper(str_replace('_', ' ', $r['latest_status']));
    $amt   = (float)$r['total_amount'] + (float)$r['rush_fee'];
    $amtF  = $peso . number_format($amt, 2);
    $rows_html .= "
      <tr>
        <td>{$no}</td>
        <td>{$date}</td>
        <td>{$cust}</td>
        <td>{$stat}</td>
        <td class=\"right\">{$amtF}</td>
      </tr>
    ";
  }
} else {
  $rows_html = '<tr><td colspan="5" class="empty">No records for this period.</td></tr>';
}

$total_html = $peso . number_format($total_amount, 2);
$count_html = number_format($total_orders);

$css_path = __DIR__ . '/export_report.css';
$css = file_exists($css_path) ? file_get_contents($css_path) : '';

$html = "
<!DOCTYPE html>
<html>
<head>
<meta charset='utf-8'>
<style>{$css}</style>
</head>
<body>
  <div class='hdr'>
    <div>
      <div class='h-title'>Sales Report</div>
      <div class='h-sub'>Period: {$range_label}</div>
    </div>
    <div class='h-sub'>Generated: ".date('M d, Y H:i')."</div>
  </div>

  <div class='summary'>
    <div class='card'><h3>Total Orders</h3><div class='val'>{$count_html}</div></div>
    <div class='card'><h3>Total Amount</h3><div class='val'>{$total_html}</div></div>
    <div class='card'><h3>Criteria</h3><div>Includes any order with a history status of PAID or PROCESSING within the period.</div></div>
  </div>

  <table class='tbl'>
    <thead>
      <tr>
        <th>Order No.</th>
        <th>Date</th>
        <th>Customer</th>
        <th>Latest Status</th>
        <th class='right'>Total</th>
      </tr>
    </thead>
    <tbody>
      {$rows_html}
    </tbody>
  </table>

  <div class='footer'>© ".date('Y')." Julbert Printing</div>
</body>
</html>
";

if (!class_exists('Dompdf\Dompdf')) {
    $composerAutoload = __DIR__ . '/vendor/autoload.php';
    if (is_file($composerAutoload)) {
        require $composerAutoload;
    }
}
if (!class_exists('Dompdf\Dompdf')) {
    $manualAutoload = __DIR__ . '/dompdf/autoload.inc.php';
    if (is_file($manualAutoload)) {
        require $manualAutoload;
    }
}
if (!class_exists('Dompdf\Dompdf')) {
    $psr4Autoloader = __DIR__ . '/dompdf/src/Autoloader.php';
    if (is_file($psr4Autoloader)) {
        require $psr4Autoloader;
        if (class_exists('Dompdf\Autoloader')) {
            \Dompdf\Autoloader::register();
        }
    }
}
if (!class_exists('Dompdf\Dompdf')) {
    header('Content-Type: text/html; charset=UTF-8');
    echo "<p style='font-family:sans-serif'>Dompdf is not installed. Put Dompdf under <code>dompdf/</code> or install via Composer.</p>";
    exit;
}

use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->setChroot(__DIR__);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream('sales-report-'. $scope .'-'. date('Ymd-His') .'.pdf', ['Attachment' => true]);
