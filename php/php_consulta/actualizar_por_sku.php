<?php
require('./../conexion_mysql.php');
header('Content-Type: application/json');

$data = $_POST;
$id_pedido = $data['id_pedido'] ?? '';
$sku = $data['sku'] ?? '';

if (!$id_pedido || !$sku) {
    echo json_encode(['success' => false, 'message' => 'Falta id_pedido o sku']);
    exit;
}

// Campos comunes de datos_venta y datos
$camposDatos = [
    "cp", "lote", "num_tel", "tipo_vivienda", "piso", "elevador",
    "escaleras_amplias", "restriccion_horario", "horario",
    "permiso_acceso", "detalle_acceso", "permiso_descarga",
    "detalle_descarga", "pedido_liq", "autorizo", "tipo_cliente"
];

// ---- Actualizar TABLA datos ----
// Buscar la última fila por SKU y fk_pedido
$stmtDatos = $conn->prepare("SELECT id_datos FROM datos WHERE fk_pedido = ? ORDER BY id_datos DESC LIMIT 1");
$stmtDatos->bind_param("i", $sku);
$stmtDatos->execute();
$resultDatos = $stmtDatos->get_result();

if ($resultDatos && $resultDatos->num_rows > 0) {
    $rowDatos = $resultDatos->fetch_assoc();
    $id_datos = $rowDatos['id_datos'];

    $updateSQL = "UPDATE datos SET 
        cp = ?, lote = ?, num_tel = ?, tipo_vivienda = ?, piso = ?, elevador = ?,
        escaleras = ?, restriccion_h = ?, horario = ?, per_acseso = ?, desc_acs = ?,
        per_desc = ?, desc_desc = ?
        WHERE id_datos = ?";

    $stmtUpdateDatos = $conn->prepare($updateSQL);
    if (!$stmtUpdateDatos) {
        echo json_encode(['success' => false, 'message' => 'Error en prepare UPDATE datos: ' . $conn->error]);
        exit;
    }

    $stmtUpdateDatos->bind_param(
        "sssssssssssssi",
        $data['cp'], $data['lote'], $data['num_tel'], $data['tipo_vivienda'], $data['piso'],
        $data['elevador'], $data['escaleras_amplias'], $data['restriccion_horario'],
        $data['horario'], $data['permiso_acceso'], $data['detalle_acceso'],
        $data['permiso_descarga'], $data['detalle_descarga'], $id_datos
    );

    $stmtUpdateDatos->execute();
}

// ---- Actualizar TABLA semaforo2 ----
// Buscar la última fila por SKU y fk_pedido
$stmtSemaforo = $conn->prepare("SELECT id_semaforo FROM semaforo2 WHERE fk_pedido = ? ORDER BY id_semaforo DESC LIMIT 1");
$stmtSemaforo->bind_param("i", $sku);
$stmtSemaforo->execute();
$resultSemaforo = $stmtSemaforo->get_result();

if ($resultSemaforo && $resultSemaforo->num_rows > 0) {
    $rowSemaforo = $resultSemaforo->fetch_assoc();
    $id_semaforo = $rowSemaforo['id_semaforo'];

    $updateSQL = "UPDATE semaforo2 SET 
        pedido_liq = ?, autorizo = ?, tipo_cliente = ?
        WHERE id_semaforo = ?";

    $stmtUpdateSemaforo = $conn->prepare($updateSQL);
    if (!$stmtUpdateSemaforo) {
        echo json_encode(['success' => false, 'message' => 'Error en prepare UPDATE semaforo2: ' . $conn->error]);
        exit;
    }

    $stmtUpdateSemaforo->bind_param(
        "sssi",
        $data['pedido_liq'], $data['autorizo'], $data['tipo_cliente'], $id_semaforo
    );

    $stmtUpdateSemaforo->execute();
}

echo json_encode(['success' => true, 'message' => 'Actualizado']);

$conn->close();
?>
