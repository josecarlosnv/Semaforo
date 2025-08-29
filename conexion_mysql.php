<?php
// Archivo: conexion_mysql.php

$servername = "localhost";
$username = "u184386938_root";
$password = "Kassel_123";
$database = "u184386938_semaforo";

// Crear la conexi�n
$conn = new mysqli($servername, $username, $password, $database);

// Verificar la conexi�n
if ($conn->connect_error) {
    die("Error de conexi�n: " . $conn->connect_error);
}
?>
