<?php
header('Content-Type: application/json; charset=utf-8');

// 1. Conexión a MySQL
require('./../php/conexion_mysql.php');

// 2. Recibir y decodificar el JSON
$input = json_decode(file_get_contents('php://input'), true);

// 3. Validaciones básicas
$id_incidencia = intval($input['id_incidencia'] ?? 0);
$puesto        = trim($input['puesto']  ?? '');
$estatus       = trim($input['estatus'] ?? '');

if ($id_incidencia <= 0 || $puesto === '' || $estatus === '') {
    echo json_encode([
        'success' => false,
        'message' => 'Todos los campos son obligatorios y deben ser válidos.'
    ]);
    exit;
}

try {
    // 4. Preparar y ejecutar UPDATE
    $sql = "UPDATE alta
            SET puesto = ?, estatus = ?
            WHERE id_incidencia = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ssi', $puesto, $estatus, $id_incidencia);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Datos actualizados correctamente.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No se encontró un registro con ese ID o los datos son idénticos.'
        ]);
    }
    $stmt->close();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error al actualizar: ' . $e->getMessage()
    ]);
}
?>
