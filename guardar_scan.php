<?php
// guardar_scan.php
// Este archivo recibe JSON del ESP32 y lo guarda en /logs

header('Content-Type: text/plain; charset=utf-8');

// 1) Leer el cuerpo crudo de la petición (JSON)
$raw = file_get_contents('php://input');

// 2) Carpeta donde se van a guardar los archivos
$dir = __DIR__ . '/logs';

// Si la carpeta no existe, crearla
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

// 3) Nombre del archivo: scan_YYYYMMDD_HHMMSS.json
$filename = $dir . '/scan_' . date('Ymd_His') . '.json';

// 4) Guardar el contenido en el archivo
file_put_contents($filename, $raw . PHP_EOL, FILE_APPEND);

// 5) Respuesta al cliente (ESP32 o navegador)
echo "OK";
