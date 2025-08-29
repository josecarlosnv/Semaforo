<?php
session_start();
header("Content-Type: application/json");

// Verifica si el usuario está autenticado y tiene el rol "Administrar"
if (!isset($_SESSION['user_id']) || $_SESSION['rol'] !== 'Administrar') {
    echo json_encode(["auth" => false]);
    exit();
}

// Devolver también el nombre de usuario
echo json_encode([
    "auth" => true,
    "rol" => $_SESSION['rol'],
    "username" => $_SESSION['username'],
    "id" => $_SESSION['user_id']

]);
?>
