<?php
if (isset($_POST['lat']) && isset($_POST['lon'])) {
    $lat = $_POST['lat'];
    $lon = $_POST['lon'];
    $file = fopen("ubicacion.txt", "w");
    fwrite($file, "$lat,$lon");
    fclose($file);
    echo "OK";
} else {
    echo "ERROR";
}
?>
