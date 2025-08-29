<?php
require('./../php/conexion_mysql.php');
date_default_timezone_set('America/Mexico_City');

/* ────────────────────────────────
 * 1)  Actualizar automáticamente
 *     ≥ 90 días  →  estatus = 'base'
 * ──────────────────────────────── */
$update90 = "
    UPDATE alta
    SET estatus = 'base'
    WHERE estatus = 'a_prueba'
      AND DATEDIFF(CURDATE(), fecha_ingreso) >= 90
";
mysqli_query($conn, $update90);

/* ────────────────────────────────
 * 2)  Seleccionar empleados para
 *     mostrar notificaciones
 * ────────────────────────────────
 *  • a_prueba  &  85‑89 días
 *  • base      &  90  días
 */
$sql = "
    SELECT id_incidencia,
           nombre_completo,
           DATEDIFF(CURDATE(), fecha_ingreso) AS dias,
           estatus
    FROM alta
    WHERE (estatus = 'a_prueba' AND DATEDIFF(CURDATE(), fecha_ingreso) BETWEEN 85 AND 89)
       OR (estatus = 'base'     AND DATEDIFF(CURDATE(), fecha_ingreso) = 90)
";
$result = mysqli_query($conn, $sql);

$avisos = [];
while ($row = mysqli_fetch_assoc($result)) {
    $avisos[] = $row;          // Incluimos tal cual; el JS decide el texto
}

/* ────────────────────────────────
 * 3)  Respuesta JSON
 * ──────────────────────────────── */
header('Content-Type: application/json');
echo json_encode(['notify' => $avisos]);
?>
