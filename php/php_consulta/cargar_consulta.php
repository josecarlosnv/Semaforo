<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require('./../conexion_mysql.php');

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_pedido = $_POST['fecha'];

    // Consulta principal
    $sql = "SELECT 
        s.id_semaforo,
        s.fecha,
        s.pedido_liq,
        s.autorizo,
        s.tipo_cliente,    
        s.fk_pedido,
        s.estatus,
        p.Clave,
        p.Productos,
        p.Vendidos,
        p.cant_entregar,
        p.Descripcion,
        p.Modelo,
        p.Proveedor,
        p.Folio,
        p.programo,
        p.Fecha_Entrega
    FROM 
        semaforo2 s
    JOIN 
        productos p ON s.fk_pedido = p.id
INNER JOIN (
    SELECT fk_pedido, MAX(id_semaforo) AS max_id
    FROM semaforo2
    GROUP BY fk_pedido
) ultimos ON s.fk_pedido = ultimos.fk_pedido AND s.id_semaforo = ultimos.max_id
WHERE 
    s.fecha = ?

        ORDER BY p.Folio ASC";  // <-- Esta línea es clave


    $stmt = $conn->prepare($sql);
$stmt->bind_param("s", $id_pedido);
    $stmt->execute();
    $result = $stmt->get_result();

    $rows = $result->fetch_all(MYSQLI_ASSOC);

    if (count($rows) > 0) {
        echo "<table border='1'>
                <tr>
                    <th>ID </th>
                    <th>Fecha Semaforo</th>
                    <th>ID Pedido</th>
                    <th>Estatus Pedido</th>
                    <th>Cantidad</th>
                    <th>Código de Producto</th>
                    <th>Producto</th>
                    <th>Descripción</th>
                    <th>Consolidado</th>
                    <th>Entrega Parcial</th>
                    <th>Programó</th>
                    <th>Fecha Entrega En SM</th>
                    <th>Motivo</th>
                    <th>Restricciones</th>
                    <th>Último Estatus</th>
                    <th>Fecha Último Estatus</th>
                    <th>Acción</th>
                </tr>";

        foreach ($rows as $row) {
            $folio = strtolower($row['Folio']);
            $consolidados_string = "N/A";

            $fk_pedido = $row['fk_pedido'];
$stmt_last = $conn->prepare("SELECT fecha, estatus FROM semaforo2 WHERE fk_pedido = ? ORDER BY id_semaforo DESC LIMIT 1");
$stmt_last->bind_param("i", $fk_pedido);
$stmt_last->execute();
$row_last = $stmt_last->get_result()->fetch_assoc();
$stmt_last->close();

$data_ultimo_estatus = $row_last ? [$row_last['estatus'], $row_last['fecha']] : array_fill(0, 2, '');


$color_ultimo = "";
switch ($data_ultimo_estatus[0]) {
    case 'DEVOLUCIÓN':
        $color_ultimo = "background-color: #DC143C;";
        break;
    case 'OTROS':
        $color_ultimo = "background-color: #00FFFF;";
        break;
    case 'ENTREGADO':
        $color_ultimo = "background-color: #7CFC00;";
        break;
    case 'ENTREGADO CON OBS':
        $color_ultimo = "background-color: #90EE90;";
        break;
    case 'Programacion Stand-by':
        $color_ultimo = "background-color: rgb(0, 77, 23);";
        break;
    case 'ENTREGADO EN TIENDA':
        $color_ultimo = "background-color: rgb(162, 221, 103);";
        break;
    case 'ENTREGADO PARCIAL':
        $color_ultimo = "background-color: #FFFF00;";
        break;
    case 'MERCANCÍA NO EMBARCADA':
        $color_ultimo = "background-color: #F5DEB3;";
        break;
    case 'Programacion Stand-b':
        $color_ultimo = "background-color: #D3D3D3;";
        break;
    case 'CLIENTE NO DISPONIBLE':
        $color_ultimo = "background-color: #D3D3D3;";
        break;
    case 'REPROGRAMADO':
        $color_ultimo = "background-color: #000000;";
        break;
    case 'EN PROCESO':
        $color_ultimo = "background-color: #9b9b9b;";
        break;
    case 'Programado':
        $color_ultimo = "background-color: #0e4cff;";
        break;
    case 'RECOLECTADO':
        $color_ultimo = "background-color: rgb(97, 187, 124);";
        break;
    case 'CANCELADO':
        $color_ultimo = "background-color: rgb(255, 14, 14);";
        break;
    case 'PARCIAL':
        $color_ultimo = "background-color: #fafa74;";
        break;
    case 'NO ENTREGADO':
        $color_ultimo = "background-color: #DC143C;";
        break;
    case 'Recolección':
        $color_ultimo = "background-color: #rgb(248, 131, 53);";
        break;
    default:
        if (!empty($data_ultimo_estatus[0]) && stripos($data_ultimo_estatus[0], 'Recoleccion') !== false) {
            $color_ultimo = "background-color:rgb(248, 131, 53);";
        } elseif (!empty($data_ultimo_estatus[0]) && stripos($data_ultimo_estatus[0], 'Reprogramado') !== false) {
            $color_ultimo = "background-color: #FF00FF;";
        }
        break;
}


            // Buscar consolidados para ese folio
            $sql_consolidado = "SELECT id_pedido, id_consolidado1, id_consolidado2, id_consolidado3, id_consolidado4, id_consolidado5 
                                FROM consolidados 
                                WHERE LOWER(id_pedido) = ? 
                                OR LOWER(id_consolidado1) = ? 
                                OR LOWER(id_consolidado2) = ? 
                                OR LOWER(id_consolidado3) = ? 
                                OR LOWER(id_consolidado4) = ? 
                                OR LOWER(id_consolidado5) = ?";

            $stmt_con = $conn->prepare($sql_consolidado);
            $stmt_con->bind_param("ssssss", $folio, $folio, $folio, $folio, $folio, $folio);
            $stmt_con->execute();
            $result_con = $stmt_con->get_result();

            $data = [];
            while ($row_con = $result_con->fetch_assoc()) {
                foreach ($row_con as $value) {
                    $value = strtolower($value);
                    if (!empty($value) && !in_array($value, $data)) {
                        $data[] = $value;
                    }
                }
            }

            if (!empty($data)) {
                $consolidados_string = implode(", ", $data);
            }

            // Colores y checkbox según estatus
            $color = "";
            $checkbox = "";
            $estatus = $row["estatus"];

            switch ($estatus) {                
                case 'DEVOLUCIÓN':
                    $color = "background-color: #DC143C;";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'OTROS':
                    $color = "background-color: #00FFFF;";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'ENTREGADO':
                    $color = "background-color: #7CFC00;";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'ENTREGADO CON OBS':
                    $color = "background-color: #90EE90;";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'Programacion Stand-by':
                    $color = "background-color: rgb(0, 77, 23);";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'ENTREGADO EN TIENDA':
                    $color = "background-color: rgb(162, 221, 103);";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'ENTREGADO PARCIAL':
                    $color = "background-color: #FFFF00;";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'MERCANCÍA NO EMBARCADA':
                    $color = "background-color: #F5DEB3;";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'Programacion Stand-b':
                    $color = "background-color: #D3D3D3;";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'CLIENTE NO DISPONIBLE':
                    $color = "background-color: #D3D3D3;";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'REPROGRAMADO':
                    $color = "background-color: #000000;";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'EN PROCESO':
                    $color = "background-color: #9b9b9b;";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'Programado':
                    $color = "background-color: #0e4cff;";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'RECOLECTADO':
                    $color = "background-color: rgb(97, 187, 124);";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'CANCELADO':
                    $color = "background-color: rgb(255, 14, 14);";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'PARCIAL':
                    $color = "background-color: #fafa74;";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'NO ENTREGADO':
                    $color = "background-color: #DC143C;";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case 'Recolección':
                    $color = "background-color: #rgb(248, 131, 53);";
                    $checkbox = "<input type='checkbox'>";
                    break;
                case (stripos($estatus, 'Recoleccion') !== false):
                    $color = "background-color:rgb(248, 131, 53);"; // Color fucsia
                    $checkbox = "<input type='checkbox'>";
                    break;
                default:
                    if (!empty($estatus) && stripos($estatus, 'Reprogramado') !== false) {
                        $color = "background-color: #FF00FF;";
                        $checkbox = "<input type='checkbox'>";
                    } 
                    break;
            }

            // Imprimir fila
            $motivo = '';
$restricciones = '';

if (stripos($estatus, 'Reprogramado') !== false) {
    $sql_motivo = "SELECT motivo, restricciones FROM reprogramacion_pedidos WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
    $stmt_motivo = $conn->prepare($sql_motivo);
    $stmt_motivo->bind_param("i", $row['fk_pedido']);
    $stmt_motivo->execute();
    $res_motivo = $stmt_motivo->get_result();
    if ($motivo_row = $res_motivo->fetch_assoc()) {
        $motivo = $motivo_row['motivo'];
        $restricciones = $motivo_row['restricciones'];
    }
} elseif (stripos($estatus, 'Recoleccion') !== false) {
    $sql_motivo = "SELECT motivo, restricciones FROM recoleccion WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
    $stmt_motivo = $conn->prepare($sql_motivo);
    $stmt_motivo->bind_param("i", $row['fk_pedido']);
    $stmt_motivo->execute();
    $res_motivo = $stmt_motivo->get_result();
    if ($motivo_row = $res_motivo->fetch_assoc()) {
        $motivo = $motivo_row['motivo'];
        $restricciones = $motivo_row['restricciones'];
    }
} elseif ($estatus === 'NO ENTREGADO') {
    $sql_motivo = "SELECT motivo FROM noentregado WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
    $stmt_motivo = $conn->prepare($sql_motivo);
    $stmt_motivo->bind_param("i", $row['fk_pedido']);
    $stmt_motivo->execute();
    $res_motivo = $stmt_motivo->get_result();
    if ($motivo_row = $res_motivo->fetch_assoc()) {
        $motivo = $motivo_row['motivo'];
    }
}elseif ($estatus === 'ENTREGADO') {
    $sql_motivo = "SELECT motivo FROM entregado WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
    $stmt_motivo = $conn->prepare($sql_motivo);
    $stmt_motivo->bind_param("i", $row['fk_pedido']);
    $stmt_motivo->execute();
    $res_motivo = $stmt_motivo->get_result();
    if ($motivo_row = $res_motivo->fetch_assoc()) {
        $motivo = $motivo_row['motivo'];
    }
}elseif ($estatus === 'PARCIAL') {
    $sql_motivo = "SELECT motivo FROM parcial WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
    $stmt_motivo = $conn->prepare($sql_motivo);
    $stmt_motivo->bind_param("i", $row['fk_pedido']);
    $stmt_motivo->execute();
    $res_motivo = $stmt_motivo->get_result();
    if ($motivo_row = $res_motivo->fetch_assoc()) {
        $motivo = $motivo_row['motivo'];
    }
}elseif ($estatus === 'CANCELADO') {
    $sql_motivo = "SELECT motivo FROM cancelado WHERE pedido_id = ? ORDER BY id DESC LIMIT 1";
    $stmt_motivo = $conn->prepare($sql_motivo);
    $stmt_motivo->bind_param("i", $row['fk_pedido']);
    $stmt_motivo->execute();
    $res_motivo = $stmt_motivo->get_result();
    if ($motivo_row = $res_motivo->fetch_assoc()) {
        $motivo = $motivo_row['motivo'];
    }
}

            echo "<tr>
                    <td>{$row['fk_pedido']}</td>
                    <td>{$row['fecha']}</td>
                    <td>{$row['Folio']}</td>
                    <td>{$row['estatus']}</td>
                    <td>{$row['Vendidos']}</td>
                    <td>{$row['Clave']}</td>
                    <td>{$row['Productos']}</td>
                    <td>{$row['Descripcion']}</td>
                    <td>{$consolidados_string}</td>
                    <td>{$row['cant_entregar']}</td>
                    <td>{$row['programo']}</td>
                    <td>{$row['Fecha_Entrega']}</td>
                    <td>$motivo</td>
                    <td>$restricciones</td>
                    <td style='$color_ultimo'>{$data_ultimo_estatus[0]}</td>
                    <td>{$data_ultimo_estatus[1]}</td>
                    <td style='$color'>$checkbox</td>
                </tr>";
        }

        echo "</table>";
    } else {
        echo "No se encontraron resultados para la Fecha: " . $id_pedido;
    }

    $stmt->close();
    $conn->close();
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
        transform: scale(4.5);
        margin: auto;
    }
</style>
