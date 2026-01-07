<?php
$CONFIG = [
  "token"    => "e2df6f43e32fde18f5ef6ac08c926f3b202801a36852e1a5",
"reg_code" => "REGISTRAR-1234",
  "data_dir" => __DIR__ . "/data"
];
if (!is_dir($CONFIG["data_dir"])) mkdir($CONFIG["data_dir"], 0775, true);
