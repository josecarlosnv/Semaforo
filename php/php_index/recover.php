<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include './../conexion_mysql.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['recover-email']);
    $pregunta = mysqli_real_escape_string($conn, $_POST['pregunta_seguridad_recuperar']);
    $respuesta = mysqli_real_escape_string($conn, $_POST['respuesta_seguridad_recuperar']);
    $nueva = mysqli_real_escape_string($conn, $_POST['nueva_contrasena']);
    $confirmar = mysqli_real_escape_string($conn, $_POST['confirmar_nueva_contrasena']);

    if ($nueva !== $confirmar) {
        echo json_encode(['status' => 'error', 'message' => 'Las contraseñas no coinciden.']);
        exit();
    }

    // Validar email, pregunta y respuesta
    $query = "SELECT id FROM users WHERE email = '$email' AND pregunta_seguridad = '$pregunta' AND respuesta_seguridad = '$respuesta'";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $hashedPassword = password_hash($nueva, PASSWORD_BCRYPT);
        $update = "UPDATE users SET password = '$hashedPassword' WHERE email = '$email'";
        if (mysqli_query($conn, $update)) {
            echo json_encode(['status' => 'success', 'message' => 'Contraseña actualizada correctamente.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error al actualizar la contraseña.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Los datos no coinciden.']);
    }
}
?>
