const $ = (id) => document.getElementById(id);
const csrf = document.body.dataset.csrf;
let correos = [], paquetes = [], actual = null, portada = "";

function el(tag, texto = "", clase = "") {
    const n = document.createElement(tag);
    n.textContent = texto;
    n.className = clase;
    return n;
}

function aviso(texto) {
    $("notice").textContent = texto;
    $("notice").hidden = false;
    setTimeout(() => { $("notice").hidden = true; }, 3500);
}

async function api(accion, datos) {
    const opciones = datos ? { method: "POST", body: datos, headers: { "X-CSRF": csrf } } : {};
    const r = await fetch("api.php?accion=" + accion, opciones);
    const json = await r.json().catch(() => ({ error: "Sesión vencida o error del servidor." }));
    if (!r.ok || json.error) {
        aviso(json.error || "Error");
        throw new Error(json.error);
    }
    return json;
}

function menu(abierto) {
    $("sidebar").classList.toggle("is-open", abierto);
    $("sidebarBackdrop").classList.toggle("is-open", abierto);
    $("btnToggleMenu").setAttribute("aria-expanded", abierto);
}

function ver(nombre) {
    document.querySelectorAll(".view").forEach((v) => v.classList.toggle("is-active", v.id === "view-" + nombre));
    document.querySelectorAll("[data-view]").forEach((b) => b.classList.toggle("is-active", b.dataset.view === nombre));
    menu(false);
}

async function cargarCorreos() {
    $("mailList").replaceChildren(el("p", "Cargando…", "empty-msg"));
    let datos;
    try {
        datos = await api("correos");
    } catch {
        $("mailList").replaceChildren(el("p", "No se pudieron cargar los correos.", "empty-msg"));
        return;
    }
    correos = datos.correos;
    $("kpiMensajes").textContent = datos.total;
    const filas = correos.map((c) => {
        const b = el("button", "", "mail-item");
        b.append(el("span", c.asunto + " · " + c.de), el("span", c.fecha));
        b.onclick = () => abrir(c);
        return b;
    });
    $("mailList").replaceChildren(...(filas.length ? filas : [el("p", "Sin correos.", "empty-msg")]));
}

function abrir(c) {
    actual = c;
    $("detailMeta").replaceChildren(el("div", "Asunto: " + c.asunto), el("div", "De: " + c.de), el("div", "Fecha: " + c.fecha));
    $("detailMessage").textContent = c.mensaje;
    ver("correo-detalle");
}

function pintarPaquetes() {
    $("packagesGrid").replaceChildren(...paquetes.map((p) => {
        const card = el("article", "", "card");
        const boton = el("button", "Cambiar", "btn");
        boton.onclick = () => {
            $("pkgId").value = p.id;
            $("pkgNombre").value = p.nombre;
            $("pkgPrecio").value = p.precio;
            $("pkgMoneda").value = p.moneda;
            $("pkgDescripcion").value = p.descripcion;
            $("packageModal").hidden = false;
        };
        const precio = Number(p.precio).toLocaleString("es-MX", { style: "currency", currency: p.moneda });
        card.append(el("h3", p.nombre), el("strong", precio), el("p", p.descripcion), boton);
        return card;
    }));
}

async function cargarVisitas() {
    const { dias } = await api("visitas");
    const ultimos = Array.from({ length: 30 }, (_, i) => {
        const d = new Date();
        d.setDate(d.getDate() - 29 + i);
        const clave = d.toLocaleDateString("en-CA", { timeZone: "America/Mexico_City" });
        return { clave, total: dias[clave] || 0 };
    });
    const suma = (n) => ultimos.slice(-n).reduce((s, d) => s + d.total, 0);
    $("kpiHoy").textContent = suma(1);
    $("kpi7d").textContent = suma(7);
    $("kpi30d").textContent = suma(30);
    const semana = ultimos.slice(-7);
    const max = Math.max(1, ...semana.map((d) => d.total));
    $("visitsChart").replaceChildren(...semana.map((d) => {
        const col = el("div", "", "bar");
        const barra = el("i");
        barra.style.height = (d.total / max) * 80 + "%";
        col.append(el("span", d.total), barra, el("span", d.clave.slice(8) + "/" + d.clave.slice(5, 7)));
        return col;
    }));
}

async function cargarPortadas() {
    const { portadas } = await api("portadas");
    $("coversGrid").replaceChildren(...portadas.map((p) => {
        const card = el("article", "", "card");
        const img = el("img");
        img.src = p.url;
        img.alt = p.nombre;
        const boton = el("button", "Cambiar", "btn");
        boton.onclick = () => {
            portada = p.nombre;
            abrirGaleria();
        };
        card.append(el("h3", p.nombre), img, boton);
        return card;
    }));
}

document.querySelectorAll("[data-view]").forEach((b) => {
    b.onclick = () => {
        ver(b.dataset.view);
        if (b.dataset.view === "correos") cargarCorreos();
        if (b.dataset.view === "visitantes") cargarVisitas();
        if (b.dataset.view === "portadas") cargarPortadas();
    };
});
document.querySelectorAll("[data-close-modal]").forEach((b) => {
    b.onclick = () => { $(b.dataset.closeModal).hidden = true; };
});

$("btnToggleMenu").onclick = () => menu(!$("sidebar").classList.contains("is-open"));
$("sidebarBackdrop").onclick = () => menu(false);
$("btnVolverCorreos").onclick = () => ver("correos");
$("btnExportPdf").onclick = () => window.print();
$("btnDeleteMail").onclick = () => {
    $("confirmModalText").textContent = "¿Quitar este correo del panel? Seguirá en tu buzón.";
    $("confirmModal").hidden = false;
};
$("btnConfirmAction").onclick = async () => {
    const datos = new FormData();
    datos.append("uid", actual.uid);
    await api("eliminar", datos);
    $("confirmModal").hidden = true;
    ver("correos");
    cargarCorreos();
};
$("packageForm").onsubmit = async (e) => {
    e.preventDefault();
    const datos = new FormData();
    ["Id", "Nombre", "Precio", "Moneda", "Descripcion"].forEach((k) => datos.append(k.toLowerCase(), $("pkg" + k).value));
    paquetes = (await api("guardar", datos)).paquetes;
    pintarPaquetes();
    $("packageModal").hidden = true;
    aviso("Paquete guardado.");
};
const galeria = el("div", "", "modal no-print");
const fondo = el("div", "", "modal-backdrop");
const caja = el("div", "", "modal-box modal-wide");
const miniaturas = el("div", "", "galeria");
const acciones = el("div", "", "modal-actions");
const cancelar = el("button", "Cancelar", "btn");
const subir = el("button", "Subir nueva", "btn");
cancelar.type = subir.type = "button";
galeria.hidden = true;
acciones.append(cancelar, subir);
caja.append(el("h3", "Elegir imagen"), miniaturas, acciones);
galeria.append(fondo, caja);
document.body.append(galeria);
fondo.onclick = cancelar.onclick = () => { galeria.hidden = true; };
subir.onclick = () => $("coverFileInput").click();

async function abrirGaleria() {
    const { imagenes } = await api("galeria");
    miniaturas.replaceChildren(...imagenes.map((ruta) => {
        const boton = el("button", "", "miniatura");
        const img = el("img");
        boton.type = "button";
        img.src = "../" + ruta.split("/").map(encodeURIComponent).join("/");
        img.alt = ruta.split("/").pop();
        img.loading = "lazy";
        boton.append(img);
        boton.onclick = () => cambiarPortada("existente", ruta);
        return boton;
    }));
    galeria.hidden = false;
}

async function cambiarPortada(campo, valor) {
    const datos = new FormData();
    datos.append("nombre", portada);
    datos.append(campo, valor);
    await api("portada", datos);
    galeria.hidden = true;
    aviso("Portada cambiada.");
    cargarPortadas();
}

$("coverFileInput").onchange = (e) => {
    const archivo = e.target.files[0];
    if (!archivo) return;
    cambiarPortada("foto", archivo);
    e.target.value = "";
};

cargarCorreos();
api("paquetes").then((d) => { paquetes = d.paquetes; pintarPaquetes(); });