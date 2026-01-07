<?php
if (file_exists("ubicacion.txt")) {
    echo file_get_contents("ubicacion.txt");
} else {
    echo "0,0";
}
?>
