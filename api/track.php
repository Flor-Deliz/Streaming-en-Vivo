<?php header("Content-Type: application/json"); header("Access-Control-Allow-Origin:*");
$did=preg_replace("/[^a-zA-Z0-9_\-]/","",$_GET["device_id"]??""); $day=$_GET["date"]??date("Y-m-d");
if(!$did){echo "[]";exit;} $f=__DIR__."/../data/$did/track-$day.json"; echo file_exists($f)?file_get_contents($f):"[]";
