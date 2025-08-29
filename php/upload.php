<?php
// upload.php
include 'conexion_mysql.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        // Formatos permitidos
        $allowed = array(
            "jpg"  => "image/jpeg",
            "jpeg" => "image/jpeg",
            "png"  => "image/png",
            "gif"  => "image/gif"
        );
        $filename = $_FILES['image']['name'];
        $filetype = $_FILES['image']['type'];
        $filesize = $_FILES['image']['size'];
        
        // Obtener la extensión del archivo
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!array_key_exists($ext, $allowed)) {
            die("Error: Selecciona un formato válido.");
        }
        
        // Verificar tamaño máximo (5MB)
        $maxsize = 5 * 1024 * 1024;
        if ($filesize > $maxsize) {
            die("Error: El tamaño del archivo es mayor a 5MB.");
        }
        
        // Verificar el MIME type
        if (in_array($filetype, $allowed)) {
            // Crear el directorio 'uploads' si no existe
            if (!is_dir("uploads")) {
                mkdir("uploads", 0777, true);
            }
            // Generar un nombre único para evitar colisiones
            $new_filename = uniqid() . "." . $ext;
            $destination = "uploads/" . $new_filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                // Registrar la imagen en la base de datos
                $stmt = $conn->prepare("INSERT INTO images (image_path) VALUES (?)");
                $stmt->bind_param("s", $destination);
                $stmt->execute();
                $stmt->close();
                
                header("Location: index.php");
                exit();
            } else {
                die("Error al mover el archivo.");
            }
        } else {
            die("Error: Hubo un problema con la subida de tu archivo. Por favor, inténtalo de nuevo.");
        }
    } else {
        die("Error: " . $_FILES['image']['error']);
    }
} else {
    header("Location: index.php");
    exit();
}
?>
