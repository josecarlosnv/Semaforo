<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include './../conexion_mysql.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CAPTCHA
$recaptchaSecret = '6LcSH4wrAAAAAJ7BU9u7blMjCM9LgN5sp72TM2LY';
    $recaptchaResponse = $_POST['g-recaptcha-response'];

    $verifyUrl = "https://www.google.com/recaptcha/api/siteverify";
    $data = [
        'secret' => $recaptchaSecret,
        'response' => $recaptchaResponse,
        'remoteip' => $_SERVER['REMOTE_ADDR']
    ];

    $options = [
        'http' => [
            'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
            'method'  => 'POST',
            'content' => http_build_query($data)
        ]
    ];

    $context  = stream_context_create($options);
    $verify = file_get_contents($verifyUrl, false, $context);
    $captchaSuccess = json_decode($verify);

    if (!$captchaSuccess->success) {
        echo json_encode(['status' => 'error', 'message' => 'Verificación de reCAPTCHA fallida. Inténtalo de nuevo.']);
        exit();
    }

    // Validaciones normales
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['register-email']);
    $password = mysqli_real_escape_string($conn, $_POST['register-password']);
    $confirmPassword = mysqli_real_escape_string($conn, $_POST['confirm-password']);
    $tienda = mysqli_real_escape_string($conn, $_POST['Tienda']);
    $pregunta = mysqli_real_escape_string($conn, $_POST['pregunta_seguridad']);
    $respuesta = mysqli_real_escape_string($conn, $_POST['respuesta_seguridad']);

    if ($password !== $confirmPassword) {
        echo json_encode(['status' => 'error', 'message' => 'Las contraseñas no coinciden.']);
        exit();
    }

    $query = "SELECT id FROM users WHERE email = '$email'";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Este correo ya está registrado.']);
        exit();
    }

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    $query = "INSERT INTO users (username, email, password, tienda, rol, pregunta_seguridad, respuesta_seguridad) 
              VALUES ('$username', '$email', '$hashedPassword','$tienda' ,'Consultor', '$pregunta', '$respuesta')";

    if (mysqli_query($conn, $query)) {
        echo json_encode(['status' => 'success', 'message' => 'Registro exitoso. Ahora puedes iniciar sesión.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al registrar: ' . mysqli_error($conn)]);
    }
}
?>
