<?php
// Archivo: conexion_mysql.php

$host = "localhost";
$usuario = "u184386938_root";
$password = "Kassel_123";
$baseDatos = "u184386938_semaforo";

// Establece la zona horaria de PHP a CDMX
date_default_timezone_set('America/Mexico_City');

// Crear la conexión
$conn = new mysqli($host, $usuario, $password, $baseDatos);

// Verificar la conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Establecer la zona horaria de MySQL a UTC-6 (CDMX sin horario de verano)
$conn->query("SET time_zone = '-06:00'");
?>
