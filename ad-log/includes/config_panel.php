<?php
require_once glob(__DIR__ . "/../../*/conexion_mail.php")[0];

$mail = crearCorreo();

return [
    "buzon" => "{imap.hostinger.com:993/imap/ssl}INBOX",
    "correo" => $mail->Username,
    "clave" => $mail->Password,
    "portadas" => [
        "Inicio" => "img/principal/portada1.jpg",
        "Bodas" => "img/principal/portada2.jpg",
    ],
];