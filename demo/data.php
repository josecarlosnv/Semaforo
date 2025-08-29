<?php
$archivo = "data/demo_guardias_seguridad.csv";
$datos = [];

if (($handle = fopen($archivo, "r")) !== FALSE) {
    $encabezados = fgetcsv($handle, 1000, ",");
    while (($fila = fgetcsv($handle, 1000, ",")) !== FALSE) {
        $registro = array_combine($encabezados, $fila);

        // Filtrar
        if (!empty($_GET['empresa']) && $_GET['empresa'] !== $registro['Empresa']) continue;
        if (!empty($_GET['fecha']) && $_GET['fecha'] !== $registro['Fecha']) continue;
        if (!empty($_GET['turno']) && $_GET['turno'] !== $registro['Turno']) continue;

        $datos[] = $registro;
    }
    fclose($handle);
}

header('Content-Type: application/json');
echo json_encode($datos);

?>
