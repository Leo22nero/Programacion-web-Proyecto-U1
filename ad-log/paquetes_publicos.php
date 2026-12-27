<?php
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
$ruta = __DIR__ . "/data/paquetes.json";
echo is_file($ruta) ? file_get_contents($ruta) : "[]";