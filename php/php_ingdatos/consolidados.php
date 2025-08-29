<?php
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

require('./../conexion_mysql.php');

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

$action = $_POST['action'] ?? '';
$id_pedido = $_POST['id_pedid'] ?? '';

if ($action == 'buscar') {
    if ($id_pedido === '') {
        echo json_encode(["success" => false, "error" => "ID vacío"]);
        exit;
    }

    $stmt = $conn->prepare("
        SELECT * FROM consolidados 
        WHERE id_pedido = ? 
           OR id_consolidado1 = ? 
           OR id_consolidado2 = ? 
           OR id_consolidado3 = ? 
           OR id_consolidado4 = ? 
           OR id_consolidado5 = ? 
        LIMIT 1
    ");

    if (!$stmt) {
        echo json_encode(["success" => false, "error" => "Error en prepare"]);
        exit;
    }

    $stmt->bind_param("ssssss", $id_pedido, $id_pedido, $id_pedido, $id_pedido, $id_pedido, $id_pedido);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($fila = $resultado->fetch_assoc()) {
        echo json_encode(["success" => true, "row" => $fila]);
    } else {
        echo json_encode(["success" => false, "error" => "No se encontró ningún registro"]);
    }
}

if ($action == 'guardar') {
    $id_pedido = $_POST['id_pedid'];
    $consolidados = [
        $_POST['id_consolidado1'] ?? null,
        $_POST['id_consolidado2'] ?? null,
        $_POST['id_consolidado3'] ?? null,
        $_POST['id_consolidado4'] ?? null,
        $_POST['id_consolidado5'] ?? null,
        $_POST['id_consolidado6'] ?? null,
    ];

    // Filtramos los consolidados que no están vacíos
    $consolidados_filtrados = array_filter($consolidados);

    // Verificar si alguno ya está consolidado
    $conflictos = [];
    $no_existentes = [];

    foreach ($consolidados_filtrados as $pedido) {
        // Primero verificar si ya está consolidado
        $stmt_check = $conn->prepare("
            SELECT id_pedido FROM consolidados 
            WHERE id_pedido = ? 
               OR id_consolidado1 = ? 
               OR id_consolidado2 = ? 
               OR id_consolidado3 = ? 
               OR id_consolidado4 = ? 
               OR id_consolidado5 = ?
            LIMIT 1
        ");
        $stmt_check->bind_param("ssssss", $pedido, $pedido, $pedido, $pedido, $pedido, $pedido);
        $stmt_check->execute();
        $resultado_check = $stmt_check->get_result();

        if ($row = $resultado_check->fetch_assoc()) {
            $conflictos[] = ["pedido" => $pedido, "consolidado_con" => $row['id_pedido']];
        }
        $stmt_check->close();

        // Verificar si existe en pedidos o productos
        $stmt_existe = $conn->prepare("
            SELECT 1 FROM pedidos WHERE pedido = ? 
            UNION 
            SELECT 1 FROM productos WHERE Folio = ?
            LIMIT 1
        ");
        $stmt_existe->bind_param("ss", $pedido, $pedido);
        $stmt_existe->execute();
        $resultado_existe = $stmt_existe->get_result();

        if ($resultado_existe->num_rows === 0) {
            $no_existentes[] = $pedido;
        }

        $stmt_existe->close();
    }

    if (!empty($conflictos)) {
        echo json_encode([
            "success" => false,
            "error" => "Uno o más pedidos ya están consolidados.",
            "detalles" => $conflictos
        ]);
        exit;
    }

    if (!empty($no_existentes)) {
        echo json_encode([
            "success" => false,
            "error" => "Uno o más pedidos no existen en 'pedidos' ni en 'productos'.",
            "no_encontrados" => $no_existentes
        ]);
        exit;
    }

    // Guardar si no hay conflictos ni pedidos inexistentes
    $sql = "INSERT INTO consolidados (id_pedido, id_consolidado1, id_consolidado2, id_consolidado3, id_consolidado4, id_consolidado5) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssss", $consolidados[0], $consolidados[1], $consolidados[2], $consolidados[3], $consolidados[4], $consolidados[5]);

    echo $stmt->execute() ? "success" : "error";
}



if ($action == 'actualizar') {
    $id_pedido_actual = $_POST['id_pedid'];
    $consolidados = [
        $_POST['id_consolidado1'] ?? null,
        $_POST['id_consolidado2'] ?? null,
        $_POST['id_consolidado3'] ?? null,
        $_POST['id_consolidado4'] ?? null,
        $_POST['id_consolidado5'] ?? null,
        $_POST['id_consolidado6'] ?? null,
    ];

    $consolidados_filtrados = array_filter($consolidados);

    // Validar existencia en pedidos o productos
    $no_encontrados = [];
    foreach ($consolidados_filtrados as $pedido) {
        $stmt_exist = $conn->prepare("SELECT 1 FROM pedidos WHERE pedido = ? UNION SELECT 1 FROM productos WHERE folio = ?");
        $stmt_exist->bind_param("ss", $pedido, $pedido);
        $stmt_exist->execute();
        $result = $stmt_exist->get_result();
        if ($result->num_rows === 0) {
            $no_encontrados[] = $pedido;
        }
        $stmt_exist->close();
    }

    if (!empty($no_encontrados)) {
        echo json_encode([
            "success" => false,
            "error" => "Algunos pedidos no existen.",
            "detalles" => $no_encontrados
        ]);
        exit;
    }

    // Validar que no estén ya consolidados en otros grupos
    $conflictos = [];
    foreach ($consolidados_filtrados as $pedido) {
        $stmt_check = $conn->prepare("
            SELECT id_pedido FROM consolidados 
            WHERE (id_pedido = ? 
               OR id_consolidado1 = ? 
               OR id_consolidado2 = ? 
               OR id_consolidado3 = ? 
               OR id_consolidado4 = ? 
               OR id_consolidado5 = ?) 
              AND id_pedido != ?
            LIMIT 1
        ");
        $stmt_check->bind_param("sssssss", $pedido, $pedido, $pedido, $pedido, $pedido, $pedido, $id_pedido_actual);
        $stmt_check->execute();
        $resultado_check = $stmt_check->get_result();

        if ($row = $resultado_check->fetch_assoc()) {
            $conflictos[] = ["pedido" => $pedido, "consolidado_con" => $row['id_pedido']];
        }

        $stmt_check->close();
    }

    if (!empty($conflictos)) {
        echo json_encode([
            "success" => false,
            "error" => "Uno o más pedidos ya están consolidados en otro grupo.",
            "detalles" => $conflictos
        ]);
        exit;
    }

    // Si todo está bien, actualizar
    $sql = "UPDATE consolidados SET id_pedido=? ,id_consolidado1=?, id_consolidado2=?, id_consolidado3=?, id_consolidado4=?, id_consolidado5=? WHERE id_pedido=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssss", $consolidados[0], $consolidados[1], $consolidados[2], $consolidados[3], $consolidados[4], $consolidados[5], $id_pedido_actual);
    echo $stmt->execute() ? "success" : "error";
}

if ($action == 'eliminar') {
    $id_pedido = $_POST['id_pedid'];

    // Verifica si existe al menos un registro
    $check_sql = "SELECT * FROM consolidados WHERE id_pedido=?  
                  OR id_consolidado1=? 
                  OR id_consolidado2=? 
                  OR id_consolidado3=? 
                  OR id_consolidado4=? 
                  OR id_consolidado5=?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ssssss", $id_pedido, $id_pedido, $id_pedido, $id_pedido, $id_pedido, $id_pedido);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows > 0) {
        $sql = "DELETE FROM consolidados WHERE id_pedido=?  
                OR id_consolidado1=? 
                OR id_consolidado2=? 
                OR id_consolidado3=? 
                OR id_consolidado4=? 
                OR id_consolidado5=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssss", $id_pedido, $id_pedido, $id_pedido, $id_pedido, $id_pedido, $id_pedido);
        echo $stmt->execute() ? "success" : "error";
    } else {
        echo "not_found";
    }
}


$stmt->close();
$conn->close();
?>
