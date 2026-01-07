<?php
header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$user = 'root';
$pass = 'TuClaveFuerte123';          // <-- pon tu contraseña
$db   = 'ble_data';

$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['error' => $mysqli->connect_error]);
    exit;
}
$mysqli->set_charset('utf8mb4');

$sql = "SELECT ssid, bssid, rssi, channel, enc, distance_m, timestamp
        FROM wifi_measurements
        ORDER BY id DESC
        LIMIT 50";

$res = $mysqli->query($sql);
$data = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }
    $res->free();
}
$mysqli->close();

echo json_encode($data);
