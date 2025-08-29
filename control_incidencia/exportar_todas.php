<?php
require('./../php/conexion_mysql.php');

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="incidencias_todas.xls"');

echo "<table border='1'>";
echo "<tr>
<th>ID</th><th>Fecha</th><th>Nombre</th><th>Puesto</th><th>Estatus</th>
<th>Tipo</th><th>Anticipacion</th><th>Permiso</th><th>Fecha Insercion</th> <th>Dias permitidos</th>
</tr>";

$query = "SELECT a.id_incidencia,
                 a.fecha_ingreso,
                 a.nombre_completo,
                 a.puesto,
                 a.estatus,
                 i.tipo_incidencia,
                 i.pro_anticipacion,
                 i.permiso,
                 i.fecha_insercion,
                 i.dias_permitidos
          FROM alta a
          LEFT JOIN incidencia i ON a.id_incidencia = i.id_empleado
          ORDER BY a.id_incidencia DESC";

$result = mysqli_query($conn, $query);

while ($row = mysqli_fetch_assoc($result)) {

    // Si NO hay incidencia (tipo_incidencia es NULL)‑‑> colocamos “Sin incidencias”
    $tipo         = $row['tipo_incidencia']   ?? 'Sin incidencias';
    $anticipacion = $row['pro_anticipacion']  ?? '‑';
    $permiso      = $row['permiso']           ?? '‑';
    $fechaIns     = $row['fecha_insercion']   ?? '‑';

    echo "<tr>
        <td>{$row['id_incidencia']}</td>
        <td>{$row['fecha_ingreso']}</td>
        <td>{$row['nombre_completo']}</td>
        <td>{$row['puesto']}</td>
        <td>{$row['estatus']}</td>
        <td>{$tipo}</td>
        <td>{$anticipacion}</td>
        <td>{$permiso}</td>
        <td>{$fechaIns}</td>
        <td>{$row['dias_permitidos']}</td>
    </tr>";
}

echo "</table>";
?>
