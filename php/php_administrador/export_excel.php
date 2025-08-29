<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require('./../conexion_mysql.php');

// Obtener los datos enviados desde JavaScript
$data = json_decode(file_get_contents('php://input'), true);
$orders = $data['orders'] ?? [];

// Configuración de encabezados CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="exported_data.csv"');
$output = fopen('php://output', 'w');

// Encabezados CSV
fputcsv($output, [
    'Fecha Insercion', 'Fecha_Entrega', 'Fecha_Semaforo', 'Estatus_Semaforo', 'Ultimo Estatus', 'Fecha Ultimo Estatus',     
    'Motivo', 'Restricciones',
    'Folio', 'Clave', 'Vendidos', 'Cantidad a Entregar', 'Productos', 'Descripcion',
    'Fabrica', 'Fabrica_Pedido', 'Sale_Tienda',
    'Tipo_Cliente', 'Vendedor', 'Sucursal', 'Programo', 'Pedido_Liq', 'Autorizo', 'Autoriza MCIA', 'Quien Autoriza',
    'Consolidado', // <-- Nueva columna
    'CP', 'Tipo_Vivienda', 'Piso', 'Elevador', 'Escaleras', 'Restriccion_Horario', 'Horario',
    'Permiso_Acceso', 'Descripcion_Acceso'
]);

$folios = [];

foreach ($orders as $order) {
    $id_pedido = $order['id'];
    $fecha = $order['fecha_entrega'];

    // PRODUCTOS
    $stmt = $conn->prepare("SELECT Fecha_Entrega, fecha_insercion, Folio, Clave, Productos, Modelo, Proveedor, Vendidos, cant_entregar, Descripcion, Vendedor, Sucursal, programo FROM productos WHERE id = ?");
    $stmt->bind_param("i", $id_pedido);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) continue;

    $fecha_insercion = date('Y-m-d', strtotime($row['fecha_insercion']));
    $clave = $row['Clave'];
    $proveedor = $row['Proveedor'];
    $folio = $row['Folio'];

    // =========================
    // Consolidado relacionado
    // =========================
    $pedido_lower = strtolower($folio);
    $sql_consolidado = "SELECT id_pedido, id_consolidado1, id_consolidado2, id_consolidado3, id_consolidado4, id_consolidado5 
                        FROM consolidados 
                        WHERE LOWER(id_pedido) = ? 
                        OR LOWER(id_consolidado1) = ? 
                        OR LOWER(id_consolidado2) = ? 
                        OR LOWER(id_consolidado3) = ? 
                        OR LOWER(id_consolidado4) = ? 
                        OR LOWER(id_consolidado5) = ?";
    $stmt_consolidado = $conn->prepare($sql_consolidado);
    $stmt_consolidado->bind_param("ssssss", $pedido_lower, $pedido_lower, $pedido_lower, $pedido_lower, $pedido_lower, $pedido_lower);
    $stmt_consolidado->execute();
    $result_consolidado = $stmt_consolidado->get_result();
    $data_consolidados = [];
    while ($row_c = $result_consolidado->fetch_assoc()) {
        foreach ($row_c as $value) {
            $value = strtolower($value);
            if (!empty($value) && !in_array($value, $data_consolidados)) {
                $data_consolidados[] = $value;
            }
        }
    }
    $consolidados_string = empty($data_consolidados) ? "N/A" : implode(", ", $data_consolidados);
    $stmt_consolidado->close();

    // Fábrica por SKU
    $fabrica = '';
    if ($clave === 'CGA') $fabrica = 'A';
    elseif ($proveedor === 'QUATRO') $fabrica = 'K';
    elseif ($proveedor === 'QUATRO MOBLAJE TAPIZADOS') $fabrica = 'Q';
    elseif ($proveedor === 'SAC') $fabrica = 'SAC';

    // Fábricas por folio
    $stmt = $conn->prepare("SELECT Clave, Proveedor FROM productos WHERE Folio = ?");
    $stmt->bind_param("s", $folio);
    $stmt->execute();
    $res_fabs = $stmt->get_result();
    $fabricas = [];
    while ($fab = $res_fabs->fetch_assoc()) {
        if ($fab['Clave'] === 'CGA') $fabricas[] = 'A';
        elseif ($fab['Proveedor'] === 'QUATRO') $fabricas[] = 'K';
        elseif ($fab['Proveedor'] === 'QUATRO MOBLAJE TAPIZADOS') $fabricas[] = 'Q';
        elseif ($fab['Proveedor'] === 'SAC') $fabricas[] = 'SAC';
    }
    $stmt->close();
    $fabrica_pedido = implode(', ', array_unique($fabricas));

    // DATOS
    $stmt = $conn->prepare("SELECT cp, tipo_vivienda, piso, elevador, escaleras, restriccion_h, horario, per_acseso, desc_acs, per_desc, desc_desc FROM datos WHERE fk_pedido = ?");
    $stmt->bind_param("i", $id_pedido);
    $stmt->execute();
    $datos = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $data_datos = $datos ? array_values($datos) : array_fill(0, 11, '');

    // SEMÁFORO (día específico)
    $stmt = $conn->prepare("SELECT fecha, pedido_liq, autorizo, tipo_cliente, estatus FROM semaforo2 WHERE fk_pedido = ? AND fecha = ?");
    $stmt->bind_param("is", $id_pedido, $fecha);
    $stmt->execute();
    $sem = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $data_semaforo = $sem ? array_values($sem) : array_fill(0, 5, '');

    // Último estatus
    $stmt = $conn->prepare("SELECT fecha, estatus FROM semaforo2 WHERE fk_pedido = ? ORDER BY id_semaforo DESC LIMIT 1");
    $stmt->bind_param("i", $id_pedido);
    $stmt->execute();
    $last = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $data_ultimo_estatus = $last ? [$last['estatus'], $last['fecha']] : array_fill(0, 2, '');

    // Sale tienda
    $stmt = $conn->prepare("SELECT productos FROM sale_tienda WHERE folio_pedido = ?");
    $stmt->bind_param("s", $folio);
    $stmt->execute();
    $sale = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $sale_tienda = $sale ? $sale['productos'] : 'Cedis';

    // Cantidad a entregar
    $cantidad_entregar = (!empty($row['cant_entregar']) || $row['cant_entregar'] === '0') ? $row['cant_entregar'] : $row['Vendidos'];

    // Motivo y restricciones según estatus
    $motivo = '';
    $restricciones = '';
    $estatus = $data_ultimo_estatus[0];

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
        $stmt->close();
        if ($row_m = $res_motivo->fetch_assoc()) {
            $motivo = $row_m['motivo'];
            if (isset($row_m['restricciones'])) $restricciones = $row_m['restricciones'];
        }
    }

    // Construir fila CSV (agregamos $consolidados_string antes de $data_datos)
    $row_csv = array_merge([
        $fecha_insercion,
        $row['Fecha_Entrega'],
        $data_semaforo[0],
        $data_semaforo[4],
        $data_ultimo_estatus[0],
        $data_ultimo_estatus[1],
        $motivo, $restricciones,
        $folio, $clave,
        $row['Vendidos'], $cantidad_entregar,
        $row['Productos'], $row['Descripcion'],
        $fabrica, $fabrica_pedido,
        $sale_tienda,
        $data_semaforo[3],
        $row['Vendedor'], $row['Sucursal'], $row['programo'],
        $data_semaforo[1], $data_semaforo[2],
        $datos['per_desc'] ?? '', $datos['desc_desc'] ?? '', // <-- antes de Consolidado
        $consolidados_string // <--- Aquí
    ],  array_slice($data_datos, 0, 8));

    $folios[$folio][] = $row_csv;
}

// Escribir CSV agrupado por folio
ksort($folios);
$num_columnas = 36; // incrementado en 1 porque agregamos columna
$fila_guion = array_fill(0, $num_columnas, str_repeat('-', 5));

foreach ($folios as $rows) {
    foreach ($rows as $row) {
        fputcsv($output, $row);
    }
    fputcsv($output, $fila_guion);
    fputcsv($output, $fila_guion);
}

$conn->close();
fclose($output);
exit;
?>
