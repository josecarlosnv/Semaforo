<?php
header('Content-Type: application/json');

// Configuración de conexión a la base de datos
require('./../conexion_mysql.php');


// Verificar conexión
if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed: " . $conn->connect_error]);
    exit();
}

// Consulta para obtener fechas con 80 o más pedidos
$sql = "SELECT fecha FROM fecha WHERE pedidos >= 270";
$result = $conn->query($sql);

$fechasRestringidas = [];

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $fechasRestringidas[] = $row['fecha'];
    }
}

$conn->close();

// Retornar datos en formato JSON
echo json_encode($fechasRestringidas);
?>
