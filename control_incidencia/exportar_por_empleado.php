<?php
require('./../php/conexion_mysql.php');

$id = intval($_GET['id_empleado'] ?? 0);

if (!$id) {
    die('ID inválido');
}

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="incidencias_empleado_'.$id.'.xls"');

echo "<table border='1'>";
echo "<tr>
<th>ID</th><th>Fecha</th><th>Nombre</th><th>Puesto</th><th>Estatus</th>
<th>Tipo</th><th>Anticipacion</th><th>Permiso</th><th>Fecha Insercion</th><th>Dias permitidos</th>
</tr>";

$query = "SELECT a.id_incidencia, a.fecha_ingreso, a.nombre_completo, a.puesto, a.estatus,
                 i.tipo_incidencia, i.pro_anticipacion, i.permiso, i.fecha_insercion, i.dias_permitidos
          FROM alta a
          LEFT JOIN incidencia i ON a.id_incidencia = i.id_empleado
          WHERE a.id_incidencia = $id";

$result = mysqli_query($conn, $query);

while($row = mysqli_fetch_assoc($result)) {
    echo "<tr>
        <td>{$row['id_incidencia']}</td>
        <td>{$row['fecha_ingreso']}</td>
        <td>{$row['nombre_completo']}</td>
        <td>{$row['puesto']}</td>
        <td>{$row['estatus']}</td>
        <td>{$row['tipo_incidencia']}</td>
        <td>{$row['pro_anticipacion']}</td>
        <td>{$row['permiso']}</td>
        <td>{$row['fecha_insercion']}</td>
        <td>{$row['dias_permitidos']}</td>
    </tr>";
}
echo "</table>";
?>
