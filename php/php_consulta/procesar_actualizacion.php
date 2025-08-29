<?php
require('./../conexion_mysql.php');
header('Content-Type: application/json');

$data = $_POST;
$id_pedido = $data['id_pedido'] ?? '';

if (!$id_pedido) {
    echo json_encode(['success' => false, 'message' => 'Falta id_pedido']);
    exit;
}

// Campos esperados en el formulario
$campos = [
    "cp", "lote", "num_tel", "tipo_vivienda", "piso", "elevador",
    "escaleras_amplias", "restriccion_horario", "horario",
    "permiso_acceso", "detalle_acceso", "permiso_descarga",
    "detalle_descarga", "pedido_liq", "autorizo", "tipo_cliente"
];

$values = [];
$types = "";

// Validar y preparar valores
foreach ($campos as $campo) {
    $valor = isset($data[$campo]) ? trim($data[$campo]) : '';

    // Validación básica
    if ($campo === 'cp' && strlen($valor) !== 5) {
        echo json_encode(['success' => false, 'message' => 'Código postal inválido']);
        exit;
    }

    $values[] = $valor;
    $types .= "s";
}

// Buscar si ya existe
$stmt = $conn->prepare("SELECT id FROM datos_venta WHERE id_pedido = ? ORDER BY created_at DESC LIMIT 1");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Error en prepare SELECT: ' . $conn->error]);
    exit;
}
$stmt->bind_param("s", $id_pedido);
$stmt->execute();
$result = $stmt->get_result();

$accion = ''; // Guardará si fue 'Insertado' o 'Actualizado'

if ($result && $result->num_rows > 0) {
    // Actualizar
    $row = $result->fetch_assoc();
    $updateSQL = "UPDATE datos_venta SET ";
    $updateSQL .= implode(" = ?, ", $campos) . " = ? WHERE id = ?";

    $stmt = $conn->prepare($updateSQL);
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Error en prepare UPDATE: ' . $conn->error]);
        exit;
    }

    $types .= "i";
    $values[] = $row['id'];
    $stmt->bind_param($types, ...$values);

    if ($stmt->execute()) {
        $accion = 'Actualizado';
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar: ' . $stmt->error]);
        exit;
    }

} else {
    // Insertar
    $camposSQL = implode(",", array_merge(["id_pedido"], $campos));
    $marcadores = rtrim(str_repeat("?,", count($campos) + 1), ",");
    $insertSQL = "INSERT INTO datos_venta ($camposSQL) VALUES ($marcadores)";

    $stmt = $conn->prepare($insertSQL);
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Error en prepare INSERT: ' . $conn->error]);
        exit;
    }

    $types = "s" . $types;
    array_unshift($values, $id_pedido);
    $stmt->bind_param($types, ...$values);

    if ($stmt->execute()) {
        $accion = 'Insertado';
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al insertar: ' . $stmt->error]);
        exit;
    }
}

// Insertar notificación si la acción fue exitosa
if ($accion) {
    $mensaje = "Se ha actualizado las restricciones de entrega del pedido '$id_pedido', toma las medidas para una entrega exitosa.";
    $notifSQL = "INSERT INTO notificaciones (mensaje) VALUES (?)";
    $stmt = $conn->prepare($notifSQL);

    if ($stmt) {
        $stmt->bind_param("s", $mensaje);
        $stmt->execute(); // No necesitamos validar si falló, es sólo informativo
    }
}

echo json_encode(['success' => true, 'message' => $accion]);

$conn->close();
?>
