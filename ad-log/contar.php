<?php
date_default_timezone_set("America/Mexico_City");
$hoy = date("Y-m-d");

if (($_COOKIE["visita"] ?? "") !== $hoy) {
    setcookie("visita", $hoy, ["expires" => strtotime("tomorrow"), "path" => "/", "httponly" => true, "samesite" => "Lax"]);
    $carpeta = dirname(__DIR__, 2) . "/datos_immersive";
    if (!is_dir($carpeta)) mkdir($carpeta, 0755, true);
    $f = fopen("$carpeta/visitas.json", "c+");
    if ($f && flock($f, LOCK_EX)) {
        $dias = json_decode(stream_get_contents($f), true) ?: [];
        $dias[$hoy] = ($dias[$hoy] ?? 0) + 1;
        ftruncate($f, 0);
        rewind($f);
        fwrite($f, json_encode(array_slice($dias, -60, null, true)));
        fclose($f);
    }
}

header("Content-Type: image/gif");
header("Cache-Control: no-store");
echo base64_decode("R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7");