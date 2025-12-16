<?php
$rel = '';

if (isset($_FILES['file_path']) && $_FILES['file_path']['error'] === UPLOAD_ERR_OK) {
  $name = $_FILES['file_path']['name'];
  $tmp  = $_FILES['file_path']['tmp_name'];

  $clean = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
  $ext   = pathinfo($clean, PATHINFO_EXTENSION);
  $base  = pathinfo($clean, PATHINFO_FILENAME);
  $final = $base . '-' . time() . ($ext ? '.' . $ext : '');

  $scriptDir = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_FILENAME'])), '/');
  $fsPath    = $scriptDir . '/uploads/' . $final;

  if (is_uploaded_file($tmp) && move_uploaded_file($tmp, $fsPath)) {
    $rel = 'uploads/' . $final;
  }
}

header('Content-Type: text/plain; charset=utf-8');
echo $rel;
