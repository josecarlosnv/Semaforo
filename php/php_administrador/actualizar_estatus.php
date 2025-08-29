<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require('./../conexion_mysql.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $estatus = $_POST['act_estatus'];
    $pedidos = json_decode($_POST['selected_pedidos'], true);
    $num_parcial = isset($_POST['num_parcial']) ? intval($_POST['num_parcial']) : null;

    if (empty($pedidos) || !is_array($pedidos)) {
        echo "Error: No se han seleccionado pedidos o hubo un problema al procesar los datos.";
        $conn->close();
        exit();
    }

    foreach ($pedidos as $pedido) {
        $fecha = isset($pedido['fechas']) ? trim($pedido['fechas']) : ''; // Evitar error si no existe
        $id_pedido = $pedido['id_pedido'];
        $sku = $pedido['sku'];

        // Actualizar estatus en productos
        $stmt = $conn->prepare("UPDATE productos SET estatus = ? WHERE id = ?");
        $stmt->bind_param('si', $estatus, $id_pedido);
        $stmt->execute();
        $stmt->close();

        // Si estatus es PARCIAL y hay num_parcial, actualizar Vendidos
        if ($estatus === 'PARCIAL' && $num_parcial !== null) {
            $stmt = $conn->prepare("UPDATE productos SET Vendidos = ? WHERE id = ?");
            $stmt->bind_param('ii', $num_parcial, $id_pedido);
            $stmt->execute();
            $stmt->close();
        }

// Insertar en semaforo2 solo si hay fecha y existe un registro previo
if (!empty($fecha)) {
    $stmt = $conn->prepare("SELECT * FROM semaforo2 WHERE fk_pedido = ? AND fecha = ? ORDER BY id_semaforo DESC LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("is", $id_pedido, $fecha);

        if ($stmt->execute()) {
            $result = $stmt->get_result();
            if ($result) {
                $ultima_entrada = $result->fetch_assoc();
                if ($ultima_entrada) {
                    // Insertar nuevo registro con el estatus actualizado
                    $stmt_insert = $conn->prepare("
                        INSERT INTO semaforo2 (fecha, pedido_liq, autorizo, tipo_cliente, fk_pedido, estatus, idprogramo, programo) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    if ($stmt_insert) {
                        $stmt_insert->bind_param(
                            "ssssisis",
                            $ultima_entrada['fecha'],
                            $ultima_entrada['pedido_liq'],
                            $ultima_entrada['autorizo'],
                            $ultima_entrada['tipo_cliente'],
                            $ultima_entrada['fk_pedido'],
                            $estatus,
                            $ultima_entrada['idprogramo'],
                            $ultima_entrada['programo']
                        );
                        $stmt_insert->execute();
                        $stmt_insert->close();
                    }
                }
            }
        }
        $stmt->close();
    }
}


        // Actualizar fecha si es NO ENTREGADO y hay fecha
        if ($estatus === 'NO ENTREGADO' && !empty($fecha)) {
            $stmt = $conn->prepare("UPDATE fecha SET pedidos = pedidos - 1 WHERE fecha = ?");
            $stmt->bind_param('s', $fecha);
            $stmt->execute();
            $stmt->close();
        }

        // Captura de motivos
        $motivo_noentregado = $_POST['motivo_noentregado'] ?? null;
        $motivo_parcial = $_POST['motivo_parcial'] ?? null;
        $motivo_cancelado = $_POST['motivo_cancelado'] ?? null;
        $motivo_entregado = $_POST['motivo_entregado'] ?? null;

        // Inserción de motivos según estatus
        if ($estatus === 'NO ENTREGADO' && !empty($motivo_noentregado)) {
            $stmt = $conn->prepare("INSERT INTO noentregado (motivo, pedido_id) VALUES (?, ?)");
            $stmt->bind_param('si', $motivo_noentregado, $id_pedido);
            $stmt->execute();
            $stmt->close();
        }

        if ($estatus === 'PARCIAL' && !empty($motivo_parcial)) {
            $stmt = $conn->prepare("INSERT INTO parcial (motivo, pedido_id) VALUES (?, ?)");
            $stmt->bind_param('si', $motivo_parcial, $id_pedido);
            $stmt->execute();
            $stmt->close();
        }

        if ($estatus === 'CANCELADO' && !empty($motivo_cancelado)) {
            $stmt = $conn->prepare("INSERT INTO cancelado (motivo, pedido_id) VALUES (?, ?)");
            $stmt->bind_param('si', $motivo_cancelado, $id_pedido);
            $stmt->execute();
            $stmt->close();
        }

        if ($estatus === 'ENTREGADO' && !empty($motivo_entregado)) {
            $stmt = $conn->prepare("INSERT INTO entregado (motivo, pedido_id) VALUES (?, ?)");
            $stmt->bind_param('si', $motivo_entregado, $id_pedido);
            $stmt->execute();
            $stmt->close();
        }
    }

    echo "Actualización correcta de los datos";
}

$conn->close();
?>
