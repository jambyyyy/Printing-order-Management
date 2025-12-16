<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "julbert_ordering";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) { die("DB connection failed"); }

$conn->set_charset('utf8mb4'); 
mysqli_query($conn, "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

date_default_timezone_set('Asia/Manila');
mysqli_query($conn, "SET time_zone = '+08:00'");
