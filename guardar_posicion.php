<?php
header('Content-Type: application/json');

$body = file_get_contents('php://input');
$data = json_decode($body, true);
if (!$data) {
  // fallback x-www-form-urlencoded
  $data = $_POST;
}

$lat = isset($data['lat']) ? floatval($data['lat']) : null;
$lon = isset($data['lon']) ? floatval($data['lon']) : null;
$acc = isset($data['acc']) ? floatval($data['acc']) : null;
$dev = isset($data['device']) ? substr($data['device'], 0, 50) : 'default';
$ts  = isset($data['ts']) ? intval($data['ts']) : time();

if ($lat === null || $lon === null) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'msg'=>'lat/lon requeridos']);
  exit;
}

$payload = [
  'lat' => $lat,
  'lon' => $lon,
  'acc' => $acc,
  'device' => $dev,
  'updated_at' => $ts,
  'ip' => $_SERVER['REMOTE_ADDR'] ?? null
];

$file = __DIR__ . '/posicion.json';
file_put_contents($file, json_encode($payload, JSON_PRETTY_PRINT));

echo json_encode(['ok'=>true,'saved'=>$payload]);

