<?php
require('./../conexion_mysql.php');

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $pedidos = $data['pedidos'] ?? [];

    if (!empty($pedidos)) {
        $output = "<table border='1'>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo de Cliente</th>
                        <th>Estatus</th>
                        <th>Programó</th>
                        <th>Fecha de Inserción</th>
                    </tr>";

        foreach ($pedidos as $pedido) {
            $id_pedido = $conn->real_escape_string($pedido['id_pedido']);

            $sql_semaforo = "SELECT 
                                id_semaforo,
                                fecha,
                                pedido_liq,
                                autorizo,
                                tipo_cliente,
                                fk_pedido,
                                estatus,
                                idprogramo,
                                programo,
                                fecha_insercion
                            FROM 
                                semaforo2
                            WHERE 
                                fk_pedido = ?";

            $stmt_semaforo = $conn->prepare($sql_semaforo);
            if ($stmt_semaforo) {
                $stmt_semaforo->bind_param("s", $id_pedido);
                $stmt_semaforo->execute();
                $result_semaforo = $stmt_semaforo->get_result();

                if ($result_semaforo->num_rows > 0) {
                    while ($row = $result_semaforo->fetch_assoc()) {
                        // Color del estatus
                        switch ($row['estatus']) {
                            case 'DEVOLUCIÓN':
                                $color = "#DC143C;";
                                break;

                        }

                        $output .= "<tr>
                                        <td>{$row['fecha']}</td>
                                        <td>{$row['tipo_cliente']}</td>
                                        <td style='background-color: $color;'>{$row['estatus']}</td>
                                        <td>{$row['programo']}</td>
                                        <td>{$row['fecha_insercion']}</td>
                                    </tr>";
                    }
                } else {
                    $output .= "<tr><td colspan='10'>No se encontraron resultados para el pedido: $id_pedido</td></tr>";
                }
                $stmt_semaforo->close();
            }
        }

        $output .= "</table>";
        echo $output;
    } else {
        echo "No se han proporcionado pedidos.";
    }
}

$conn->close();
?>
