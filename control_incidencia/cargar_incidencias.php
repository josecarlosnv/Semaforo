<?php
require('./../php/conexion_mysql.php');

$id = isset($_POST['id_empleado']) ? intval($_POST['id_empleado']) : 0;
if ($id <= 0) {
    exit('<p style="color:red">ID no válido.</p>');
}

/* 1. Traer la info del empleado */
$stmtEmp = $conn->prepare("SELECT id_incidencia AS id_empleado,
                                  fecha_ingreso,
                                  nombre_completo,
                                  puesto,
                                  estatus
                           FROM alta
                           WHERE id_incidencia = ?");
$stmtEmp->bind_param('i', $id);
$stmtEmp->execute();
$emp = $stmtEmp->get_result()->fetch_assoc();

if (!$emp) {
    exit('<p>No existe ningún empleado con ese ID.</p>');
}

/* 2. Traer sus incidencias */
$stmtInc = $conn->prepare("SELECT id_incidencia,
                                  tipo_incidencia,
                                  pro_anticipacion,
                                  permiso,
                                  DATE_FORMAT(fecha_insercion, '%Y-%m-%d %H:%i') AS fecha,
                                  dias_permitidos
                           FROM incidencia
                           WHERE id_empleado = ?
                           ORDER BY fecha_insercion DESC");
$stmtInc->bind_param('i', $id);
$stmtInc->execute();
$incidencias = $stmtInc->get_result();

/* 3. Pintar la salida */
?>
<h3>Datos del empleado</h3>
<table border="1" cellpadding="6">
    <tr><th>ID</th><th>Nombre</th><th>Puesto</th><th>Fecha ingreso</th><th>Estatus</th></tr>
    <tr>
        <td><?= htmlspecialchars($emp['id_empleado']) ?></td>
        <td><?= htmlspecialchars($emp['nombre_completo']) ?></td>
        <td><?= htmlspecialchars($emp['puesto']) ?></td>
        <td><?= htmlspecialchars($emp['fecha_ingreso']) ?></td>
        <td><?= htmlspecialchars($emp['estatus']) ?></td>
    </tr>
</table>

<h3>Incidencias registradas</h3>
<?php if ($incidencias->num_rows === 0): ?>
    <p>Sin incidencias.</p>
<?php else: ?>
<table border="1" cellpadding="6">
    <thead>
        <tr>
            <th>ID Incidencia</th>
            <th>Tipo</th>
            <th>Anticipación</th>
            <th>Permiso</th>
            <th>Fecha inserción</th>
            <th>Dias</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $incidencias->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row['id_incidencia']) ?></td>
            <td><?= htmlspecialchars($row['tipo_incidencia']) ?></td>
            <td><?= htmlspecialchars($row['pro_anticipacion']) ?></td>
            <td><?= htmlspecialchars($row['permiso']) ?></td>
            <td><?= htmlspecialchars($row['fecha']) ?></td>
            <td><?= htmlspecialchars($row['dias_permitidos']) ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>
<?php endif; ?>
