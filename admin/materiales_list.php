<?php
require_once '../session_init.php';
require_once 'proteger_admin.php';
require_once 'csrf.php';
require_once '../conection/db.php';

$stmt = $conn->prepare("SELECT * FROM materiales ORDER BY id DESC");
$stmt->execute();
$materiales = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Materiales - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>Materiales</h2>
    <a href="material_crear.php" class="btn btn-success mb-3">+ Nuevo Material</a>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($materiales as $mat): ?>
            <tr>
                <td><?= $mat['id'] ?></td>
                <td><?= htmlspecialchars($mat['nombre']) ?></td>
                <td>
                    <a href="material_editar.php?id=<?= $mat['id'] ?>" class="btn btn-warning btn-sm">Editar</a>
                    <form method="post" action="material_eliminar.php" style="display:inline" onsubmit="return confirm('¿Seguro de eliminar? Solo podrás eliminar si no hay productos asociados.');">
                        <input type="hidden" name="id" value="<?= $mat['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <a href="index.php" class="btn btn-secondary">Volver al panel</a>
</div>
</body>
</html>