<?php
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
$ruta = dirname(__DIR__, 2) . "/datos_immersive/paquetes.json";
echo is_file($ruta) ? file_get_contents($ruta) : "[]";