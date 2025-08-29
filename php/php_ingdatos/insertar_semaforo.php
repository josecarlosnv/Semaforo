<?php
require('./../conexion_mysql.php');

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_pedido = $_POST['id_pedido'];
    $sku = $_POST['clave_producto']; // SKU desde la petición
    $fecha = $_POST['fecha'];
    $pedido_liq = $_POST['pedido_liq'];
    $autorizo = $_POST['autorizo'];
    $tipo_cliente = $_POST['tipo_cliente'];
    $fk_pedido = $_POST['id']; // Ya obtenemos el fk_pedido directamente
    $pedidos = json_decode($_POST['pedidos'], true);
    $estatus = "Programado";
    $userna = $_POST['username'];
    $iduser = $_POST['iduser'];
    $username = $userna . ' - ' . $_SESSION['tienda'];  
    // Generar el id_semaforo
            $id = $pedido['id'];  // Usamos la variable 'id' que se envía desde JavaScript

    // Insertar los datos en la tabla `semaforo`
    $sql_insert = "INSERT INTO semaforo2 (fecha, pedido_liq, autorizo, tipo_cliente, fk_pedido, estatus, idprogramo, programo) 
                   VALUES ( ?, ?, ?, ?, ?,?,?,?)";
    $stmt_insert = $conn->prepare($sql_insert);
    $stmt_insert->bind_param("ssssisis", $fecha, $pedido_liq, $autorizo, $tipo_cliente, $id_pedido, $estatus,$iduser,$username  );

    if ($stmt_insert->execute()) {
        echo "Datos insertados correctamente en la tabla semaforo.";
    } else {
        echo "Error al insertar los datos en la tabla semaforo: " . $stmt_insert->error;
    }

    $stmt_insert->close();
}

$conn->close();
?>
