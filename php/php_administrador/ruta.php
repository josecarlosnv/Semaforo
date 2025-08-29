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
    'Fecha Insercion', 'Fecha_Entrega', 'Fecha_Semaforo', 'Estatus_Semaforo', 'Ultimo Estatus', 'Fecha Ultimo Estatus',     'Motivo', 'Restricciones',
    'Folio', 'Clave', 'Vendidos', 'Cantidad a Entregar', 'Productos', 'Descripcion',
    'Fabrica', 'Fabrica_Pedido', 'Sale_Tienda',
    'Tipo_Cliente', 'Vendedor', 'Sucursal', 'Programo', 'Pedido_Liq', 'Autorizo',
    'CP', 'Tipo_Vivienda', 'Piso', 'Elevador', 'Escaleras', 'Restriccion_Horario', 'Horario',
    'Permiso_Acceso', 'Descripcion_Acceso', 'Permiso_Descarga', 'Descripcion_Descarga'
]);
$folios = [];

foreach ($orders as $order) {
    $id_pedido = $order['id'];
    $fecha = $order['fecha_entrega'];

    // Obtener todos los productos asociados a este pedido
    $stmt = $conn->prepare("SELECT * FROM productos WHERE Folio = (SELECT Folio FROM productos WHERE id = ? LIMIT 1)");
    $stmt->bind_param("i", $id_pedido);
    $stmt->execute();
    $productos_res = $stmt->get_result();
    $stmt->close();

    if ($productos_res->num_rows == 0) continue;

    // Variables para concatenar múltiples productos
    $productos_clave = [];
    $productos_nombre = [];
    $productos_modelo = [];
    $productos_desc = [];
    $cantidad_entregar_total = 0;
    $vendidos_total = 0;

    $row_referencia = null;

    while ($row = $productos_res->fetch_assoc()) {
        if (!$row_referencia) $row_referencia = $row;

        $productos_clave[] = $row['Clave'];
        $productos_nombre[] = $row['Productos'];
        $productos_modelo[] = $row['Modelo'];
        $productos_desc[] = $row['Descripcion'];

        $vendidos_total += (int)$row['Vendidos'];
        $cantidad_entregar_total += (is_numeric($row['cant_entregar'])) ? (int)$row['cant_entregar'] : (int)$row['Vendidos'];
    }

    // Datos únicos del pedido
    $fecha_insercion = date('Y-m-d', strtotime($row_referencia['fecha_insercion']));
    $folio = $row_referencia['Folio'];
    $clave = implode(', ', array_unique($productos_clave));
    $productos = implode(', ', array_unique($productos_nombre));
    $descripcion = implode(', ', array_unique($productos_desc));
    $proveedor = $row_referencia['Proveedor'];
    $vendedor = $row_referencia['Vendedor'];
    $sucursal = $row_referencia['Sucursal'];
    $programo = $row_referencia['programo'];

    // Fábrica por SKU y por pedido
    $fabrica = '';
    if (in_array('CGA', $productos_clave)) $fabrica = 'A';
    elseif ($proveedor === 'QUATRO') $fabrica = 'K';
    elseif ($proveedor === 'QUATRO MOBLAJE TAPIZADOS') $fabrica = 'Q';
    elseif ($proveedor === 'SAC') $fabrica = 'SAC';

    $stmt = $conn->prepare("SELECT Clave, Proveedor FROM productos WHERE Folio = ?");
    $stmt->bind_param("s", $folio);
    $stmt->execute();
    $res_fabs = $stmt->get_result();
    $stmt->close();

    $fabricas = [];
    while ($fab = $res_fabs->fetch_assoc()) {
        if ($fab['Clave'] === 'CGA') $fabricas[] = 'A';
        elseif ($fab['Proveedor'] === 'QUATRO') $fabricas[] = 'K';
        elseif ($fab['Proveedor'] === 'QUATRO MOBLAJE TAPIZADOS') $fabricas[] = 'Q';
        elseif ($fab['Proveedor'] === 'SAC') $fabricas[] = 'SAC';
    }
    $fabrica_pedido = implode(', ', array_unique($fabricas));

    // DATOS
    $stmt = $conn->prepare("SELECT cp, tipo_vivienda, piso, elevador, escaleras, restriccion_h, horario, per_acseso, desc_acs, per_desc, desc_desc FROM datos WHERE fk_pedido = ?");
    $stmt->bind_param("i", $id_pedido);
    $stmt->execute();
    $datos = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $data_datos = $datos ? array_values($datos) : array_fill(0, 11, '');

    // SEMÁFORO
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

    // Construir fila CSV
    $row_csv = array_merge([
        $fecha_insercion,
        $row_referencia['Fecha_Entrega'],
        $data_semaforo[0],
        $data_semaforo[4],
        $data_ultimo_estatus[0],
        $data_ultimo_estatus[1],
        $motivo, $restricciones,
        $folio, $clave,
        $vendidos_total, $cantidad_entregar_total,
        $productos, $descripcion,
        $fabrica, $fabrica_pedido,
        $sale_tienda,
        $data_semaforo[3],
        $vendedor, $sucursal, $programo,
        $data_semaforo[1], $data_semaforo[2]
    ], $data_datos);

    $folios[$folio] = [$row_csv]; // solo 1 fila por folio
}


// Escribir CSV agrupado por folio
ksort($folios);
$num_columnas = 35;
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
