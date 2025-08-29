<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require('conexion_mysql.php');

header('Content-Type: application/json');

$response = ['message' => ''];

try {
    // Aseg�rate de que el cuerpo de la petici�n sea correcto
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || !isset($input['pedidos'])) {
        throw new Exception("Formato de entrada no v�lido.");
    }

    $pedidos = $input['pedidos'];

    foreach ($pedidos as $pedido) {
        $fecha = $pedido['fecha'];
        $pedidoId = $pedido['pedido'];
        $pedidos_count = 1;  // Se cuenta un nuevo pedido para insertar o actualizar

        // Consulta para obtener el n�mero de pedidos en la fecha especificada
        $consultaFecha = "SELECT pedidos FROM fecha WHERE fecha = ?";
        $stmtFecha = $conn->prepare($consultaFecha);
        $stmtFecha->bind_param('s', $fecha);
        $stmtFecha->execute();
        $resultFecha = $stmtFecha->get_result();
        $rowFecha = $resultFecha->fetch_assoc();

        if ($rowFecha && $rowFecha['pedidos'] >= 80) {
            $response['message'] .= "No se puede ingresar m�s pedidos para la fecha $fecha, ya existen 80 o m�s pedidos.\n";
            continue;
        }

        // Verificar si el pedido ya existe en la tabla pedido
        $consultaPedido = "SELECT id_pedido FROM pedido WHERE id_pedido = ?";
        $stmtPedido = $conn->prepare($consultaPedido);
        $stmtPedido->bind_param('s', $pedidoId);
        $stmtPedido->execute();
        $resultPedido = $stmtPedido->get_result();

        if ($resultPedido->num_rows > 0) {
            $response['message'] .= "El pedido $pedidoId ya existe en el sistema.\n";
            continue;
        }

        // Verificar si el pedido ya existe en la tabla pedidos
        $consultaPedidos = "SELECT pedido FROM pedidos WHERE pedido = ?";
        $stmtPedidos = $conn->prepare($consultaPedidos);
        $stmtPedidos->bind_param('s', $pedidoId);
        $stmtPedidos->execute();
        $resultPedidos = $stmtPedidos->get_result();

        if ($resultPedidos->num_rows > 0) {
            $response['message'] .= "El pedido $pedidoId ya ha sido registrado en pedidos.\n";
            continue;
        }

        // Verificar si el pedido ya existe en la tabla prepedido
        $consultaPrepedido = "SELECT pedido FROM prepedido WHERE pedido = ?";
        $stmtPrepedido = $conn->prepare($consultaPrepedido);
        $stmtPrepedido->bind_param('s', $pedidoId);
        $stmtPrepedido->execute();
        $resultPrepedido = $stmtPrepedido->get_result();

        if ($resultPrepedido->num_rows > 0) {
            $response['message'] .= "El pedido $pedidoId ya existe en la tabla prepedido.\n";
            continue;
        }

        // Si el pedido no existe, lo insertamos en la tabla prepedido
        $consultaInsert = "INSERT INTO prepedido (fecha, pedido, fabrica, consolidado, consolidado2, estatus, observaciones, resultado, comentarios_embarques)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtInsert = $conn->prepare($consultaInsert);
        $stmtInsert->bind_param(
            'sssssssss',
            $pedido['fecha'],
            $pedido['pedido'],
            $pedido['almacen'],
            $pedido['consolidado_opcion'],
            $pedido['consolidado_codigo'],
            $pedido['estatus'],
            $pedido['observaciones'],
            $pedido['resultado'],
            $pedido['comentarios']
        );

        if (!$stmtInsert->execute()) {
            throw new Exception("Error al insertar el pedido: " . $stmtInsert->error);
        }

        $response['message'] .= "El pedido $pedidoId se ha registrado correctamente en prepedido.\n";

        // Actualizar o insertar en la tabla fecha
        if ($rowFecha) {
            // Si la fecha ya existe, actualizamos el n�mero de pedidos
            $new_pedidos_count = $rowFecha['pedidos'] + $pedidos_count;

            $sql_update_fecha = "UPDATE fecha SET pedidos = ? WHERE fecha = ?";
            $stmt_update = $conn->prepare($sql_update_fecha);
            if ($stmt_update) {
                $stmt_update->bind_param("is", $new_pedidos_count, $fecha);
                if ($stmt_update->execute()) {
                    $response['message'] .= "Fecha $fecha actualizada exitosamente.\n";
                } else {
                    $response['message'] .= "Error al actualizar la fecha $fecha: " . $stmt_update->error . "\n";
                }
                $stmt_update->close();
            }
        } else {
            // Si la fecha no existe, la insertamos con el conteo de pedidos
            $sql_insert_fecha = "INSERT INTO fecha (fecha, pedidos) VALUES (?, ?)";
            $stmt_insert_fecha = $conn->prepare($sql_insert_fecha);
            if ($stmt_insert_fecha) {
                $stmt_insert_fecha->bind_param("si", $fecha, $pedidos_count);
                if ($stmt_insert_fecha->execute()) {
                    $response['message'] .= "Nueva fecha $fecha insertada exitosamente.\n";
                } else {
                    $response['message'] .= "Error al insertar la fecha $fecha: " . $stmt_insert_fecha->error . "\n";
                }
                $stmt_insert_fecha->close();
            }
        }
    }

} catch (Exception $e) {
    $response['message'] = "Error: " . $e->getMessage();
}

echo json_encode($response);
?>
