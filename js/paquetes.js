fetch("/estudio/paquetes_publicos.php")
    .then((respuesta) => respuesta.json())
    .then((paquetes) => {
        paquetes.forEach((p) => {
            const tarjeta = document.querySelector(`[data-paquete="${p.id}"]`);
            if (!tarjeta) return;
            const precio = Number(p.precio).toLocaleString("en-US", { maximumFractionDigits: 2 });
            tarjeta.querySelector("h2").textContent = p.nombre;
            tarjeta.querySelector(".precio").textContent = "$" + precio;
            tarjeta.querySelector(".moneda").textContent = p.moneda;
            const elementos = p.descripcion
                .split("\n")
                .map((linea) => linea.replace(/^\s*✓\s*/, "").trim())
                .filter(Boolean)
                .map((linea) => {
                    const li = document.createElement("li");
                    li.textContent = "✓ " + linea;
                    return li;
                });
            tarjeta.querySelector("ul").replaceChildren(...elementos);
        });
    })
    .catch((error) => console.error(error));