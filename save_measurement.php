<?php
// save_measurement.php
// Recibe JSON desde el ESP32 con esta estructura:
//
// {
//   "device_id": "esp32-scanner-1",
//   "ts_ms": 123456,
//   "wifi": [ { ... }, { ... } ],
//   "ble":  [ { ... }, { ... } ]
// }

header('Content-Type: application/json; charset=utf-8');

// CORS (por si miras desde otro dominio)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Solo aceptar POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['message' => 'Método no permitido']);
    exit;
}

// Leer cuerpo bruto
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if ($data === null) {
    http_response_code(400);
    echo json_encode(['message' => 'JSON inválido', 'raw' => $raw]);
    exit;
}

// Conexión a la BD
$host = 'localhost';
$user = 'root';
$pass = 'TuClaveFuerte123';      // <-- CAMBIA ESTO
$db   = 'ble_data';

$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['message' => 'Error de conexión a MySQL', 'error' => $mysqli->connect_error]);
    exit;
}
$mysqli->set_charset('utf8mb4');

// ------------------------------------------------------
// PREPARED STATEMENTS
// ------------------------------------------------------

// BLE -> tabla measurements (deviceMac, name, rssi, distance_m)
$stmtBle = $mysqli->prepare("
    INSERT INTO measurements (deviceMac, name, rssi, distance_m)
    VALUES (?, ?, ?, ?)
");
if (!$stmtBle) {
    http_response_code(500);
    echo json_encode(['message' => 'Error preparando stmt BLE', 'error' => $mysqli->error]);
    exit;
}

// WiFi -> tabla wifi_measurements (ssid, bssid, rssi, channel, enc, distance_m)
$stmtWifi = $mysqli->prepare("
    INSERT INTO wifi_measurements (ssid, bssid, rssi, channel, enc, distance_m)
    VALUES (?, ?, ?, ?, ?, ?)
");
if (!$stmtWifi) {
    http_response_code(500);
    echo json_encode(['message' => 'Error preparando stmt WiFi', 'error' => $mysqli->error]);
    exit;
}

// Contadores para devolver algo útil
$insertedBle  = 0;
$insertedWifi = 0;

// ------------------------------------------------------
// PROCESAR WIFI
// ------------------------------------------------------
if (isset($data['wifi']) && is_array($data['wifi'])) {
    foreach ($data['wifi'] as $w) {
        // Validar campos mínimos
        if (!isset($w['ssid'], $w['bssid'], $w['rssi'], $w['channel'], $w['enc'], $w['dist_m'])) {
            continue; // saltar si falta algo
        }

        $ssid    = (string)$w['ssid'];
        $bssid   = (string)$w['bssid'];
        $rssi    = (int)$w['rssi'];
        $channel = (int)$w['channel'];
        $enc     = (int)$w['enc'];
        $dist    = (float)$w['dist_m'];

        $stmtWifi->bind_param('ssiiid', $ssid, $bssid, $rssi, $channel, $enc, $dist);
        if ($stmtWifi->execute()) {
            $insertedWifi++;
        }
    }
}

// ------------------------------------------------------
// PROCESAR BLE
// ------------------------------------------------------
if (isset($data['ble']) && is_array($data['ble'])) {
    foreach ($data['ble'] as $b) {
        // Campos mínimos: mac, rssi, dist_m
        if (!isset($b['mac'], $b['rssi'], $b['dist_m'])) {
            continue;
        }

        $mac   = (string)$b['mac'];
        // Si no hay name en el JSON, usamos el mismo MAC
        $name  = isset($b['name']) ? (string)$b['name'] : $mac;
        $rssi  = (int)$b['rssi'];
        $dist  = (float)$b['dist_m'];

        $stmtBle->bind_param('ssid', $mac, $name, $rssi, $dist);
        if ($stmtBle->execute()) {
            $insertedBle++;
        }
    }
}

// Cerrar statements y conexión
$stmtBle->close();
$stmtWifi->close();
$mysqli->close();

// Respuesta al ESP32
echo json_encode([
    'message'        => 'Datos guardados correctamente',
    'wifi_inserted'  => $insertedWifi,
    'ble_inserted'   => $insertedBle
]);
