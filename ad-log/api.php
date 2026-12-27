<?php
declare(strict_types=1);
require_once __DIR__ . "/includes/auth.php";
$config = require __DIR__ . "/includes/config_panel.php";
$token = $_SESSION["csrf_token"] ?? "";
session_write_close();
$datosDir = dirname(__DIR__, 2) . "/datos_immersive";
if (!is_dir($datosDir)) mkdir($datosDir, 0755, true);

function responder(array $datos, int $codigo = 200): void {
    http_response_code($codigo);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function leer(string $nombre, array $base): array {
    $ruta = $GLOBALS["datosDir"] . "/$nombre.json";
    return is_file($ruta) ? (json_decode(file_get_contents($ruta), true) ?: $base) : $base;
}

function cabecera(string $texto): string {
    return (string) iconv_mime_decode($texto, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, "UTF-8");
}

function cuerpo($imap, int $uid, object $parte, string $num = ""): array {
    if (!empty($parte->parts)) {
        $html = ["", false];
        foreach ($parte->parts as $i => $hija) {
            $r = cuerpo($imap, $uid, $hija, ltrim("$num." . ($i + 1), "."));
            if ($r[0] !== "" && !$r[1]) return $r;
            if ($r[0] !== "") $html = $r;
        }
        return $html;
    }
    if ($parte->type !== 0 || ($parte->disposition ?? "") === "attachment") return ["", false];
    $texto = imap_fetchbody($imap, $uid, $num ?: "1", FT_UID | FT_PEEK);
    if ($parte->encoding === 3) $texto = base64_decode($texto);
    if ($parte->encoding === 4) $texto = quoted_printable_decode($texto);
    foreach ($parte->parameters ?? [] as $p) {
        if (strtolower($p->attribute) === "charset" && strtoupper($p->value) !== "UTF-8") {
            $texto = @iconv($p->value, "UTF-8//IGNORE", $texto) ?: $texto;
        }
    }
    $esHtml = strtoupper($parte->subtype) === "HTML";
    if ($esHtml) {
        $texto = preg_replace(['#<(style|script)[^>]*>.*?</\1>#is', '#<br\s*/?>|</(p|div|tr|h\d|li)>#i'], ["", "\n"], $texto);
        $texto = html_entity_decode(strip_tags($texto), ENT_QUOTES, "UTF-8");
    }
    return [trim($texto), $esHtml];
}

function buzon(array $config) {
    if (!function_exists("imap_open")) responder(["error" => "Activa la extensión IMAP de PHP en Hostinger."], 500);
    $imap = @imap_open($config["buzon"], $config["correo"], $config["clave"]);
    if (!$imap) responder(["error" => "No se pudo abrir el correo."], 500);
    return $imap;
}

$accion = $_GET["accion"] ?? "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && !hash_equals($token, $_SERVER["HTTP_X_CSRF"] ?? "")) {
    responder(["error" => "Sesión vencida. Recarga la página."], 403);
}
$post = $_SERVER["REQUEST_METHOD"] === "POST";

if ($accion === "correos") {
    $imap = buzon($config);
    $uids = imap_sort($imap, SORTDATE, true, SE_UID) ?: [];
    $uids = array_values(array_diff($uids, leer("ocultos", [])));
    $lista = [];
    foreach (array_slice($uids, 0, 30) as $uid) {
        $h = imap_rfc822_parse_headers(imap_fetchheader($imap, $uid, FT_UID));
        $lista[] = [
            "uid" => $uid,
            "asunto" => cabecera($h->subject ?? "(Sin asunto)"),
            "de" => cabecera($h->fromaddress ?? ""),
            "fecha" => date("d/m/Y H:i", strtotime($h->date ?? "now") ?: time()),
            "mensaje" => cuerpo($imap, $uid, imap_fetchstructure($imap, $uid, FT_UID))[0],
        ];
    }
    responder(["correos" => $lista, "total" => count($uids)]);
}

if ($accion === "eliminar" && $post) {
    $ocultos = leer("ocultos", []);
    $ocultos[] = (int) ($_POST["uid"] ?? 0);
    $ruta = $datosDir . "/ocultos.json";
    if (file_put_contents($ruta, json_encode(array_values(array_unique($ocultos))), LOCK_EX) === false) {
        responder(["error" => "No se pudo ocultar el correo."], 500);
    }
    responder(["ok" => true]);
}

$base = [
    ["id" => 1, "nombre" => "Básico", "precio" => 150, "moneda" => "MXN", "descripcion" => "1 hora de sesión\n20 fotografías editadas\nGalería digital privada\n1 cambio de vestuario"],
    ["id" => 2, "nombre" => "Estándar", "precio" => 250, "moneda" => "MXN", "descripcion" => "2 horas de sesión\n40 fotografías editadas\nGalería digital privada\n2 cambios de vestuario\nAsesoría de ubicación"],
    ["id" => 3, "nombre" => "Premium", "precio" => 450, "moneda" => "MXN", "descripcion" => "4 horas de sesión\n80 fotografías editadas\nGalería digital privada\nCambios de vestuario\nÁlbum fotográfico\nAsesoría de ubicación"],
];

if ($accion === "paquetes") responder(["paquetes" => leer("paquetes", $base)]);

if ($accion === "guardar" && $post) {
    $paquetes = leer("paquetes", $base);
    foreach ($paquetes as &$p) {
        if ($p["id"] === (int) ($_POST["id"] ?? 0)) {
            $p["nombre"] = mb_substr(trim($_POST["nombre"] ?? ""), 0, 80);
            $p["precio"] = max(0, (float) ($_POST["precio"] ?? 0));
            $p["moneda"] = ($_POST["moneda"] ?? "") === "USD" ? "USD" : "MXN";
            $p["descripcion"] = mb_substr(trim($_POST["descripcion"] ?? ""), 0, 2000);
        }
    }
    unset($p);
    if (file_put_contents($datosDir . "/paquetes.json", json_encode($paquetes, JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
        responder(["error" => "No se pudo guardar."], 500);
    }
    responder(["paquetes" => $paquetes]);
}

if ($accion === "visitas") responder(["dias" => (object) leer("visitas", [])]);

if ($accion === "portadas") {
    $lista = [];
    foreach ($config["portadas"] as $nombre => $ruta) {
        $real = __DIR__ . "/../" . $ruta;
        $lista[] = ["nombre" => $nombre, "url" => is_file($real) ? "../$ruta?v=" . filemtime($real) : ""];
    }
    responder(["portadas" => $lista]);
}

$raiz = __DIR__ . "/../";
$tipos = ["jpg" => "image/jpeg", "jpeg" => "image/jpeg", "png" => "image/png", "webp" => "image/webp"];

function galeria(string $raiz, array $tipos): array {
    $lista = [];
    $archivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz . "img", FilesystemIterator::SKIP_DOTS));
    foreach ($archivos as $a) {
        if (!isset($tipos[strtolower($a->getExtension())]) || preg_match('/logo|flecha|casa|oliver/i', $a->getFilename())) continue;
        $lista[md5_file($a->getPathname())] = str_replace("\\", "/", substr($a->getPathname(), strlen($raiz)));
    }
    natcasesort($lista);
    return array_values($lista);
}

function conservar(string $archivo, string $raiz, string $ext): string {
    $carpeta = $raiz . "img/galeria";
    if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true)) responder(["error" => "No se pudo crear img/galeria."], 500);
    $ruta = "img/galeria/" . md5_file($archivo) . ".$ext";
    if (!is_file($raiz . $ruta) && !copy($archivo, $raiz . $ruta)) responder(["error" => "No se pudo guardar la imagen."], 500);
    return $ruta;
}

if ($accion === "galeria") responder(["imagenes" => galeria($raiz, $tipos)]);

if ($accion === "portada" && $post) {
    $ruta = $config["portadas"][$_POST["nombre"] ?? ""] ?? null;
    if (!$ruta) responder(["error" => "Portada no válida."], 400);
    $foto = $_FILES["foto"] ?? null;
    if ($foto) {
        if ($foto["error"] !== UPLOAD_ERR_OK || $foto["size"] > 5 * 1024 * 1024) responder(["error" => "Elige una imagen de menos de 5 MB."], 400);
        $ext = array_search(mime_content_type($foto["tmp_name"]), $tipos, true);
        if (!$ext) responder(["error" => "Usa una imagen JPG, PNG o WEBP."], 400);
        $origen = $raiz . conservar($foto["tmp_name"], $raiz, $ext);
    } else {
        $elegida = $_POST["existente"] ?? "";
        if (!in_array($elegida, galeria($raiz, $tipos), true)) responder(["error" => "Imagen no válida."], 400);
        $origen = $raiz . $elegida;
    }
    $destino = $raiz . $ruta;
    $extDestino = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
    if (is_file($destino)) conservar($destino, $raiz, $extDestino);
    $recibido = mime_content_type($origen);
    $esperado = $tipos[$extDestino] ?? "";
    if ($recibido === $esperado) {
        $listo = realpath($origen) === realpath($destino) || copy($origen, $destino);
    } else {
        if (!function_exists("imagecreatefromstring")) responder(["error" => "Activa la extensión GD de PHP."], 500);
        $imagen = imagecreatefromstring(file_get_contents($origen));
        if (!$imagen) responder(["error" => "No se pudo leer la imagen."], 400);
        if ($recibido === "image/jpeg" && function_exists("exif_read_data")) {
            $giro = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($origen)["Orientation"] ?? 0] ?? 0;
            if ($giro) $imagen = imagerotate($imagen, $giro, 0);
        }
        imagepalettetotruecolor($imagen);
        imagesavealpha($imagen, true);
        $guardar = ["image/jpeg" => "imagejpeg", "image/png" => "imagepng", "image/webp" => "imagewebp"][$esperado] ?? null;
        $listo = $guardar && $guardar($imagen, $destino);
    }
    if (!$listo) responder(["error" => "No se pudo cambiar la portada."], 500);
    responder(["ok" => true]);
}

responder(["error" => "Acción no válida."], 404);