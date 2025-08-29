<?php
require('./../php/conexion_mysql.php');

$data = json_decode(file_get_contents('php://input'), true);

$fecha_ingreso = $data['fecha_ingreso'] ?? '';
$nombre_completo = $data['nombre_completo'] ?? '';
$puesto = $data['puesto'] ?? '';
$estatus = $data['estatus'] ?? '';

if ($fecha_ingreso && $nombre_completo && $puesto && $estatus) {
    $stmt = $conn->prepare("INSERT INTO alta (fecha_ingreso, nombre_completo, puesto, estatus) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $fecha_ingreso, $nombre_completo, $puesto, $estatus);

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }

    $stmt->close();
} else {
    echo json_encode(['success' => false]);
}

$conn->close();
?>
