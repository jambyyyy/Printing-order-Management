<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
function require_login_or_redirect($to = "index.html") {
  if (!isset($_SESSION["user"])) {
    header("Location: ".$to);
    exit;
  }
}
