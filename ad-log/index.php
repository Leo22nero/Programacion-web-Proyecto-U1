<?php
ini_set("session.use_strict_mode", "1");
session_set_cookie_params([
    "httponly" => true,
    "samesite" => "Lax",
    "secure"   => !empty($_SERVER["HTTPS"]),
]);
session_start();
require_once "includes/conexion.php";

if (isset($_SESSION["admin_id"])) {
    header("Location: panel.php");
    exit;
}

$maxIntentos = 5;
$bloqueoSegundos = 300;

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$usuarioValor = "";
$bloqueado = isset($_SESSION["bloqueo_hasta"]) && $_SESSION["bloqueo_hasta"] > time();

if ($bloqueado) {
    $minutos = (int) ceil(($_SESSION["bloqueo_hasta"] - time()) / 60);
    $error = "Demasiados intentos. Intenta de nuevo en $minutos minuto(s).";
} elseif (isset($_SESSION["bloqueo_hasta"])) {
    unset($_SESSION["bloqueo_hasta"], $_SESSION["intentos"]);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$bloqueado) {
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = "Solicitud no válida. Recarga la página e intenta de nuevo.";
    } else {
        $usuario = trim($_POST["usuario"] ?? "");
        $password = $_POST["password"] ?? "";
        $usuarioValor = $usuario;

        if ($usuario === "" || $password === "") {
            $error = "Completa todos los campos.";
        } else {
            try {
                $consulta = $pdo->prepare("SELECT id_admin, usuario, pass_hash FROM administradores WHERE usuario = :usuario LIMIT 1");
                $consulta->execute(["usuario" => $usuario]);
                $admin = $consulta->fetch();

                $hash = $admin["pass_hash"] ?? password_hash("relleno", PASSWORD_DEFAULT);
                $credencialesValidas = password_verify($password, $hash) && $admin;

                if ($credencialesValidas) {
                    session_regenerate_id(true);
                    unset($_SESSION["intentos"], $_SESSION["bloqueo_hasta"]);
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                    $_SESSION["admin_id"] = $admin["id_admin"];
                    $_SESSION["admin_usuario"] = $admin["usuario"];
                    $_SESSION["ultima_actividad"] = time();
                    header("Location: panel.php");
                    exit;
                }

                $_SESSION["intentos"] = ($_SESSION["intentos"] ?? 0) + 1;

                if ($_SESSION["intentos"] >= $maxIntentos) {
                    $_SESSION["bloqueo_hasta"] = time() + $bloqueoSegundos;
                    $bloqueado = true;
                    $error = "Demasiados intentos. Intenta de nuevo en " . ($bloqueoSegundos / 60) . " minutos.";
                } else {
                    $error = "Usuario o contraseña incorrectos.";
                }
            } catch (PDOException $e) {
                error_log("Error en login: " . $e->getMessage());
                $error = "No se pudo procesar la solicitud. Intenta más tarde.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Administración | Immersive Lens</title>
    <link rel="stylesheet" href="../ad-log/css-ad/ad.css">
</head>
<body>
    <main class="login-contenedor">
        <section class="login-panel">
            <header class="login-header">
                <h1>IMMERSIVE LENS</h1>
                <p>PANEL ADMINISTRATIVO</p>
            </header>
            <div class="login-contenido">
                <h2>Bienvenido</h2>
                <p class="descripcion">Ingresa tus credenciales para continuar.</p>
                <?php if ($error !== ""): ?>
                    <p class="error-login" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></p>
                <?php endif; ?>
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">
                    <div class="campo">
                        <label for="usuario">Usuario</label>
                        <input type="text" id="usuario" name="usuario" value="<?= htmlspecialchars($usuarioValor, ENT_QUOTES, "UTF-8") ?>" placeholder="Ingresa tu usuario" autocomplete="username" required>
                    </div>
                    <div class="campo">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" placeholder="Ingresa tu contraseña" autocomplete="current-password" required>
                    </div>
                    <button type="submit" <?= $bloqueado ? "disabled" : "" ?>>Iniciar sesión</button>
                </form>
            </div>
        </section>
    </main>
    <footer class="footer-index">
        <div class="footer-div">
            <img class="imagen-oliver" src="/img/principal/oliver martinez blanco.png" alt="Imagen Oliver">
            <p>2026 Immersive Lens. Todos los derechos reservados.</p>
        </div>
    </footer>
    <script src="../ad-log/js-ad/ad.js"></script>
</body>
</html>