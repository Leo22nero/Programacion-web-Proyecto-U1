<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/auth.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$adminUsuario = isset($_SESSION["admin_usuario"])
    ? (string) $_SESSION["admin_usuario"]
    : "Admin";

$csrfToken = (string) $_SESSION["csrf_token"];

// Ruta opcional de foto de perfil en img/principal/
$fotoCandidates = [
    __DIR__ . "/../img/principal/logo.png",
    __DIR__ . "/../img/principal/logo.jpg",
    __DIR__ . "/../img/principal/logo.webp",
    __DIR__ . "/../img/principal/perfil.jpg",
    __DIR__ . "/../img/principal/foto.jpg",
];
$fotoUrl = "";
foreach ($fotoCandidates as $candidate) {
    if (is_file($candidate)) {
        $fotoUrl = "../img/principal/" . basename($candidate);
        break;
    }
}

$hpanelUrl = "https://hpanel.hostinger.com";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Dashboard | Immersive Lens</title>
    <link rel="stylesheet" href="./css-ad/panel.css">
</head>
<body data-csrf="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">

    <!-- Barra superior móvil -->
    <header class="mobile-topbar no-print">
        <button type="button" class="btn-menu" id="btnToggleMenu" aria-label="Menú" aria-expanded="false">&#9776;</button>
        <span class="mobile-brand">IMMERSIVE LENS</span>
    </header>

    <div class="sidebar-backdrop no-print" id="sidebarBackdrop"></div>

    <div class="layout">
        <!-- BARRA LATERAL -->
        <aside class="sidebar no-print" id="sidebar" aria-label="Navegación">
            <div class="foto-wrap">
                <div class="foto-circle">
                        <img src="../img/principal/foto-perfil-oliver.webp" alt="oliver-perfil">
                </div>
            </div>

            <nav class="nav-list">
                <button type="button" class="nav-btn is-active" data-view="correos">CORREOS</button>
                <button type="button" class="nav-btn" data-view="precios">Precios y descripción</button>
                <button type="button" class="nav-btn" data-view="visitantes">Visitantes</button>
                <button type="button" class="nav-btn" data-view="portadas">Cambiar portadas</button>
            </nav>

            <div class="sidebar-bottom">
                <a href="logout.php" class="nav-btn btn-logout">CERRAR SESIÓN</a>
            </div>
        </aside>

        <!-- CONTENIDO PRINCIPAL -->
        <main class="main">
            <header class="top-header no-print">
                <h1 class="brand-title">IMMERSIVE LENS</h1>
                <h2 class="brand-title-two">Bienvenido Oliver</h2>
            </header>

            <!-- VISTA 1: CORREOS -->
            <section class="view is-active" id="view-correos">
                <div class="frame">
                    <h2 class="frame-title">Correos de cotizaciones y contáctanos</h2>
                    <div class="mail-list" id="mailList" role="list">
                        <p class="empty-msg">Sin correos.</p>
                    </div>
                </div>
            </section>

            <!-- VISTA 2: DETALLE DE CORREO / ORDEN -->
            <section class="view" id="view-correo-detalle">
                <div class="frame print-area">
                    <div class="print-only print-title">IMMERSIVE LENS</div>

                    <div class="detail-head">
                        <h2 class="frame-title">DESCRIPCIÓN DE LA ORDEN O DEL CORREO</h2>
                        <button type="button" class="btn no-print" id="btnExportPdf">EXPORTAR A PDF</button>
                    </div>

                    <div class="detail-meta" id="detailMeta"></div>
                    <div class="detail-body" id="detailMessage"></div>

                    <div class="detail-actions no-print">
                        <button type="button" class="btn btn-secondary" id="btnVolverCorreos">Volver</button>
                        <a href="#" class="btn" id="btnReplyMail">Responder</a>
                        <button type="button" class="btn btn-secondary" id="btnDeleteMail">Eliminar</button>
                    </div>
                </div>
            </section>

            <!-- VISTA 3: PRECIOS Y DESCRIPCIÓN -->
            <section class="view" id="view-precios">
                <div class="frame">
                    <div class="packages-grid" id="packagesGrid">
                        <p class="empty-msg">Sin paquetes.</p>
                    </div>
                </div>
            </section>

            <!-- VISTA 4: VISITANTES -->
            <section class="view" id="view-visitantes">
                <div class="frame">
                    <div class="stats-head">
                        <h2 class="frame-title">Estadísticas de Hostinger</h2>
                        <a href="<?= htmlspecialchars($hpanelUrl, ENT_QUOTES, "UTF-8") ?>" target="_blank" rel="noopener noreferrer" class="btn">Abrir Hostinger</a>
                    </div>

                    <div class="kpi-grid">
                        <div class="kpi-box">
                            <span class="kpi-label">Hoy</span>
                            <span class="kpi-value" id="kpiHoy">0</span>
                        </div>
                        <div class="kpi-box">
                            <span class="kpi-label">7 días</span>
                            <span class="kpi-value" id="kpi7d">0</span>
                        </div>
                        <div class="kpi-box">
                            <span class="kpi-label">30 días</span>
                            <span class="kpi-value" id="kpi30d">0</span>
                        </div>
                        <div class="kpi-box">
                            <span class="kpi-label">Correos</span>
                            <span class="kpi-value" id="kpiMensajes">0</span>
                        </div>
                    </div>

                    <div class="chart-wrap">
                        <div class="bar-chart" id="visitsChart"></div>
                    </div>
                </div>
            </section>

            <!-- VISTA 5: CAMBIAR PORTADAS -->
            <section class="view" id="view-portadas">
                <div class="frame">
                    <div class="covers-grid" id="coversGrid">
                        <p class="empty-msg">Sin portadas.</p>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- MODAL EDITAR PAQUETE -->
    <div class="modal no-print" id="packageModal" hidden role="dialog" aria-modal="true" aria-labelledby="packageModalTitle">
        <div class="modal-backdrop" data-close-modal="packageModal"></div>
        <div class="modal-box">
            <h3 id="packageModalTitle">Editar paquete</h3>
            <form id="packageForm" class="modal-form">
                <input type="hidden" id="pkgId">

                <label class="field">
                    <span>Nombre</span>
                    <input type="text" id="pkgNombre" maxlength="80" required>
                </label>

                <div class="field-row">
                    <label class="field">
                        <span>Precio</span>
                        <input type="number" id="pkgPrecio" step="0.01" min="0" required>
                    </label>
                    <label class="field">
                        <span>Moneda</span>
                        <select id="pkgMoneda">
                            <option value="MXN">MXN</option>
                            <option value="USD">USD</option>
                        </select>
                    </label>
                </div>

                <label class="field">
                    <span>Descripción</span>
                    <textarea id="pkgDescripcion" rows="6" maxlength="2000" required></textarea>
                </label>

                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-modal="packageModal">Cancelar</button>
                    <button type="submit" class="btn" id="btnSavePackage">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL CONFIRMAR ELIMINACIÓN -->
    <div class="modal no-print" id="confirmModal" hidden role="dialog" aria-modal="true">
        <div class="modal-backdrop" data-close-modal="confirmModal"></div>
        <div class="modal-box modal-box-sm">
            <p id="confirmModalText">¿Eliminar este correo?</p>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" data-close-modal="confirmModal">Cancelar</button>
                <button type="button" class="btn" id="btnConfirmAction">Eliminar</button>
            </div>
        </div>
    </div>

    <input type="file" id="coverFileInput" accept="image/jpeg,image/png,image/webp" hidden>

    <div class="notice no-print" id="notice" hidden></div>

    <script src="./js-ad/panel.js"></script>
</body>
</html>