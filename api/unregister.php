<?php
header("Content-Type: application/json"); header("Access-Control-Allow-Origin:*");
if ($_SERVER['REQUEST_METHOD']==='OPTIONS'){ http_response_code(204); exit; }
require_once __DIR__."/../config.php";
$in = json_decode(file_get_contents("php://input"), true) ?: $_POST;
if(($in["reg_code"]??"")!==$CONFIG["reg_code"]){ http_response_code(401); echo json_encode(["ok"=>false]); exit;}
$id=preg_replace("/[^a-zA-Z0-9_\-]/","",$in["device_id"]??"");
$f=__DIR__."/../data/registry.json"; $reg=file_exists($f)?(json_decode(file_get_contents($f),true)?:[]):[];
unset($reg[$id]); file_put_contents($f,json_encode($reg,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
echo json_encode(["ok"=>true]);
