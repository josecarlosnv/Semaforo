<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Incluir el archivo de conexión
require('./../conexion_mysql.php');
session_start();

// Verificar si se reciben los datos del formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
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

//---------------------------------------------------------------------------------------------------------------------

//---------------------------------------------------------------------------------------------------------------------

         $nuevo_estatus = 'Programacion Stand-by';
    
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
         $fecha_anterior,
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

$notificados = []; // Para controlar que no se repita por pedido-fecha


 

}

    
    
}
foreach ($pedidos as $pedido) {
    $id_pedido = $pedido['id'];   // 🔹 aquí estaba el error, antes usabas 'id'
    $fecha_anterior = $pedido['fecha'];

    // Normalizar clave única por pedido-fecha
    $clave = $id_pedido . '_' . $fecha_anterior;

    if (!isset($notificados[$clave]) && !empty($fecha_anterior) && 
        $fecha_anterior !== "No programada" && $fecha_anterior !== "0000-00-00") {

        $fecha_actual = new DateTime(); 
        $fecha_limite = clone $fecha_actual;
        $fecha_limite->modify('+3 days'); // 72 horas

        $fecha_ant_obj = DateTime::createFromFormat('Y-m-d', $fecha_anterior);

        if ($fecha_ant_obj && $fecha_ant_obj <= $fecha_limite) {
            $mensaje = "El pedido '$id_pedido' con fecha '$fecha_anterior' pasó a Stand-by.";

            $notifSQL = "INSERT INTO notificaciones (mensaje) VALUES (?)";
            $stmt = $conn->prepare($notifSQL);

            if ($stmt) {
                $stmt->bind_param("s", $mensaje);
                $stmt->execute();
                $stmt->close();

                echo "✅ Notificación enviada para el pedido $id_pedido con fecha $fecha_anterior<br>";
            }
        } else {
            echo "⏩ No se envió notificación porque la fecha $fecha_anterior supera las 72 horas para el pedido $id_pedido.<br>";
        }

        $notificados[$clave] = true;
    }
}

// Cerrar la conexión
$conn->close();
?>
