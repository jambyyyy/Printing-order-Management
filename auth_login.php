<?php
include "session.php";
include "config.php";

$userOrEmail = isset($_POST["email"]) && $_POST["email"] !== "" ? $_POST["email"] : "";
$password    = isset($_POST["password"]) ? $_POST["password"] : "";

if ($userOrEmail === "" || $password === "") {
  header("Location: index.html?login_error=missing");
  exit;
}

$esc = mysqli_real_escape_string($conn, $userOrEmail);

$ra = mysqli_query($conn, "SELECT admin_id, username, password FROM admin WHERE username='$esc' LIMIT 1");
if ($ra && mysqli_num_rows($ra) === 1) {
  $a = mysqli_fetch_assoc($ra);
  if (password_verify($password, $a["password"])) {
    $_SESSION["user"] = array("role"=>"admin", "admin_id"=>$a["admin_id"], "username"=>$a["username"]);
    header("Location: dashboard_admin.php"); 
    exit;
  }
}

$rc = mysqli_query($conn, "SELECT customer_id, email, full_name, password, username 
                           FROM customer 
                           WHERE email='$esc' OR username='$esc' 
                           LIMIT 1");
if ($rc && mysqli_num_rows($rc) === 1) {
  $c = mysqli_fetch_assoc($rc);
  if (password_verify($password, $c["password"])) {
    $_SESSION["user"] = array(
      "role"=>"customer",
      "customer_id"=>$c["customer_id"],
      "full_name"=>$c["full_name"],
      "email"=>$c["email"],
      "username"=>$c["username"]
    );
    header("Location: dashboard_julbert.html");
    exit;
  }
}

header("Location: index.html?login_error=invalid");
exit;
