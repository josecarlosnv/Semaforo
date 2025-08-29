<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require('./../conexion_mysql.php');

if (isset($_GET['folio_piso']) && isset($_GET['productos_piso'])) {
    $folio = $_GET['folio_piso'];
    $productos = $_GET['productos_piso'];

    $sql = "UPDATE sale_tienda SET productos = ?, fecha_insercion = CURRENT_TIMESTAMP WHERE folio_pedido = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $productos, $folio);
    $stmt->execute();

    header("Location: ../../nuevasolicitud.html?exito=update_piso");
    exit;
} else {
    echo "Faltan parámetros para actualizar.";
}

$conn->close();
