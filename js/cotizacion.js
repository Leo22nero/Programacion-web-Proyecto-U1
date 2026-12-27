const parametros = new URLSearchParams(window.location.search);
const paqueteURL = parametros.get("paquete");

const formulario = document.getElementById("formCotizacion");
const campoPaquete = document.getElementById("paquete");
const fotosExtra = document.getElementById("fotosExtra");

const resumenPaquete = document.getElementById("resumenPaquete");
const precioPaquete = document.getElementById("precioPaquete");
const precioExtra = document.getElementById("precioExtra");
const total = document.getElementById("total");

const precios = { Basico: 150, Estandar: 250, Premium: 450 };
const nombres = { Basico: "Básico", Estandar: "Estándar", Premium: "Premium" };
const monedas = { Basico: "MXN", Estandar: "MXN", Premium: "MXN" };
const claves = { 1: "Basico", 2: "Estandar", 3: "Premium" };
const precioFotografiasExtra = 100;

if (paqueteURL && precios[paqueteURL]) {
    campoPaquete.value = paqueteURL;
}

function actualizarResumen() {
    const paquete = campoPaquete.value;
    const precio = precios[paquete] || 0;
    const moneda = monedas[paquete] || "MXN";
    const extra = fotosExtra.checked ? precioFotografiasExtra : 0;

    resumenPaquete.textContent = nombres[paquete] || "No seleccionado";
    precioPaquete.textContent = `$${precio} ${moneda}`;
    precioExtra.textContent = `$${extra} MXN`;
    total.textContent = moneda !== "MXN" && extra
        ? `$${precio} ${moneda} + $${extra} MXN`
        : `$${precio + extra} ${moneda}`;
}

async function cargarPrecios() {
    try {
        const respuesta = await fetch("/estudio/paquetes_publicos.php");
        const paquetes = await respuesta.json();

        paquetes.forEach((p) => {
            const clave = claves[p.id];
            if (!clave) return;

            precios[clave] = Number(p.precio);
            nombres[clave] = p.nombre;
            monedas[clave] = p.moneda;

            const opcion = campoPaquete.querySelector(`option[value="${clave}"]`);
            opcion.textContent = `${p.nombre} - $${p.precio} ${p.moneda}`;
        });

        actualizarResumen();
    } catch (error) {
        console.error(error);
    }
}

campoPaquete.addEventListener("change", actualizarResumen);
fotosExtra.addEventListener("change", actualizarResumen);

actualizarResumen();
cargarPrecios();

formulario.addEventListener("submit", async function(evento) {

    evento.preventDefault();

    const nombre = document.getElementById("nombre").value.trim();
    const correo = document.getElementById("correo").value.trim();
    const telefono = document.getElementById("telefono").value.trim();
    const fecha = document.getElementById("fecha").value;
    const tipo = document.getElementById("tipoFoto").value;
    const paquete = campoPaquete.value;

    if (!nombre || !correo || !telefono || !fecha || !paquete || !tipo) {
        alert("Por favor, completa todos los campos obligatorios.");
        return;
    }

    const expresionCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!expresionCorreo.test(correo)) {
        alert("Ingresa un correo electrónico válido.");
        return;
    }

    const hoy = new Date();
    const anio = hoy.getFullYear();
    const mes = String(hoy.getMonth() + 1).padStart(2, "0");
    const dia = String(hoy.getDate()).padStart(2, "0");

    const fechaActual = `${anio}-${mes}-${dia}`;

    if (fecha < fechaActual) {
        alert("Selecciona una fecha igual o posterior a hoy.");
        return;
    }

    const boton = formulario.querySelector('[type="submit"]');
    boton.disabled = true;

    try {

        const respuesta = await fetch(formulario.action, {
            method: "POST",
            body: new FormData(formulario)
        });

        const resultado = await respuesta.json();

        alert(resultado.mensaje);

        if (resultado.ok) {
            formulario.reset();
            actualizarResumen();
        }

    } catch (error) {
        alert("No se pudo conectar con el servidor.");
    } finally {
        boton.disabled = false;
    }

});