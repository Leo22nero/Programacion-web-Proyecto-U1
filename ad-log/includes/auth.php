<?php
ini_set("session.use_strict_mode", "1");
session_set_cookie_params([
    "httponly" => true,
    "samesite" => "Lax",
    "secure"   => !empty($_SERVER["HTTPS"]),
]);
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate");

if (empty($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit;
}

if (isset($_SESSION["ultima_actividad"]) && time() - $_SESSION["ultima_actividad"] > 1800) {
    $_SESSION = [];
    session_destroy();
    header("Location: index.php");
    exit;
}

$_SESSION["ultima_actividad"] = time();