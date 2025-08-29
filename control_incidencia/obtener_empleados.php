<?php
header('Content-Type: application/json; charset=utf-8');
require('./../php/conexion_mysql.php');

$sql = "SELECT id_incidencia        AS id,
               nombre_completo      AS nombre,
               puesto,
               estatus
        FROM   alta
        ORDER  BY id_incidencia ASC";

$res = $conn->query($sql);

if (!$res) {
    echo json_encode([
        'success' => false,
        'message' => 'Error en la consulta: ' . $conn->error
    ]);
    exit;
}

$empleados = [];
while ($row = $res->fetch_assoc()) {
    $empleados[] = $row;
}

echo json_encode([
    'success'   => true,
    'empleados' => $empleados
]);
