<?php
session_start();
include './../conexion_mysql.php';

// Fecha actual
$fechaActual = new DateTime();

// Obtener TODAS las notificaciones que cumplen el filtro
$query = "
    SELECT id_notificacion, mensaje, fecha, leido_en
    FROM notificaciones
    WHERE (leido = FALSE OR (leido = TRUE AND fecha >= NOW() - INTERVAL 32 HOUR))
    ORDER BY fecha DESC
";
$result = $conn->query($query);

$ultimasNotificaciones = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $mensaje = $row['mensaje'];

        // Si es de tipo "Stand-by", se agrega siempre (sin filtro por pedido)
        if (stripos($mensaje, "pasó a Stand-by") !== false) {
            $ultimasNotificaciones[] = $row; 
            continue;
        }

        // Extraer código de pedido (con o sin comillas simples)
        if (preg_match("/pedido\s+'?([A-Z0-9]+)'?/i", $mensaje, $match)) {
            $pedido = $match[1];

            // Solo guardar si no lo hemos agregado antes (ordenado por fecha DESC)
            if (!isset($ultimasNotificaciones[$pedido])) {
                $ultimasNotificaciones[$pedido] = $row;
            }
        }
    }

    echo "<ul>";
    foreach ($ultimasNotificaciones as $row) {
        $mensaje = $row['mensaje'];
        $colorEstilo = "";

        // 👉 Color especial para Stand-by
        if (stripos($mensaje, "pasó a Stand-by") !== false) {
            $colorEstilo = "style='background-color: #d072ee;  
                border: 1px solid #ddd;
                border-radius: 8px;
                padding: 15px;
                margin-bottom: 10px;'";
        }

        // Si es una reprogramación
        elseif (stripos($mensaje, 'salió de la fecha') !== false && stripos($mensaje, 'agregó a la fecha') !== false) {
            if (preg_match_all('/\d{4}-\d{2}-\d{2}/', $mensaje, $matches) && count($matches[0]) >= 2) {
                $fechaSalida = DateTime::createFromFormat('Y-m-d', $matches[0][0]);
                $fechaEntrada = DateTime::createFromFormat('Y-m-d', $matches[0][1]);

                $horasSalida = abs(($fechaSalida->getTimestamp() - $fechaActual->getTimestamp()) / 3600);
                $horasEntrada = abs(($fechaEntrada->getTimestamp() - $fechaActual->getTimestamp()) / 3600);

                $salidaCerrada = ($horasSalida <= 72);
                $entradaCerrada = ($horasEntrada <= 72);

                if ($salidaCerrada && $entradaCerrada) {
                    $colorEstilo = "style='background-color: #bfbfbf;  border: 1px solid #ddd;
                        border-radius: 8px;
                        padding: 15px;
                        margin-bottom: 10px;'";
                } elseif ($salidaCerrada) {
                    $colorEstilo = "style='background-color: #e8ba5f;  border: 1px solid #ddd;
                        border-radius: 8px;
                        padding: 15px;
                        margin-bottom: 10px;'";
                } elseif ($entradaCerrada) {
                    $colorEstilo = "style='background-color: #e85f5f;  border: 1px solid #ddd;
                        border-radius: 8px;
                        padding: 15px;
                        margin-bottom: 10px;'";
                }
            }
        }

        // Prefijo por tipo de mensaje
if (stripos($mensaje, 'restricciones de entrega') !== false) {
    $prefijo = "🚚 Atención: ";

    // Extraer folio de pedido (ejemplo: 'met2176')
    if (preg_match("/pedido\s+'?([A-Z0-9]+)'?/i", $mensaje, $match)) {
        $folio = $match[1];

        // Buscar en productos para obtener id
        $stmtProd = $conn->prepare("SELECT id FROM productos WHERE LOWER(Folio) = LOWER(?) LIMIT 1");
        $stmtProd->bind_param("s", $folio);
        $stmtProd->execute();
        $resProd = $stmtProd->get_result();

        if ($resProd && $rowProd = $resProd->fetch_assoc()) {
            $idProducto = $rowProd['id'];

            // Buscar en semaforo2 la última inserción relacionada a este producto
            $stmtSem = $conn->prepare("
                SELECT fecha 
                FROM semaforo2 
                WHERE fk_pedido = ? 
                ORDER BY fecha_insercion DESC 
                LIMIT 1
            ");
            $stmtSem->bind_param("i", $idProducto);
            $stmtSem->execute();
            $resSem = $stmtSem->get_result();

            if ($resSem && $rowSem = $resSem->fetch_assoc()) {
                $fechaSemaforo = DateTime::createFromFormat('Y-m-d', $rowSem['fecha']);
                
                if ($fechaSemaforo) {
                    $horasDiferencia = abs(($fechaActual->getTimestamp() - $fechaSemaforo->getTimestamp()) / 3600);

                    // 👉 Si está dentro de las últimas 72 horas, pintamos morado
                    if ($horasDiferencia <= 72) {
                        $colorEstilo = "style='background-color: #d072ee;  
                            border: 1px solid #ddd;
                            border-radius: 8px;
                            padding: 15px;
                            margin-bottom: 10px;'";
                    }
                }
            }
        }
    }
}
 elseif (stripos($mensaje, 'salió de la fecha') !== false || stripos($mensaje, 'agregó a la fecha') !== false) {
            $prefijo = "📅 Reprogramación: ";
        } elseif (stripos($mensaje, "pasó a Stand-by") !== false) {
            $prefijo = "⏸️ Stand-by: ";
        } else {
            $prefijo = "🔔 Notificación: ";
        }

        echo "<li $colorEstilo>" . $prefijo . $mensaje . "</li>";

        // Marcar como leído si es la primera vez
        if (is_null($row['leido_en'])) {
            $conn->query("UPDATE notificaciones 
                          SET leido = TRUE, leido_en = NOW() 
                          WHERE id_notificacion = " . intval($row['id_notificacion']));
        }
    }
    echo "</ul>";
} else {
    echo "No tienes notificaciones nuevas.";
}
?>
