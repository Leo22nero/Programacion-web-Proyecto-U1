<?php
$host = 'srv761.hstgr.io';
$db = 'u438998469_immersive';
$user = 'u438998469_oliver';
$pass = 'c*NxAs22';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=3306;dbname=$db;charset=$charset";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    echo "CONEXIÓN EXITOSA";

    $consulta = $pdo->query("SELECT DATABASE() AS base, NOW() AS fecha");
    print_r($consulta->fetch());

} catch (PDOException $e) {
    echo "ERROR DE CONEXIÓN: " . $e->getMessage();
}
