<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Incluir el archivo de conexión
require('./../conexion_mysql.php');
session_start();
// Verificar si se reciben los datos del formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $motivo = $_POST['motivo'];
    $restriction = $_POST['restriction'];
    $fecha_nueva = $_POST['fecha_nueva']; // Fecha nueva recibida
    $pedidos = json_decode($_POST['pedidos'], true); // Decodificar el JSON de los pedidos seleccionados (contiene id_pedido y fecha)
    $userna = $_POST['username'];
    $iduser = $_POST['iduser'];
    $username = $userna . ' - ' . $_SESSION['tienda'];  
    // Verificar si pedidos contiene datos válidos
    if (empty($pedidos)) {
        echo "No se han recibido pedidos seleccionados.";
        exit;
    }

$procesados = []; // Para evitar procesar dos veces el mismo 'id'

foreach ($pedidos as $pedido) {
    $id_pedido = $pedido['id_pedido'];
    $fecha_anterior = $pedido['fecha'];
    $id = $pedido['id'];

    $pedido_result = ['id_pedido' => $id_pedido, 'status' => 'pending', 'message' => ''];

    // Verificar si ya se procesó este id (Folio/pedido)
    if (!in_array($id, $procesados)) {
        $sql_check_entregado = "SELECT estatus FROM pedidos WHERE pedido = ? ORDER BY id DESC LIMIT 1";
$stmt_check_entregado = $conn->prepare($sql_check_entregado);
if ($stmt_check_entregado) {
    $stmt_check_entregado->bind_param("s", $id);
    $stmt_check_entregado->execute();
    $result = $stmt_check_entregado->get_result();
    $row = $result->fetch_assoc();

    if ($row && $row['estatus'] === 'ENTREGADO') {
        $sql_update_productos = "UPDATE productos SET estatus = 'ENTREGADO' WHERE Folio = ?";
        $stmt_update_productos = $conn->prepare($sql_update_productos);
        if ($stmt_update_productos) {
            $stmt_update_productos->bind_param("s", $id);
            $stmt_update_productos->execute();
            $stmt_update_productos->close();
        }

        $sql_update_pedidos = "UPDATE pedidos SET estatus = 'No cerrado' WHERE pedido = ?";
        $stmt_update_pedidos = $conn->prepare($sql_update_pedidos);
        if ($stmt_update_pedidos) {
            $stmt_update_pedidos->bind_param("s", $id);
            $stmt_update_pedidos->execute();
            $stmt_update_pedidos->close();
        }
    }

    $stmt_check_entregado->close();
}


        // Marcar este id como procesado
        $procesados[] = $id;
    }
//---------------------------------------------------------------------------------------------------------------------
    // Registrar en recolección (esto siempre se ejecuta)
    $sql = "INSERT INTO recoleccion (motivo, fecha_nueva, restricciones, pedido_id)
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('sssi', $motivo, $fecha_nueva, $restriction, $id_pedido);
        if ($stmt->execute()) {
            $pedido_result['status'] = 'ok';
            $pedido_result['message'] = "Reprogramación registrada";
        } else {
            $pedido_result['status'] = 'error';
            $pedido_result['message'] = "Error al registrar: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $pedido_result['status'] = 'error';
        $pedido_result['message'] = "Error en preparación: " . $conn->error;
    }
//---------------------------------------------------------------------------------------------------------------------

         // Actualizar estatus en la tabla productos
         $sql_check_estatus = "SELECT estatus FROM productos WHERE id = ?";
         $stmt_check_estatus = $conn->prepare($sql_check_estatus);
         $stmt_check_estatus->bind_param("i", $id_pedido);
         $stmt_check_estatus->execute();
         $result_check_estatus = $stmt_check_estatus->get_result();
         $row_estatus = $result_check_estatus->fetch_assoc()['estatus'] ?? null;
         $stmt_check_estatus->close();
    
         // Incrementar el contador de reprogramaciones en el estatus
         $reprogramado_count = 1;
         if ($row_estatus && strpos($row_estatus, 'Recoleccion') !== false) {
             $parts = explode(' ', $row_estatus);
             $reprogramado_count = intval(end($parts)) + 1;
         }
         $nuevo_estatus = 'Recoleccion ' . $reprogramado_count;
    
         // Actualizar el estatus en la tabla productos
    
    // Actualizar el estatus, idprogramo y programo en la tabla productos
    $sql_update_estatus = "UPDATE productos SET estatus = ?, idprogramo = ?, programo = ? WHERE id = ?";
    $stmt_update_estatus = $conn->prepare($sql_update_estatus);
    $stmt_update_estatus->bind_param("sisi", $nuevo_estatus, $iduser, $username, $id_pedido);
         if ($stmt_update_estatus->execute()) {
             echo "Estatus actualizado a '$nuevo_estatus' para el pedido ID: " . $id_pedido . "<br>";
         } else {
             echo "Error al actualizar el estatus para el pedido ID: " . $id_pedido . ": " . $stmt_update_estatus->error . "<br>";
         }
         $stmt_update_estatus->close();
//---------------------------------------------------------------------------------------------------------------------


             // Obtener el id_semaforo de la última entrada de semaforo2 para el fk_pedido dado
// Obtener la última entrada de semaforo2 para el fk_pedido dado
$sql_fecha = "SELECT * FROM semaforo2 WHERE fk_pedido = ? ORDER BY id_semaforo DESC LIMIT 1";
$stmt_fecha = $conn->prepare($sql_fecha);
$stmt_fecha->bind_param("i", $id_pedido);
$stmt_fecha->execute();
$result_fecha = $stmt_fecha->get_result();
$ultima_entrada = $result_fecha->fetch_assoc();
$stmt_fecha->close();

 // Insertar una nueva fila con los datos previos, pero con fecha y estatus actualizados
 $sql_insert = "INSERT INTO semaforo2 (fecha, fk_pedido, estatus, idprogramo, programo) 
                VALUES (?, ?, ?, ?, ?)";
 $stmt_insert = $conn->prepare($sql_insert);
 if ($stmt_insert) {
     $stmt_insert->bind_param(
         "sisis",
         $fecha_nueva,
         $id_pedido,
         $nuevo_estatus,
         $iduser,
         $username
     );

     if ($stmt_insert->execute()) {
         echo "Nueva entrada insertada en semaforo2 para el pedido ID: " . $id_pedido . "<br>";
     } else {
         echo "Error al insertar nueva entrada en semaforo2: " . $stmt_insert->error . "<br>";
     }

     $stmt_insert->close();
 } else {
     echo "Error en la preparación de la consulta de inserción: " . $conn->error . "<br>";
 }
//---------------------------------------------------------------------------------------------------------------------

     // Verificar si la nueva fecha existe en la tabla fecha
     $sql_check_fecha = "SELECT id_fecha, pedidos FROM fecha WHERE fecha = ?";
     $stmt_check_fecha = $conn->prepare($sql_check_fecha);
     if ($stmt_check_fecha) {
         $stmt_check_fecha->bind_param("s", $fecha_nueva);
         $stmt_check_fecha->execute();
         $result_check_fecha = $stmt_check_fecha->get_result();
         $row = $result_check_fecha->fetch_assoc();

         if ($row) {
             // Si la fecha ya existe, actualizar el campo pedidos sumando 1
             $id_fecha = $row['id_fecha'];
             $pedidos_actual = $row['pedidos'] + 1;

             $sql_update_fecha = "UPDATE fecha SET pedidos = ? WHERE id_fecha = ?";
             $stmt_update_fecha = $conn->prepare($sql_update_fecha);
             if ($stmt_update_fecha) {
                 $stmt_update_fecha->bind_param("ii", $pedidos_actual, $id_fecha);
                 if ($stmt_update_fecha->execute()) {
                     echo "Pedidos actualizados para la nueva fecha: " . $fecha_nueva . "<br>";
                 } else {
                     echo "Error al actualizar pedidos para la nueva fecha: " . $stmt_update_fecha->error . "<br>";
                 }
                 $stmt_update_fecha->close();
             }
         } else {
             // Si la fecha no existe, insertarla con pedidos = 1
             $sql_insert_fecha = "INSERT INTO fecha (fecha, pedidos) VALUES (?, 1)";
             $stmt_insert_fecha = $conn->prepare($sql_insert_fecha);
             if ($stmt_insert_fecha) {
                 $stmt_insert_fecha->bind_param("s", $fecha_nueva);
                 if ($stmt_insert_fecha->execute()) {
                     echo "Nueva fecha insertada: " . $fecha_nueva . " con 1 pedido.<br>";
                 } else {
                     echo "Error al insertar nueva fecha: " . $stmt_insert_fecha->error . "<br>";
                 }
                 $stmt_insert_fecha->close();
             }
         }
         $stmt_check_fecha->close();
     } else {
         echo "Error en la preparación de la consulta para verificar la fecha: " . $conn->error . "<br>";
     }

// Restar 1 a la fecha anterior en la tabla fecha
if (!empty($fecha_anterior) && $fecha_anterior !== "No programada") {
    $sql_check_fecha_anterior = "SELECT id_fecha, pedidos FROM fecha WHERE fecha = ?";
    $stmt_check_fecha_anterior = $conn->prepare($sql_check_fecha_anterior);
    if ($stmt_check_fecha_anterior) {
        $stmt_check_fecha_anterior->bind_param("s", $fecha_anterior);
        $stmt_check_fecha_anterior->execute();
        $result_check_fecha_anterior = $stmt_check_fecha_anterior->get_result();
        $row_anterior = $result_check_fecha_anterior->fetch_assoc();

        if ($row_anterior) {
            // Si existe la fecha anterior, restar 1 al campo pedidos
            $id_fecha_anterior = $row_anterior['id_fecha'];
            $pedidos_anterior = $row_anterior['pedidos'] - 1;

            // Asegurarse de que el valor de pedidos no sea negativo
            $pedidos_anterior = max($pedidos_anterior, 0);

            $sql_update_fecha_anterior = "UPDATE fecha SET pedidos = ? WHERE id_fecha = ?";
            $stmt_update_fecha_anterior = $conn->prepare($sql_update_fecha_anterior);
            if ($stmt_update_fecha_anterior) {
                $stmt_update_fecha_anterior->bind_param("ii", $pedidos_anterior, $id_fecha_anterior);
                if ($stmt_update_fecha_anterior->execute()) {
                    echo "Pedidos actualizados para la fecha anterior: " . $fecha_anterior . "<br>";
                } else {
                    echo "Error al actualizar pedidos para la fecha anterior: " . $stmt_update_fecha_anterior->error . "<br>";
                }
                $stmt_update_fecha_anterior->close();
            }
        } else {
            echo "La fecha anterior no existe en la tabla: " . $fecha_anterior . "<br>";
        }
        $stmt_check_fecha_anterior->close();
    } else {
        echo "Error en la preparación de la consulta para la fecha anterior: " . $conn->error . "<br>";
    }
}

 

}

    
    
}
// Cerrar la conexión
$conn->close();
?>
