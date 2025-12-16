<?php
require_once "session.php";

if (!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "admin") {
  header("Location: index.html");
  exit;
}
