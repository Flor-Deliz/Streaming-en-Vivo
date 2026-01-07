<?php
header('Content-Type: application/json');
$file = __DIR__ . '/posicion.json';
if (!file_exists($file)) {
  echo json_encode(['ok'=>true,'device'=>null,'lat'=>null,'lon'=>null,'acc'=>null,'updated_at'=>null]);
  exit;
}
echo file_get_contents($file);

