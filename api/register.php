<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
if ($_SERVER['REQUEST_METHOD']==='OPTIONS'){ http_response_code(204); exit; }
require_once __DIR__ . "/../config.php";
$in = json_decode(file_get_contents("php://input"), true) ?: $_POST;
$code = $in["reg_code"] ?? ""; $id = preg_replace("/[^a-zA-Z0-9_\-]/","", $in["device_id"] ?? "");
$name = trim($in["name"] ?? ($in["label"] ?? $id));
$stud = trim($in["student_code"] ?? ""); $univ = trim($in["university"] ?? "");
if ($code !== ($CONFIG["reg_code"] ?? "")) { http_response_code(401); echo json_encode(["ok"=>false,"error"=>"Código inválido"]); exit; }
if (!$id) { http_response_code(400); echo json_encode(["ok"=>false,"error"=>"device_id requerido"]); exit; }
$file = __DIR__ . "/../data/registry.json";
$reg = file_exists($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];
$reg[$id] = ["device_id"=>$id,"name"=>$name,"student_code"=>$stud,"university"=>$univ,"since"=>date("c")];
file_put_contents($file, json_encode($reg, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
echo json_encode(["ok"=>true,"device_id"=>$id,"name"=>$name,"student_code"=>$stud,"university"=>$univ]);
