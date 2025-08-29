<?php
header('Content-Type: application/json');
require('./../php/conexion_mysql.php');   // $conn = new mysqli(...)

$data = json_decode(file_get_contents('php://input'), true);

$tipo           = $data['tipo_incidencia']   ?? '';
$anticipacion   = $data['pro_anticipacion']  ?? '';
$permiso        = $data['permiso']           ?? '';
$id_empleado    = $data['id_empleado']       ?? '';
$diasPermitidos    = $data['diasPermitidos']       ?? '';

if (
    !$tipo ||
    !$anticipacion ||
    !$id_empleado ||
    ($tipo !== 'Falta' && !$permiso) // Solo exigir permiso si NO es Falta
) {
    echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios.']);
    exit;
}

/* 1️⃣ Verificar que el empleado exista en la tabla alta */
$check = $conn->prepare("SELECT id_incidencia FROM alta WHERE id_incidencia = ?");
$check->bind_param("i", $id_empleado);
$check->execute();
$check->store_result();

if ($check->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'No se pudo subir: el ID del empleado no existe en la tabla alta.'
    ]);
    $check->close();
    $conn->close();
    exit;
}
$check->close();

/* 2️⃣ Insertar la incidencia */
$stmt = $conn->prepare(
    "INSERT INTO incidencia (tipo_incidencia, pro_anticipacion, permiso, dias_permitidos, id_empleado)
     VALUES (?, ?, ?, ?, ?)"
);
$stmt->bind_param("sssii", $tipo, $anticipacion, $permiso, $diasPermitidos, $id_empleado);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Incidencia subida correctamente.'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Error al insertar la incidencia.'
    ]);
}

$stmt->close();
$conn->close();
?>
