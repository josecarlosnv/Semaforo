<?php
require('./../conexion_mysql.php');

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $cp = $_POST['cp'];
    $lote = $_POST['lote'];
    $num_tel = $_POST['num_tel'];
    $tipo_vivienda = $_POST['tipo_vivienda'];
    $piso = $_POST['piso'];
    $elevador = $_POST['elevador'];
    $escaleras_amplias = $_POST['escaleras_amplias'];
    $restriccion_horario = $_POST['restriccion_horario'];
    $horario = $_POST['horario'];
    $permiso_acceso = $_POST['permiso_acceso'];
    $detalle_acceso = $_POST['detalle_acceso'];
    $permiso_descarga = $_POST['permiso_descarga'];
    $detalle_descarga = $_POST['detalle_descarga'];
    $userna = $_POST['username'];
    $iduser = $_POST['iduser'];
    $username = $userna . ' - ' . $_SESSION['tienda'];  
    $pedidos = json_decode($_POST['pedidos'], true);

    foreach ($pedidos as $pedido) {
        $id = $pedido['id'];  // ID del pedido/producto

        // Insertar datos en la tabla 'datos'
        $sql_insert = "INSERT INTO datos (cp, lote, num_tel, tipo_vivienda, piso, elevador, escaleras, restriccion_h, horario, per_acseso, desc_acs, per_desc, desc_desc, fk_pedido)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("sssssssssssssi", $cp, $lote, $num_tel, $tipo_vivienda, $piso, $elevador, $escaleras_amplias, $restriccion_horario, $horario, $permiso_acceso, $detalle_acceso, $permiso_descarga, $detalle_descarga, $id);

        if ($stmt_insert->execute()) {
            echo "Datos insertados correctamente para el pedido: $id<br>";
        } else {
            echo "Error al insertar los datos para el pedido: $id<br>";
        }

        $stmt_insert->close();

        // Actualizar estatus e información del programador en la tabla 'productos'
        $sql_update_producto = "UPDATE productos SET estatus = 'Programado', idprogramo = ?, programo = ? WHERE id = ?";
        $stmt_update_producto = $conn->prepare($sql_update_producto);
        $stmt_update_producto->bind_param("isi", $iduser, $username, $id);

        if ($stmt_update_producto->execute()) {
            echo "Producto actualizado a 'Programado', programado por $username (ID: $iduser) para el ID: $id<br>";
        } else {
            echo "Error al actualizar el producto: " . $stmt_update_producto->error;
        }

        $stmt_update_producto->close();
    }
    $parciales = json_decode($_POST['parcial'], true); // ahora es un array con 'id' y 'cantidad'

// Actualizar la cantidad entregada en la tabla productos
foreach ($parciales as $parcial) {
    $idCompleto = $parcial['id']; // formato: id_pedido_sku (o similar)
    $cantidadEntregar = intval($parcial['cantidad']);

    // Extraer solo el ID numérico (el de la tabla productos)
    $partes = explode('_', $idCompleto);
    $idProducto = intval($partes[0]); // suponiendo que es el primer valor

    // Hacer el UPDATE
    $sql_update_cantidad = "UPDATE productos SET cant_entregar = ? WHERE id = ?";
    $stmt_cant = $conn->prepare($sql_update_cantidad);
    $stmt_cant->bind_param("ii", $cantidadEntregar, $idProducto);

    if ($stmt_cant->execute()) {
        echo "Cantidad a entregar actualizada para ID $idProducto: $cantidadEntregar<br>";
    } else {
        echo "Error al actualizar cantidad para ID $idProducto: " . $stmt_cant->error;
    }

    $stmt_cant->close();
}

}

$conn->close();
?>
