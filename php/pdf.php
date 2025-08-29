<?php
header('Content-Type: application/json');
require 'conexion_mysql.php';

$folios = json_decode(file_get_contents('php://input'), true);

if (!$folios || !is_array($folios)) {
    echo json_encode([]);
    exit;
}

// Sanitiza folios
$folios = array_map(function($folio) use ($conn) {
    return "'" . $conn->real_escape_string($folio) . "'";
}, $folios);
$foliosList = implode(',', $folios);

// Consulta principal
// Consulta principal
$sql = "
SELECT d.*, 
       s.pedido_liq, 
       s.autorizo, 
       s.tipo_cliente, 
       s.estatus,
       p.Folio, 
       p.cant_entregar AS parcial
FROM (
    SELECT d.*
    FROM datos d
    INNER JOIN (
        SELECT p.Folio, MAX(d.id_datos) AS max_id
        FROM datos d
        LEFT JOIN productos p ON d.fk_pedido = p.id
        WHERE p.Folio IN ($foliosList)
        GROUP BY p.Folio
    ) ultimos ON d.id_datos = ultimos.max_id
) d
LEFT JOIN (
    SELECT s1.*
    FROM semaforo2 s1
    INNER JOIN (
        SELECT fk_pedido, MAX(id_semaforo) AS max_id
        FROM semaforo2
        GROUP BY fk_pedido
    ) ult ON s1.fk_pedido = ult.fk_pedido AND s1.id_semaforo = ult.max_id
) s ON d.fk_pedido = s.fk_pedido
LEFT JOIN productos p ON d.fk_pedido = p.id
ORDER BY p.Folio ASC;
";


$result = $conn->query($sql);

$data = [];
while ($row = $result->fetch_assoc()) {
    $folio = $row['Folio'] ?? '';
    // ----------- Verificar si el folio aparece en sale_tienda -------------
    $stmt_sale = $conn->prepare("SELECT id FROM sale_tienda WHERE folio_pedido = ?");
    $stmt_sale->bind_param("s", $folio);
    $stmt_sale->execute();
    $res_sale = $stmt_sale->get_result();
    $row['sale_tienda'] = ($res_sale->num_rows > 0) ? 'Sí' : 'No';
    $stmt_sale->close();

    // ----------- Verificar si el folio está en consolidados -------------
    $stmt_cons = $conn->prepare("
        SELECT * FROM consolidados 
        WHERE id_pedido = ?
           OR id_consolidado1 = ?
           OR id_consolidado2 = ?
           OR id_consolidado3 = ?
           OR id_consolidado4 = ?
           OR id_consolidado5 = ?
    ");
    $stmt_cons->bind_param("ssssss", $folio, $folio, $folio, $folio, $folio, $folio);
    $stmt_cons->execute();
    $res_cons = $stmt_cons->get_result();

    $consolidados = [];
    while ($cons = $res_cons->fetch_assoc()) {
        $ids = [
            $cons['id_pedido'],
            $cons['id_consolidado1'],
            $cons['id_consolidado2'],
            $cons['id_consolidado3'],
            $cons['id_consolidado4'],
            $cons['id_consolidado5']
        ];
        foreach ($ids as $id) {
            if (!empty($id) && $id !== $folio && !in_array($id, $consolidados)) {
                $consolidados[] = $id;
            }
        }
    }
    $row['consolidado_con'] = !empty($consolidados) ? implode(', ', $consolidados) : 'No';


    // Fábricas por Folio
    $stmt_fabs = $conn->prepare("SELECT Clave, Proveedor FROM productos WHERE Folio = ?");
    $stmt_fabs->bind_param("s", $folio);
    $stmt_fabs->execute();
    $res_fabs = $stmt_fabs->get_result();
    $fabricas = [];

    while ($fab = $res_fabs->fetch_assoc()) {
        if ($fab['Clave'] === 'CGA') $fabricas[] = 'A';
        elseif ($fab['Proveedor'] === 'QUATRO') $fabricas[] = 'K';
        elseif ($fab['Proveedor'] === 'QUATRO MOBLAJE TAPIZADOS') $fabricas[] = 'Q';
        elseif ($fab['Proveedor'] === 'SAC') $fabricas[] = 'SAC';
    }
    $stmt_fabs->close();

    // Agrega la fábrica al resultado
    $row['fabrica_pedido'] = implode(', ', array_unique($fabricas));

    $estatus = $row['estatus'] ?? '';
    $id_pedido = $row['fk_pedido'] ?? 0;

    $motivo = '';
    $restricciones = '';

if (stripos($estatus, 'Reprogramado') !== false) {
    $sql_motivo = "SELECT motivo, restricciones FROM reprogramacion_pedidos WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
} elseif (stripos($estatus, 'Recoleccion') !== false) {
    $sql_motivo = "SELECT motivo, restricciones FROM recoleccion WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
} elseif ($estatus === 'NO ENTREGADO') {
    $sql_motivo = "SELECT motivo FROM noentregado WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
} elseif ($estatus === 'ENTREGADO') {
    $sql_motivo = "SELECT motivo FROM entregado WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
} elseif ($estatus === 'PARCIAL') {
    $sql_motivo = "SELECT motivo FROM parcial WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
} elseif ($estatus === 'CANCELADO') {
    $sql_motivo = "SELECT motivo FROM cancelado WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
}

    if (isset($sql_motivo)) {
    $stmt = $conn->prepare($sql_motivo);
    $stmt->bind_param("i", $id_pedido);
    $stmt->execute();
    $res_motivo = $stmt->get_result();
    if ($row_m = $res_motivo->fetch_assoc()) {
        $motivo = $row_m['motivo'] ?? '';
        $restricciones = $row_m['restricciones'] ?? '';
    }
    $stmt->close();
    }

$row['motivo'] = $motivo;
$row['restricciones'] = $restricciones;

    $data[] = $row;


}

echo json_encode($data);
