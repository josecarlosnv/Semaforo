<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require('./../conexion_mysql.php');

// Verificamos qué formulario fue enviado según el nombre del botón
if (isset($_POST['enviar_complemento'])) {
    // Complemento a pedidos
    $clave = $_POST['clave'];
    $folio = $_POST['folio'];
    $cantidad = $_POST['cantidad'];
    $estatus = "No cerrado";
    $descripcion = $_POST['descripcion'];
    $productos = $_POST['productos'];

    $sql = "INSERT INTO productos (Clave, Folio, estatus, Vendidos, Descripcion, Productos)
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssiss", $clave, $folio, $estatus, $cantidad, $descripcion, $productos);
    $stmt->execute();

header("Location: ../../nuevasolicitud.html?exito=complemento");
exit;
} elseif (isset($_POST['subir_movimiento'])) {
    // Movimiento entre sucursales
    $folio = $_POST['folio'];
    $clave = "movimiento sucursal";
    $estatus = "No cerrado";
    $sucursal = $_POST['sucursal'];
    $tipo = $_POST['tipo_movimiento'];

    // Verifica si el folio ya existe
    $check = $conn->prepare("SELECT COUNT(*) FROM productos WHERE Folio = ?");
    $check->bind_param("s", $folio);
    $check->execute();
    $check->bind_result($existe);
    $check->fetch();
    $check->close();

    if ($existe > 0) {
        // Si ya existe, redirecciona con mensaje de error
        header("Location: ../../nuevasolicitud.html?error=folio_usado");
        exit;
    }

    // Insertar si no existe
    $sql = "INSERT INTO productos (Clave, Folio, estatus, Productos, Descripcion)
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $clave, $folio, $estatus, $sucursal, $tipo);
    $stmt->execute();

    header("Location: ../../nuevasolicitud.html?exito=movimiento");
    exit;

} elseif (isset($_POST['recolectar_proveedor'])) {
    // Recolección con proveedor
    $folio = $_POST['folio'];
    $proveedor = $_POST['proveedor'];
    $estatus = "No cerrado";
    $tipo = $_POST['tipo_recoleccion'];

    // Verifica si el folio ya existe
    $check = $conn->prepare("SELECT COUNT(*) FROM productos WHERE Folio = ?");
    $check->bind_param("s", $folio);
    $check->execute();
    $check->bind_result($existe);
    $check->fetch();
    $check->close();

    if ($existe > 0) {
        header("Location: ../../nuevasolicitud.html?error=folio_usado");
        exit;
    }

    // Insertar si no existe
    $sql = "INSERT INTO productos (Folio, estatus, Productos, Descripcion)
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $folio, $estatus, $proveedor, $tipo);
    $stmt->execute();

    header("Location: ../../nuevasolicitud.html?exito=recoleccion");
    exit;
} elseif (isset($_POST['recolectar_piso'])) {
    $folio = $_POST['folio_piso'];
    $productos = $_POST['productos_piso'];

    // Verificar si el folio ya existe en la tabla sale_tienda
    $check = $conn->prepare("SELECT COUNT(*) FROM sale_tienda WHERE folio_pedido = ?");
    $check->bind_param("s", $folio);
    $check->execute();
    $check->bind_result($existe);
    $check->fetch();
    $check->close();

    if ($existe > 0) {
        // Si existe, redirige con confirmación para actualizar
        header("Location: ../../nuevasolicitud.html?confirmar_update_piso=1&folio_piso=" . urlencode($folio) . "&productos_piso=" . urlencode($productos));
        exit;
    } else {
        // Insertar nuevo registro
        $sql = "INSERT INTO sale_tienda (folio_pedido, productos) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $folio, $productos);
        $stmt->execute();

        header("Location: ../../nuevasolicitud.html?exito=piso");
        exit;
    }
} 

else {
    echo "Formulario no reconocido.";
}

$conn->close();
?>
