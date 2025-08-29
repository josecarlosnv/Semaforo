<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require('./../conexion_mysql.php');

// Obtener la fecha desde JSON
$data = json_decode(file_get_contents('php://input'), true);
$fecha_insercion = $data['fecha_insercion'] ?? '';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="exported_data.csv"');
$output = fopen('php://output', 'w');

// Encabezados CSV
fputcsv($output, [
    'Fecha Insercion', 'Fecha_Entrega', 'Fecha_Semaforo', 'Estatus_Semaforo', 'Ultimo Estatus', 'Fecha Ultimo Estatus',
    'Motivo', 'Restricciones', 
    'Folio', 'Clave', 'Vendidos', 'Cantidad a Entregar', 'Productos', 'Descripcion',
    'Fabrica', 'Fabrica_Pedido', 'Sale_Tienda',
    'Tipo_Cliente', 'Vendedor', 'Sucursal', 'Programo', 'Pedido_Liq', 'Autorizo',
    'Consolidado', // <-- nueva columna
    'CP', 'Tipo_Vivienda', 'Piso', 'Elevador', 'Escaleras', 'Restriccion_Horario', 'Horario',
    'Permiso_Acceso', 'Descripcion_Acceso', 'Permiso_Descarga', 'Descripcion_Descarga', 'Total Ventas',
    'motivo_reprogramacion', 'restricciones_reprogramacion',
    'motivo_recoleccion', 'restricciones_recoleccion'
]);


// Obtener los folios únicos programados en esa fecha
$stmt = $conn->prepare("SELECT DISTINCT p.Folio FROM semaforo2 s JOIN productos p ON s.fk_pedido = p.id WHERE DATE(s.fecha_insercion) = ?");
if (!$stmt) {
    fputcsv($output, ['ERROR', 'Error en prepare (folios): ' . $conn->error]);
    fclose($output);
    exit;
}
$stmt->bind_param("s", $fecha_insercion);
$stmt->execute();
$res_folios = $stmt->get_result();

while ($row_folio = $res_folios->fetch_assoc()) {
    $folio = $row_folio['Folio'];

    // Obtener todos los productos del folio
    $stmt_prod = $conn->prepare("SELECT * FROM productos WHERE Folio = ?");
    if (!$stmt_prod) {
        fputcsv($output, ['ERROR', 'Error en prepare (productos): ' . $conn->error]);
        continue;
    }
    $stmt_prod->bind_param("s", $folio);
    $stmt_prod->execute();
    $res_prod = $stmt_prod->get_result();

    // Determinar fábricas del pedido
    $fabricas = [];
    $productos_guardados = [];
    while ($prod_fab = $res_prod->fetch_assoc()) {
        $productos_guardados[] = $prod_fab;
        if ($prod_fab['Clave'] === 'CGA') $fabricas[] = 'A';
        elseif ($prod_fab['Proveedor'] === 'QUATRO') $fabricas[] = 'K';
        elseif ($prod_fab['Proveedor'] === 'QUATRO MOBLAJE TAPIZADOS') $fabricas[] = 'Q';
        elseif ($prod_fab['Proveedor'] === 'SAC') $fabricas[] = 'SAC';
    }
    $fabrica_pedido = implode(', ', array_unique($fabricas));

    foreach ($productos_guardados as $prod) {
        $id_pedido = $prod['id'];
        $clave = $prod['Clave'];
        $proveedor = $prod['Proveedor'];
        $folio = $row_folio['Folio'];

        
            $pedido = strtolower($folio); // lo paso a minúsculas
    $sql_consolidado = "SELECT id_pedido, id_consolidado1, id_consolidado2, id_consolidado3, id_consolidado4, id_consolidado5 
                        FROM consolidados 
                        WHERE LOWER(id_pedido) = ? 
                        OR LOWER(id_consolidado1) = ? 
                        OR LOWER(id_consolidado2) = ? 
                        OR LOWER(id_consolidado3) = ? 
                        OR LOWER(id_consolidado4) = ? 
                        OR LOWER(id_consolidado5) = ?";

    $stmt_consolidado = $conn->prepare($sql_consolidado);
    $stmt_consolidado->bind_param("ssssss", $pedido, $pedido, $pedido, $pedido, $pedido, $pedido);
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

        // Fábrica individual
        $fabrica = '';
        if ($clave === 'CGA') $fabrica = 'A';
        elseif ($proveedor === 'QUATRO') $fabrica = 'K';
        elseif ($proveedor === 'QUATRO MOBLAJE TAPIZADOS') $fabrica = 'Q';
        elseif ($proveedor === 'SAC') $fabrica = 'SAC';

        // DATOS
        $data_datos = array_fill(0, 10, '');
        $stmt_datos = $conn->prepare("SELECT cp, tipo_vivienda, piso, elevador, escaleras, restriccion_h, horario, per_acseso, desc_acs, per_desc, desc_desc FROM datos WHERE fk_pedido = ?");
        if ($stmt_datos) {
            $stmt_datos->bind_param("i", $id_pedido);
            $stmt_datos->execute();
            $result = $stmt_datos->get_result();
            $row_datos = $result->fetch_assoc();
            if ($row_datos) {
                $data_datos = array_values($row_datos);
            }
            $stmt_datos->close();
        }

        // SEMÁFORO
        $data_semaforo = array_fill(0, 5, '');
        $stmt_sem = $conn->prepare("SELECT fecha, pedido_liq, autorizo, tipo_cliente, estatus FROM semaforo2 WHERE fk_pedido = ? AND DATE(fecha_insercion) = ?");
        if ($stmt_sem) {
            $stmt_sem->bind_param("is", $id_pedido, $fecha_insercion);
            $stmt_sem->execute();
            $row_sem = $stmt_sem->get_result()->fetch_assoc();
            if ($row_sem) {
                $data_semaforo = array_values($row_sem);
            }
            $stmt_sem->close();
        }

        // Último estatus
        $data_ultimo_estatus = array_fill(0, 2, '');
        $stmt_last = $conn->prepare("SELECT fecha, estatus FROM semaforo2 WHERE fk_pedido = ? ORDER BY id_semaforo DESC LIMIT 1");
        if ($stmt_last) {
            $stmt_last->bind_param("i", $id_pedido);
            $stmt_last->execute();
            $row_last = $stmt_last->get_result()->fetch_assoc();
            if ($row_last) {
                $data_ultimo_estatus = [$row_last['estatus'], $row_last['fecha']];
            }
            $stmt_last->close();
        }

        // Sale tienda
        $sale_tienda_info = 'Cedis';
        $stmt_sale = $conn->prepare("SELECT productos FROM sale_tienda WHERE folio_pedido = ?");
        if ($stmt_sale) {
            $stmt_sale->bind_param("s", $folio);
            $stmt_sale->execute();
            $row_sale = $stmt_sale->get_result()->fetch_assoc();
            if ($row_sale) {
                $sale_tienda_info = $row_sale['productos'];
            }
            $stmt_sale->close();
        }

        // Motivos
        $motivo = '';
        $restricciones = '';
        $sql_motivo = '';
        if (stripos($data_ultimo_estatus[0], 'Reprogramado') !== false) {
            $sql_motivo = "SELECT motivo, restricciones FROM reprogramacion_pedidos WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
        } elseif (stripos($data_ultimo_estatus[0], 'Recoleccion') !== false) {
            $sql_motivo = "SELECT motivo, restricciones FROM recoleccion WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
        } elseif (in_array($data_ultimo_estatus[0], ['NO ENTREGADO', 'ENTREGADO', 'PARCIAL', 'CANCELADO'])) {
            $tabla = strtolower(str_replace(' ', '', $data_ultimo_estatus[0]));
            $sql_motivo = "SELECT motivo FROM $tabla WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
        }

        if ($sql_motivo) {
            $stmt_motivo = $conn->prepare($sql_motivo);
            if ($stmt_motivo) {
                $stmt_motivo->bind_param("i", $id_pedido);
                $stmt_motivo->execute();
                $row_m = $stmt_motivo->get_result()->fetch_assoc();
                if ($row_m) {
                    $motivo = $row_m['motivo'] ?? '';
                    $restricciones = $row_m['restricciones'] ?? '';
                }
                $stmt_motivo->close();
            }
        }

        // Adicionales
        $motivo_reprog = '';
        $restric_reprog = '';
        $motivo_recoleccion = '';
        $restric_recoleccion = '';

        $stmt_rp = $conn->prepare("SELECT motivo, restricciones FROM reprogramacion_pedidos WHERE pedido_id = ?");
        if ($stmt_rp) {
            $stmt_rp->bind_param("i", $id_pedido);
            $stmt_rp->execute();
            $row_rp = $stmt_rp->get_result()->fetch_assoc();
            if ($row_rp) {
                $motivo_reprog = $row_rp['motivo'];
                $restric_reprog = $row_rp['restricciones'];
            }
            $stmt_rp->close();
        }

        $stmt_rc = $conn->prepare("SELECT motivo, restricciones FROM recoleccion WHERE pedido_id = ?");
        if ($stmt_rc) {
            $stmt_rc->bind_param("i", $id_pedido);
            $stmt_rc->execute();
            $row_rc = $stmt_rc->get_result()->fetch_assoc();
            if ($row_rc) {
                $motivo_recoleccion = $row_rc['motivo'];
                $restric_recoleccion = $row_rc['restricciones'];
            }
            $stmt_rc->close();
        }

        // Cantidad
        $cantidad_entregar = ($prod['cant_entregar'] !== null && $prod['cant_entregar'] !== '') ? $prod['cant_entregar'] : $prod['Vendidos'];

        // Escribir CSV
    fputcsv($output, array_merge([
        $fecha_insercion,
        $prod['Fecha_Entrega'],
        $data_semaforo[0],
        $data_semaforo[4],
        $data_ultimo_estatus[0],
        $data_ultimo_estatus[1],
        $motivo,
        $restricciones,
        $folio,
        $clave,
        $prod['Vendidos'],
        $cantidad_entregar,
        $prod['Productos'],
        $prod['Descripcion'],
        $fabrica,
        $fabrica_pedido,
        $sale_tienda_info,
        $data_semaforo[3],
        $prod['Vendedor'],
        $prod['Sucursal'],
        $prod['programo'],
        $data_semaforo[1],
        $data_semaforo[2],
        $consolidados_string // nueva columna para consolidado
    ], $data_datos, [$prod['total_ventas'] ?? ''], [$motivo_reprog, $restric_reprog, $motivo_recoleccion, $restric_recoleccion]));
}

    // Separadores
    $fila_guion = array_fill(0, 42, str_repeat('-', 5));
    fputcsv($output, $fila_guion);
    fputcsv($output, $fila_guion);
}

$conn->close();
fclose($output);
exit;
