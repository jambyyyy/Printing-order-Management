<?php
include "session.php";
include "config.php";

$full_name = isset($_POST["full_name"]) ? trim($_POST["full_name"]) : "";
$username  = isset($_POST["username"])  ? trim($_POST["username"])  : "";
$email     = isset($_POST["email"])     ? trim($_POST["email"])     : "";
$password  = isset($_POST["password"])  ? $_POST["password"]        : "";
$contact   = isset($_POST["contact_number"]) ? trim($_POST["contact_number"]) : "";

if ($full_name==="" || $username==="" || $email==="" || $password==="") {
  $_SESSION["flash_error"] = "All fields are required.";
  header("Location: index.html"); exit;
}

$eFull = mysqli_real_escape_string($conn, $full_name);
$eUser = mysqli_real_escape_string($conn, $username);
$eMail = mysqli_real_escape_string($conn, $email);
$eCont = mysqli_real_escape_string($conn, $contact);
$hash  = mysqli_real_escape_string($conn, password_hash($password, PASSWORD_DEFAULT));

$dupe = mysqli_query($conn, "SELECT customer_id FROM customer WHERE email='$eMail' OR username='$eUser' LIMIT 1");
if ($dupe && mysqli_num_rows($dupe)>0) {
  $_SESSION["flash_error"] = "Account already exists.";
  header("Location: index.html"); exit;
}

$q = "INSERT INTO customer (email, full_name, password, contact_number, username)
      VALUES ('$eMail', '$eFull', '$hash', ".($eCont===""?"NULL":"'".$eCont."'").", '$eUser')";
if (mysqli_query($conn, $q)) {
  $cid = mysqli_insert_id($conn);
  $_SESSION["user"] = array("role"=>"customer", "customer_id"=>$cid, "full_name"=>$full_name, "email"=>$email, "username"=>$username);
  header("Location: dashboard_julbert.html"); exit;
}

$_SESSION["flash_error"] = "Registration failed.";
header("Location: index.html"); exit;
