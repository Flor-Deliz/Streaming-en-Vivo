<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . "/../config.php";
$REG_FILE = __DIR__."/../data/registry.json"; $REG = file_exists($REG_FILE)?(json_decode(file_get_contents($REG_FILE),true)?:[]):[];

$input = file_get_contents("php://input");
$payload = json_decode($input, true);
if (!$payload) { $payload = $_REQUEST; }

$token = $payload["token"] ?? "";
$device_id = preg_replace("/[^a-zA-Z0-9_\\-]/", "", $payload["device_id"] ?? "");
$lat = isset($payload["lat"]) ? floatval($payload["lat"]) : null;
$lon = isset($payload["lon"]) ? floatval($payload["lon"]) : null;
$acc = isset($payload["accuracy"]) ? floatval($payload["accuracy"]) : null;
$spd = isset($payload["speed"]) ? floatval($payload["speed"]) : null;
$alt = isset($payload["altitude"]) ? floatval($payload["altitude"]) : null;
$batt = isset($payload["battery"]) ? floatval($payload["battery"]) : null;

if ($token !== $CONFIG["token"]) { http_response_code(401); echo json_encode(["ok"=>false,"error"=>"Token inválido"]); exit; }
if (!$device_id || $lat===null || $lon===null) { http_response_code(400); echo json_encode(["ok"=>false,"error"=>"Faltan device_id/lat/lon"]); exit; }
if(!isset($REG[$device_id])){ http_response_code(403); echo json_encode(["ok"=>false,"error"=>"No registrado"]); exit; }

/* ---------- Filtros anti-ruido ---------- */
$maxAcc = 40;   // precisión máxima aceptada (m). Sube/baja este valor a tu gusto.
$maxJump = 120;  // salto máximo permitido entre puntos (m).
$minSecs = 5;    // mínimo tiempo entre puntos para evaluar salto (s).

// 1) descartar puntos con mala precisión
if ($acc !== null && $acc > $maxAcc) {
  echo json_encode(["ok"=>false,"skipped"=>"low_accuracy>$maxAcc"]); exit;
}

// 2) descartar saltos imposibles comparando con el último punto
$ddir = $CONFIG["data_dir"] . "/$device_id";
$lastFile = $ddir . "/last.json";
if (file_exists($lastFile)) {
  $last = json_decode(file_get_contents($lastFile), true);
  if (isset($last["lat"], $last["lon"], $last["ts"])) {
    $R=6371000.0;
    $dLat=deg2rad($lat - $last["lat"]);
    $dLon=deg2rad($lon - $last["lon"]);
    $a=sin($dLat/2)**2 + cos(deg2rad($last["lat"])) * cos(deg2rad($lat)) * sin($dLon/2)**2;
    $dist = 2*$R*asin(min(1,sqrt($a)));

    $dt = max(1, strtotime(date("c")) - strtotime($last["ts"]));
    if ($dt >= $minSecs && $dist > $maxJump) {
      echo json_encode(["ok"=>false,"skipped"=>"jump>${maxJump}m"]); exit;
    }
  }
}
/* -------- fin de filtros -------- */

if (!is_dir($ddir)) { mkdir($ddir, 0775, true); }
$now_iso = date("c");
$today = date("Y-m-d");

$point = [
  "ts"=>$now_iso, "lat"=>$lat, "lon"=>$lon,
  "accuracy"=>$acc, "speed"=>$spd, "altitude"=>$alt, "battery"=>$batt
];

file_put_contents("$ddir/last.json", json_encode($point, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));

$track_file = "$ddir/track-$today.json";
$track = file_exists($track_file) ? (json_decode(file_get_contents($track_file), true) ?: []) : [];
$track[] = $point;
file_put_contents($track_file, json_encode($track, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));

$devices_file = $CONFIG["data_dir"] . "/devices.json";
$devices = file_exists($devices_file) ? (json_decode(file_get_contents($devices_file), true) ?: []) : [];
$devices[$device_id] = ["device_id"=>$device_id, "last"=>$point];
file_put_contents($devices_file, json_encode($devices, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));

echo json_encode(["ok"=>true,"device_id"=>$device_id,"saved"=>$now_iso]);
