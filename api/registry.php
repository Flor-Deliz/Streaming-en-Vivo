<?php header("Content-Type: application/json"); header("Access-Control-Allow-Origin:*");
$f=__DIR__."/../data/registry.json"; echo file_exists($f)?file_get_contents($f):"{}";
