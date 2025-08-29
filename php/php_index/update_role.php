<?php
include './../conexion_mysql.php';
session_start();

// Verificar si el usuario tiene permisos de administrador
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Admin') {
    echo "No tienes permisos para realizar esta acción.";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = intval($_POST['user_id']);
    $rol = mysqli_real_escape_string($conn, $_POST['rol']);

    // Verificar si el rol es válido
    $roles_validos = ['Consultor', 'Admin', 'Insertar','Insertar+', 'Administrar'];
    if (!in_array($rol, $roles_validos)) {
        echo "Rol inválido.";
        exit();
    }

    // Actualizar el rol del usuario
    $query = "UPDATE users SET rol = '$rol' WHERE id = $user_id";
    if (mysqli_query($conn, $query)) {
        header("Location: admin.php");
        exit();
    } else {
        echo "Error al actualizar el rol: " . mysqli_error($conn);
    }
}
?>
