<?php 


require('./../conexion_mysql.php');

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $pedido = strtolower($_POST['pedido']);
    $pedidos_relacionados = [$pedido];

    // 1. Buscar consolidado relacionado en la tabla `consolidados`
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

    $data = [];
    while ($row = $result_consolidado->fetch_assoc()) {
        foreach ($row as $value) {
            $value = strtolower($value);
            if (!empty($value) && !in_array($value, $data)) {
                $data[] = $value;
            }
        }
    }
    $consolidados_string = empty($data) ? "N/A" : implode(", ", $data);
    $pedidos_relacionados = empty($data) ? [$pedido] : $data;

    // Construir placeholders y tipos para bind_param
    $placeholders = implode(',', array_fill(0, count($pedidos_relacionados), '?'));
    $types = str_repeat('s', count($pedidos_relacionados));

    // Armar subconsultas
    $subqueries_pedidos = [];
    $subqueries_prepedido = [];

    foreach ($pedidos_relacionados as $p) {
        $subqueries_pedidos[] = "(SELECT * FROM pedidos WHERE LOWER(pedido) = ? ORDER BY id DESC LIMIT 1)";
        $subqueries_prepedido[] = "(SELECT * FROM prepedido WHERE LOWER(pedido) = ? ORDER BY id DESC LIMIT 1)";
    }

    $sql = "
    SELECT 
        p.fecha AS Fecha_Pedido,
        p.pedido AS ID_Pedido, 
        p.fabrica AS Fabrica_Pedido,
        p.consolidado2 AS Consolidado2,
        p.estatus AS Estatus_Pedido_Principal,
        p.comentarios_embarques AS Comentarios_Embarques,
        pr.id AS id_producto,  
        pr.Clave AS Clave_Producto,
        pr.Productos AS Nombre_Producto,
        pr.Modelo AS Modelo_Producto,
        pr.Proveedor AS Proveedor_Producto,
        pr.Fabrica AS fabrica_Producto,
        pr.Folio AS Folio_Pedido,
        pr.Fecha_Entrega AS Fecha_Entrega_Producto,
        pr.Vendidos AS Productos_Vendidos,
        pr.cant_entregar AS Cant_entregar,
        pr.Descripcion AS descripcion,
        pr.estatus AS Estatus_Producto,
        pr.idprogramo AS idprogramo,
        pr.programo AS programo

    FROM (" . implode(" UNION ALL ", $subqueries_pedidos) . ") p
    LEFT JOIN productos pr ON LOWER(p.pedido) = LOWER(pr.Folio)

    UNION ALL

    SELECT 
        pp.fecha AS Fecha_Pedido,
        pp.pedido AS ID_Pedido, 
        pp.fabrica AS Fabrica_Pedido,
        pp.consolidado2 AS Consolidado2,
        pp.estatus AS Estatus_Pedido_Principal,
        pp.comentarios_embarques AS Comentarios_Embarques,
        pr.id AS id_producto,  
        pr.Clave AS Clave_Producto,
        pr.Productos AS Nombre_Producto,
        pr.Modelo AS Modelo_Producto,
        pr.Proveedor AS Proveedor_Producto,
        pr.Fabrica AS fabrica_Producto,
        pr.Folio AS Folio_Pedido,
        pr.Fecha_Entrega AS Fecha_Entrega_Producto,
        pr.Vendidos AS Productos_Vendidos,
        pr.cant_entregar AS Cant_entregar,
        pr.Descripcion AS descripcion,
        pr.estatus AS Estatus_Producto,
        pr.idprogramo AS idprogramo,
        pr.programo AS programo
        FROM (" . implode(" UNION ALL ", $subqueries_prepedido) . ") pp
    LEFT JOIN productos pr ON LOWER(pp.pedido) = LOWER(pr.Folio)";

    $stmt = $conn->prepare($sql);
    $bind_params = array_merge($pedidos_relacionados, $pedidos_relacionados);
    $stmt->bind_param(str_repeat('s', count($bind_params)), ...$bind_params);
    $stmt->execute();
    $result = $stmt->get_result();
    $all_results = [];

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $all_results[] = $row;
        }
    }

    // Identificar pedidos sin resultados
    $found_pedidos = array_map('strtolower', array_unique(array_column($all_results, 'ID_Pedido')));
    $pedidos_no_encontrados = array_diff($pedidos_relacionados, $found_pedidos);
    $pedidos_no_encontrados = array_map('strtolower', $pedidos_no_encontrados);

    // Consulta a productos
    if (!empty($pedidos_no_encontrados)) {
        $sql_productos = "SELECT 
            id AS id_producto,
            Clave AS Clave_Producto,
            Productos AS Nombre_Producto,
            Folio AS ID_Pedido,
            Vendidos AS Productos_Vendidos,
            cant_entregar AS Cant_entregar,
            Descripcion AS descripcion,
            Fabrica AS fabrica_Producto,
            Fecha_Entrega AS Fecha_Entrega_Producto,
            estatus AS Estatus_Producto,
            idprogramo AS idprogramo,
            programo AS programo        
            FROM productos
        WHERE LOWER(Folio) IN (" . implode(',', array_fill(0, count($pedidos_no_encontrados), '?')) . ")";
        
        $stmt_productos = $conn->prepare($sql_productos);
        $stmt_productos->bind_param(str_repeat('s', count($pedidos_no_encontrados)), ...$pedidos_no_encontrados);
        $stmt_productos->execute();
        $result_productos = $stmt_productos->get_result();

        $found_productos = [];
        while ($row = $result_productos->fetch_assoc()) {
            $all_results[] = $row;
            $found_productos[] = strtolower($row['ID_Pedido']);
        }

        $faltantes = array_diff($pedidos_no_encontrados, $found_productos);
        $faltantes = array_map('strtolower', $faltantes);

        if (!empty($faltantes)) {
            $sql_semaforo = "SELECT 
                s.id_semaforo,
                s.fecha,
                s.pedido_liq,
                s.autorizo,
                s.tipo_cliente,    
                s.fk_pedido as id_producto, 
                s.estatus AS Estatus_Pedido_Principal,
                p.Clave AS Clave_Producto,
                p.Productos AS Nombre_Producto,
                p.Vendidos AS Productos_Vendidos,
                p.cant_entregar AS Cant_entregar,
                p.Fabrica AS fabrica_Producto,
                p.Fecha_Entrega AS Fecha_Entrega_Producto,
                p.Descripcion,
                p.Modelo AS Modelo_Producto,
                p.Proveedor AS Proveedor_Producto,
                p.Folio AS ID_Pedido
            FROM semaforo2 s
            JOIN productos p ON s.fk_pedido = p.id
            WHERE LOWER(p.Folio) IN (" . implode(',', array_fill(0, count($faltantes), '?')) . ")";

            $stmt_semaforo = $conn->prepare($sql_semaforo);
            $stmt_semaforo->bind_param(str_repeat('s', count($faltantes)), ...$faltantes);
            $stmt_semaforo->execute();
            $result_semaforo = $stmt_semaforo->get_result();

            while ($row = $result_semaforo->fetch_assoc()) {
                $all_results[] = $row;
            }
        }
    }
    
    // Mostrar resultados finales

    
    // Mostrar resultados si hay filas disponibles
    if (!empty($all_results)) {
        $mostrar_fecha_pedido = false;
        $rows = [];
usort($all_results, function($a, $b) {
    return strcmp($a['ID_Pedido'], $b['ID_Pedido']);
});
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
            if (!empty($row['Fecha_Pedido'])) {
                $mostrar_fecha_pedido = true;
            }
        }
        $ocultar = "color: transparent; user-select: text;";

        echo "<table border='1'>
        <tr>
        <th style='$ocultar'>ID</th>
        <th>Fecha Semaforo</th>
        <th>ID Pedido</th>
        <th>Estatus Pedido</th>
        <th>Cantidad</th>
        <th>Codigo de Producto</th>
        <th>Producto</th>
        <th>Descripcion</th>
        <th>Consolidado</th>
        <th>Entrega Parcial</th>
        <th>Programó</th>
        <th>Fecha Antiguo Semaforo</th>
        <th>Fecha Entrega En SM</th>
        <th>Motivo</th>
        <th>Restricciones</th>
        <th>Acción</th>
            </tr>";

foreach ($all_results as $row) {
    $estatus_final = $row['Estatus_Pedido_Principal'] == 'ENTREGADO' ? $row['Estatus_Pedido_Principal'] : $row['Estatus_Producto'];

    $motivo = '';
    $restricciones = '';

    // Consultar motivo y restricciones si es Reprogramado o Recoleccion
    if (stripos($estatus_final, 'Reprogramado') !== false) {
 $sql_motivo = "SELECT motivo, restricciones FROM reprogramacion_pedidos WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
$stmt_motivo = $conn->prepare($sql_motivo);
if (!$stmt_motivo) {
    die("Error al preparar SQL (reprogramacion): " . $conn->error);
}
        $stmt_motivo->bind_param("i", $row['id_producto']);
        $stmt_motivo->execute();
        $res_motivo = $stmt_motivo->get_result();
        if ($motivo_row = $res_motivo->fetch_assoc()) {
            $motivo = $motivo_row['motivo'];
            $restricciones = $motivo_row['restricciones'];
        }
    } elseif (stripos($estatus_final, 'Recoleccion') !== false) {
        $sql_motivo = "SELECT motivo, restricciones FROM recoleccion WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
        $stmt_motivo = $conn->prepare($sql_motivo);
        $stmt_motivo->bind_param("i", $row['id_producto']);
        $stmt_motivo->execute();
        $res_motivo = $stmt_motivo->get_result();
        if ($motivo_row = $res_motivo->fetch_assoc()) {
            $motivo = $motivo_row['motivo'];
            $restricciones = $motivo_row['restricciones'];
        }
    } elseif ($estatus_final == 'NO ENTREGADO') {
        $sql_motivo = "SELECT motivo FROM noentregado WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
        $stmt_motivo = $conn->prepare($sql_motivo);
        $stmt_motivo->bind_param("i", $row['id_producto']);
        $stmt_motivo->execute();
        $res_motivo = $stmt_motivo->get_result();
        if ($motivo_row = $res_motivo->fetch_assoc()) {
            $motivo = $motivo_row['motivo'];
        }
    }  elseif ($estatus_final == 'ENTREGADO') {
        $sql_motivo = "SELECT motivo FROM entregado WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
        $stmt_motivo = $conn->prepare($sql_motivo);
        $stmt_motivo->bind_param("i", $row['id_producto']);
        $stmt_motivo->execute();
        $res_motivo = $stmt_motivo->get_result();
        if ($motivo_row = $res_motivo->fetch_assoc()) {
            $motivo = $motivo_row['motivo'];
        }
    } elseif ($estatus_final == 'PARCIAL') {
        $sql_motivo = "SELECT motivo FROM parcial WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
        $stmt_motivo = $conn->prepare($sql_motivo);
        $stmt_motivo->bind_param("i", $row['id_producto']);
        $stmt_motivo->execute();
        $res_motivo = $stmt_motivo->get_result();
        if ($motivo_row = $res_motivo->fetch_assoc()) {
            $motivo = $motivo_row['motivo'];
        }
    } elseif ($estatus_final == 'CANCELADO') {
        $sql_motivo = "SELECT motivo FROM cancelado WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
        $stmt_motivo = $conn->prepare($sql_motivo);
        $stmt_motivo->bind_param("i", $row['id_producto']);
        $stmt_motivo->execute();
        $res_motivo = $stmt_motivo->get_result();
        if ($motivo_row = $res_motivo->fetch_assoc()) {
            $motivo = $motivo_row['motivo'];
        }
    }
            $sql_fecha = "SELECT fecha FROM semaforo2 WHERE fk_pedido = ? ORDER BY id_semaforo DESC LIMIT 1";
            $stmt_fecha = $conn->prepare($sql_fecha);
            $stmt_fecha->bind_param("i", $row['id_producto']);
            $stmt_fecha->execute();
            $result_fecha = $stmt_fecha->get_result();
            $fecha = $result_fecha->fetch_assoc()['fecha'] ?? 'No programada';
            $color = "";
            $checkbox = "";

            if ($estatus_final == 'DEVOLUCIÓN') { 
                $color = "background-color: #DC143C;";
                $checkbox = "<input type='checkbox'>";
            } elseif ($estatus_final == 'OTROS') { 
                $color = "background-color: #00FFFF;";
                $checkbox = "<input type='checkbox'>";
            }elseif ($estatus_final == 'Programacion Stand-by') { 
                $color = "background-color:rgb(0, 77, 23);";
            } elseif ($estatus_final == 'ENTREGADO') { 
                $color = "background-color: #7CFC00;";
                $checkbox = "<input type='checkbox'>";
            } elseif ($estatus_final == 'ENTREGADO CON OBS') { 
                $color = "background-color: #90EE90;";
                $checkbox = "<input type='checkbox'>";
            }elseif ($estatus_final == 'ENTREGADO EN TIENDA') { 
                $color = "background-color:rgb(162, 221, 103);";
                $checkbox = "<input type='checkbox'>";
            } elseif ($estatus_final == 'ENTREGADO PARCIAL') { 
                $color = "background-color: #FFFF00;";
                $checkbox = "<input type='checkbox'>";
            } elseif ($estatus_final == 'ERROR DE EMBARQUES') { 
                $color = "background-color: #FFFF00;";
                $checkbox = "<input type='checkbox'>";
            } elseif ($estatus_final == 'MERCANCÍA NO EMBARCADA') { 
                $color = "background-color: #F5DEB3;";
                $checkbox = "<input type='checkbox'>";
            } elseif ($estatus_final == 'CLIENTE NO DISPONIBLE') { 
                $color = "background-color: #D3D3D3;";
                $checkbox = "<input type='checkbox'>";
            } elseif ($estatus_final == 'REPROGRAMADO') { 
                $color = "background-color: #000000;";
                $checkbox = "<input type='checkbox'>";
            } elseif ($estatus_final == 'CONFIRMADO') { 
                $color = "background-color: #9b9b9b;";
                $checkbox = "<input type='checkbox'>";
            } elseif ($estatus_final == 'No cerrado') { 
                $color = "background-color: #9b9b9b;";
                $checkbox = "<input type='checkbox'>";
            } elseif ($estatus_final == 'EN PROCESO') { 
                $color = "background-color: #9b9b9b;";
                $checkbox = "<input type='checkbox'>";
            } elseif ($estatus_final == 'Programado') { 
                $color = "background-color: #0e4cff;";
                $checkbox = "<input type='checkbox'>";
            }elseif ($estatus_final == 'RECOLECTADO') { 
                $color = "background-color:rgb(97, 187, 124);";
                $checkbox = "<input type='checkbox'>";
            }elseif ($estatus_final == 'CANCELADO') { 
                $color = "background-color:rgb(255, 14, 14);";
                $checkbox = "<input type='checkbox'>";
            } elseif ($estatus_final == 'NO ENTREGADO') { 
                $color = "background-color: #DC143C;";
                $checkbox = "<input type='checkbox'>";
            } elseif ($estatus_final == 'PARCIAL') { 
                $color = "background-color: #fafa74;";
                $checkbox = "<input type='checkbox'>";
            } elseif (stripos($estatus_final, 'Recoleccion') !== false) {
                $color = "background-color:rgb(248, 131, 53);";
                $checkbox = "<input type='checkbox'>";
            } elseif (stripos($estatus_final, 'Reprogramado') !== false) {
                $color = "background-color: #FF00FF;"; // Color fucsia
                $checkbox = "<input type='checkbox'>";
            }

    echo "<tr>
        <td style='$ocultar'>{$row['id_producto']}</td>
        <td>{$fecha}</td>
        <td>{$row['ID_Pedido']}</td>
        <td style='$color'>{$estatus_final}</td>
        <td>{$row['Productos_Vendidos']}</td>
        <td>{$row['Clave_Producto']}</td>
        <td>{$row['Nombre_Producto']}</td>
        <td>{$row['descripcion']}</td>
        <td>{$consolidados_string}</td>
        <td>{$row['Cant_entregar']}</td>
        <td>{$row['programo']}</td>
        <td>{$row['Fecha_Pedido']}</td>
        <td>{$row['Fecha_Entrega_Producto']}</td>
        <td>$motivo</td>
        <td>$restricciones</td>
        <td style='$color'>$checkbox</td>
    </tr>";
}

        echo "</table>";
    } else {
        echo "No se encontraron resultados.";
    }
    echo json_encode($data, JSON_PRETTY_PRINT);

    $stmt->close();
    $conn->close();
    $stmt_consolidado->close();

}
?>
<style>
    table {
        width: 100%;
        border-collapse: collapse;
    }
    th, td {
        text-align: center;
        padding: 8px;
    }
    input[type="checkbox"] {
        transform: scale(2.5); /* Aumenta el tamaño del checkbox */
        margin: auto; /* Centra el checkbox */
    }
</style>