<?php
session_start();
header("Content-Type: application/json");

// Verifica si el usuario está autenticado y tiene uno de los roles permitidos
if (!isset($_SESSION['user_id']) || 
    ($_SESSION['rol'] !== 'Consultor' && $_SESSION['rol'] !== 'Insertar+' && $_SESSION['rol'] !== 'Administrar'&& $_SESSION['rol'] !== 'Insertar')) {
    echo json_encode(["auth" => false]);
    exit();
}

echo json_encode([
    "auth" => true,
    "rol" => $_SESSION['rol'],
    "username" => $_SESSION['username'],
    "id" => $_SESSION['user_id']

]);
?>
