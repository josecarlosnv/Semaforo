<?php
require('./../conexion_mysql.php');

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fecha = $_POST['fecha'];
    $pedidos_count = isset($_POST['pedidos_count']) ? intval($_POST['pedidos_count']) : 1;

    $sql_check_fecha = "SELECT * FROM fecha WHERE fecha = ?";
    $stmt = $conn->prepare($sql_check_fecha);
    if ($stmt) {
        $stmt->bind_param("s", $fecha);
        $stmt->execute();
        $result_fecha = $stmt->get_result();

        if ($result_fecha->num_rows > 0) {
            $row_fecha = $result_fecha->fetch_assoc();
            $new_pedidos_count = $row_fecha['pedidos'] + $pedidos_count;

            $sql_update_fecha = "UPDATE fecha SET pedidos = ? WHERE fecha = ?";
            $stmt_update = $conn->prepare($sql_update_fecha);
            if ($stmt_update) {
                $stmt_update->bind_param("is", $new_pedidos_count, $fecha);
                if ($stmt_update->execute()) {
                    echo "Fecha actualizada exitosamente.";
                } else {
                    echo "Error al actualizar la fecha: " . $stmt_update->error;
                }
                $stmt_update->close();
            }
        } else {
            $sql_insert_fecha = "INSERT INTO fecha (fecha, pedidos) VALUES (?, ?)";
            $stmt_insert = $conn->prepare($sql_insert_fecha);
            if ($stmt_insert) {
                $stmt_insert->bind_param("si", $fecha, $pedidos_count);
                if ($stmt_insert->execute()) {
                    echo "Nueva fecha insertada exitosamente.";
                } else {
                    echo "Error al insertar la fecha: " . $stmt_insert->error;
                }
                $stmt_insert->close();
            }
        }

        $stmt->close();
    } else {
        echo "Error en la consulta: " . $conn->error;
    }
}

$conn->close();
?>
