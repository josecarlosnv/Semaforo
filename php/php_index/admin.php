<?php
include './../conexion_mysql.php';
session_start();

// Verificar si el usuario tiene permisos de administrador
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Admin') {
    echo "<div class='alert alert-danger text-center'>No tienes permisos para acceder a esta página.</div>";
    exit();
}

// Obtener la lista de usuarios ordenados alfabéticamente
$query = "SELECT id, username, email, rol FROM users ORDER BY username ASC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Usuarios</title>
    <!-- Enlace a Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .container {
            margin-top: 50px;
        }
        table {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        th {
            background-color: #343a40;
            color: #fff;
        }
        .btn-update {
            background-color: #007bff;
            color: #fff;
        }
        .btn-update:hover {
            background-color: #0056b3;
        }
        .btn-delete {
            background-color: #dc3545;
            color: #fff;
        }
        .btn-delete:hover {
            background-color: #a71d2a;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="text-center mb-4">Administración de Usuarios</h1>
        <div class="table-responsive">
            <table class="table table-striped table-hover text-center">
                <thead>
                    <tr>
                        <th>Nombre de Usuario</th>
                        <th>Correo Electrónico</th>
                        <th>Rol</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = mysqli_fetch_assoc($result)) : ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <form action="update_role.php" method="POST" class="d-inline">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <select name="rol" class="form-select form-select-sm d-inline-block w-auto">
                                    <option value="Consultor" <?php echo $user['rol'] === 'Consultor' ? 'selected' : ''; ?>>Consultor</option>
                                    <option value="Admin" <?php echo $user['rol'] === 'Admin' ? 'selected' : ''; ?>>Admin</option>
                                    <option value="Insertar" <?php echo $user['rol'] === 'Insertar' ? 'selected' : ''; ?>>Insertar</option>
                                    <option value="Insertar+" <?php echo $user['rol'] === 'Insertar+' ? 'selected' : ''; ?>>Insertor+</option>
                                    <option value="Administrar" <?php echo $user['rol'] === 'Administrar' ? 'selected' : ''; ?>>Administrar</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-update mt-1">Actualizar</button>
                            </form>
                        </td>
                        <td>
                            <form action="delete_user.php" method="POST" class="d-inline">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-delete" onclick="return confirm('¿Estás seguro de eliminar este usuario?');">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- Enlace a Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
