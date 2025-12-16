<?php
require_once 'config.php';
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$pid = isset($_GET['pid']) ? (int)$_GET['pid'] : 0;
if ($pid <= 0) { http_response_code(400); echo "ERROR: missing pid"; exit; }

$stmt = $conn->prepare("SELECT service_name, base_price, size, materials, image_path FROM products WHERE products_id=? LIMIT 1");
$stmt->bind_param("i",$pid);
$stmt->execute();
$stmt->bind_result($name,$base,$size,$materials,$img);
if (!$stmt->fetch()) { http_response_code(404); echo "ERROR: not found"; exit; }
$stmt->close();

$base = is_numeric($base) ? (float)$base : 0;

echo "NAME: ".($name?:'')."\n";
echo "BASE: ".$base."\n";
echo "IMAGE: ".($img?:'')."\n";

$size = (string)$size;
$materials = (string)$materials;

echo "SIZE:\n".trim($size)."\n";

function section($all,$tag){
  $all = str_replace("\r","",$all);
  $lines = preg_split('/\n/',$all);
  $grab = false; $out = [];
  foreach ($lines as $ln){
    $t = trim($ln);
    if ($t==='') continue;
    if (preg_match('/^(SIZE|TYPE|MATERIAL|FINISH|SIDES)\s*:$/i',$t)){
      $grab = (strcasecmp(rtrim($t,':'), $tag)===0);
      continue;
    }
    if ($grab) $out[] = $t;
  }
  return implode("\n", $out);
}

echo "TYPE:\n".section($materials,'TYPE')."\n";
echo "MATERIAL:\n".section($materials,'MATERIAL')."\n";
echo "FINISH:\n".section($materials,'FINISH')."\n";
echo "SIDES:\n".section($materials,'SIDES')."\n";
