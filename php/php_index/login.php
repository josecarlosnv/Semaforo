<?php
include './../conexion_mysql.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $query = "SELECT id, username, password, rol, tienda FROM users WHERE email = '$email'";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['rol'] = $user['rol'];
            $_SESSION['tienda'] = $user['tienda'];

            echo json_encode([
                'status' => 'success',
                'rol' => $user['rol']
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Correo o contraseña incorrectos.'
            ]);
        }
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Correo o contraseña incorrectos.'
        ]);
    }
}
?>
