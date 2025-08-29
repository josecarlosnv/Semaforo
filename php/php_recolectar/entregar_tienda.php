<?php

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

         $nuevo_estatus = 'ENTREGADO EN TIENDA';
    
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



 

}

    
    
}
// Cerrar la conexión
$conn->close();
?>
