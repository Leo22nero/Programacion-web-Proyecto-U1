<?php
require_once glob(__DIR__ . "/../../*/conexion_mail.php")[0];

$mail = crearCorreo();

return [
    "buzon" => "{imap.hostinger.com:993/imap/ssl}INBOX",
    "correo" => $mail->Username,
    "clave" => $mail->Password,
    "portadas" => [
        "Inicio 1" => "img/principal/imagen1.webp",
        "Inicio 2" => "img/principal/imagen2.jpeg",
        "Inicio 3" => "img/principal/imagen3.jpeg",
        "Bodas" => "img/principal/pareja-boda.webp",
        "Bodas (celular)" => "img/principal/bodas-respo.jpg",
        "XV años" => "img/portafolios/foto-xv-portada.webp",
        "Portafolio bodas" => "img/portafolios/portafolio-imagen2.webp",
        "Eventos especiales" => "img/portafolios/portafolio-imagen1.png",
        "Sesiones" => "img/portafolios/portafolio-imagen3.jpeg",
    ],
];