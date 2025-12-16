<?php
session_start();
include __DIR__ . '/config.php';
if (!isset($mysqli) || !($mysqli instanceof mysqli)) {
    if (isset($conn) && $conn instanceof mysqli) {
        $mysqli = $conn;
    } else {
        $mysqli = new mysqli('localhost','root','','julbert_ordering');
        if ($mysqli->connect_errno) { http_response_code(500); exit; }
        $mysqli->set_charset('utf8mb4');
    }
}

$customer_id = $_SESSION['customer_id'] ?? null;
if (!$customer_id) { echo '<tr><td colspan="5">Please log in.</td></tr>'; exit; }

$sql = "
SELECT
  o.order_id,
  o.order_date,
  o.total_amount,
  COALESCE(o.rush_fee,0) AS rush_fee,
  COALESCE(ot.status, 'pending_admin') AS status,
  GROUP_CONCAT(DISTINCT p.service_name ORDER BY p.service_name SEPARATOR ', ') AS products
FROM `order` o
LEFT JOIN order_item oi   ON oi.order_id = o.order_id
LEFT JOIN products p      ON p.products_id = oi.products_id
LEFT JOIN (
  SELECT t1.order_id, t1.status
  FROM order_tracking t1
  JOIN (
    SELECT order_id, MAX(tracking_id) AS maxid
    FROM order_tracking
    GROUP BY order_id
  ) t2 ON t1.order_id = t2.order_id AND t1.tracking_id = t2.maxid
) ot ON ot.order_id = o.order_id
WHERE o.customer_id = ?
GROUP BY o.order_id, o.order_date, o.total_amount, rush_fee, ot.status
ORDER BY o.order_id DESC
LIMIT 25;
";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
  echo '<tr><td colspan="5">No orders.</td></tr>';
  exit;
}

while ($row = $res->fetch_assoc()) {
  $oid   = (int)$row['order_id'];
  $odate = htmlspecialchars($row['order_date']);
  $prods = htmlspecialchars($row['products'] ?: '—');
  $total = number_format((float)$row['total_amount'] + (float)$row['rush_fee'], 2);
  $stat  = htmlspecialchars($row['status']);

  echo "<tr>
          <td>#{$oid}</td>
          <td>{$odate}</td>
          <td>{$prods}</td>
          <td>₱{$total}</td>
          <td>{$stat}</td>
        </tr>";
}
