<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require('./../conexion_mysql.php');
header('Content-Type: application/json');

// Validar método
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(['success' => false, 'message' => 'Método inválido']);
    exit;
}

$pedido = strtolower(trim($_POST['id_pedido'] ?? ''));
if (!$pedido) {
    echo json_encode(['success' => false, 'message' => 'No se proporcionó id_pedido.']);
    exit;
}

// Buscar consolidados relacionados
$pedidos_relacionados = [$pedido];
$sql_consolidado = "
    SELECT id_pedido, id_consolidado1, id_consolidado2, id_consolidado3, 
           id_consolidado4, id_consolidado5
    FROM consolidados 
    WHERE LOWER(id_pedido) = ? OR LOWER(id_consolidado1) = ? OR LOWER(id_consolidado2) = ?
          OR LOWER(id_consolidado3) = ? OR LOWER(id_consolidado4) = ?
          OR LOWER(id_consolidado5) = ?
";
$stmt_consolidado = $conn->prepare($sql_consolidado);
if (!$stmt_consolidado) {
    echo json_encode([
        'success' => false,
        'message' => 'Error en prepare(): ' . $conn->error
    ]);
    exit;
}
$stmt_consolidado->bind_param("ssssss", $pedido, $pedido, $pedido, $pedido, $pedido, $pedido);
$stmt_consolidado->execute();
$result_consolidado = $stmt_consolidado->get_result();

$data = [];
while ($row = $result_consolidado->fetch_assoc()) {
    foreach ($row as $value) {
        $v = strtolower(trim($value));
        if (!empty($v) && !in_array($v, $data)) {
            $data[] = $v;
        }
    }
}
$stmt_consolidado->close();

$pedidos_relacionados = !empty($data) ? $data : [$pedido];

// Buscar en datos_venta
$query = "SELECT * FROM datos_venta WHERE LOWER(id_pedido) = ? LIMIT 1";

foreach ($pedidos_relacionados as $relacionado) {
    $relacionado_lower = strtolower(trim($relacionado));

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        echo json_encode([
            'success' => false,
            'message' => 'Error al preparar la consulta: ' . $conn->error
        ]);
        exit;
    }

    $stmt->bind_param("s", $relacionado_lower);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $datos = $row;
        $stmt->close();
        break;
    }
    $stmt->close();
}


$conn->close();

if ($datos) {
    echo json_encode(['success' => true, 'data' => $datos]);
} else {
    echo json_encode(['success' => false, 'message' => 'No se encontraron datos en datos_venta.']);
}
?>
