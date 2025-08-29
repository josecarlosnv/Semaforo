<?php
require('conexion_mysql.php');
header('Content-Type: application/json');

/* ───── 1. Validaciones básicas ───── */
$campos_obligatorios = [
    'id_pedido', 'cp', 'lote', 'tipo_vivienda',
    'restriccion_horario', 'permiso_acceso',
    'permiso_descarga', 'pedido_liq', 'tipo_cliente'
];
foreach ($campos_obligatorios as $campo) {
    if (empty($_POST[$campo])) {
        echo json_encode(['success' => false, 'message' => "Falta el campo requerido: $campo"]);
        exit;
    }
}

$id_pedido  = $_POST['id_pedido'];
$overwrite  = isset($_POST['overwrite']) ? (int)$_POST['overwrite'] : 0;

/* ───── 2. ¿Ya existe ese pedido? ───── */
$check = $conn->prepare("SELECT id FROM datos_venta WHERE id_pedido = ? LIMIT 1");
$check->bind_param("s", $id_pedido);
$check->execute();
$check->store_result();
$existe = $check->num_rows > 0;
$check->close();

if ($existe && !$overwrite) {
    echo json_encode(['exists' => true]);
    exit;
}

/* ───── 3. Recopilar el resto de datos ───── */
$cp                 = $_POST['cp'];
$lote               = $_POST['lote'];
$num_tel            = $_POST['num_tel']            ?? null;
$tipo_vivienda      = $_POST['tipo_vivienda'];
$piso               = $_POST['piso']               ?? null;
$elevador           = $_POST['elevador']           ?? null;
$escaleras_amplias  = $_POST['escaleras_amplias']  ?? null;
$restriccion_horario= $_POST['restriccion_horario'];
$horario            = $_POST['horario']            ?? null;
$permiso_acceso     = $_POST['permiso_acceso'];
$detalle_acceso     = $_POST['detalle_acceso']     ?? null;
$permiso_descarga   = $_POST['permiso_descarga'];
$detalle_descarga   = $_POST['detalle_descarga']   ?? null;
$pedido_liq         = $_POST['pedido_liq'];
$autorizo           = $_POST['autorizo']           ?? null;
$tipo_cliente       = $_POST['tipo_cliente'];

/* ───── 4. Preparar consulta INSERT o UPDATE ───── */
if ($existe && $overwrite) {
    /* UPDATE */
$sql = "UPDATE datos_venta SET
        cp=?, lote=?, num_tel=?, tipo_vivienda=?, piso=?, elevador=?, escaleras_amplias=?,
        restriccion_horario=?, horario=?, permiso_acceso=?, detalle_acceso=?, permiso_descarga=?,
        detalle_descarga=?, pedido_liq=?, autorizo=?, tipo_cliente=?
        WHERE id_pedido=?";

$stmt = $conn->prepare($sql);

/*                       ↓ 17 letras s (una por cada ?)  ↓           */
$stmt->bind_param(
    "sssssssssssssssss",
    $cp, $lote, $num_tel, $tipo_vivienda, $piso, $elevador, $escaleras_amplias,
    $restriccion_horario, $horario, $permiso_acceso, $detalle_acceso,
    $permiso_descarga, $detalle_descarga, $pedido_liq, $autorizo, $tipo_cliente,
    $id_pedido             // ← marcador #17
);

} else {
    /* INSERT */
    $sql = "INSERT INTO datos_venta (
            id_pedido, cp, lote, num_tel, tipo_vivienda, piso,
            elevador, escaleras_amplias, restriccion_horario, horario,
            permiso_acceso, detalle_acceso, permiso_descarga, detalle_descarga,
            pedido_liq, autorizo, tipo_cliente
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "sssssssssssssssss",
        $id_pedido, $cp, $lote, $num_tel, $tipo_vivienda, $piso,
        $elevador, $escaleras_amplias, $restriccion_horario, $horario,
        $permiso_acceso, $detalle_acceso, $permiso_descarga, $detalle_descarga,
        $pedido_liq, $autorizo, $tipo_cliente
    );
}

/* ───── 5. Ejecutar y responder ───── */
if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $stmt->error]);
}

$stmt->close();
$conn->close();
