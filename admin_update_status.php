<?php
session_start();
include "config.php";
if (!isset($_SESSION["user"]) || $_SESSION["user"]["role"]!=="admin") { header("Location: index.html"); exit; }

$order_id = isset($_POST["order_id"]) ? intval($_POST["order_id"]) : 0;
$status   = isset($_POST["status"])   ? trim($_POST["status"])     : "";

if ($order_id<=0 || $status==="") {
  $_SESSION["flash_error"] = "Missing data.";
  header("Location: dashboard_admin.php"); exit;
}

$e = mysqli_real_escape_string($conn, $status);
mysqli_query($conn, "INSERT INTO order_tracking (order_id, status) VALUES ($order_id, '$e')");

$_SESSION["flash_success"] = "Order #$order_id status set to ".strtoupper($status).".";
header("Location: dashboard_admin.php");
exit;
