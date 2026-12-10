<?php
require_once '../session_init.php';
require_once 'proteger_admin.php';
require_once 'csrf.php';
require_once '../conection/db.php';
require_once '../img_helper.php';

$query = "SELECT productos.*,
            (SELECT GROUP_CONCAT(c.nombre ORDER BY c.nombre SEPARATOR ', ')
                FROM producto_categoria pc JOIN categorias c ON pc.categoria_id = c.id
                WHERE pc.producto_id = productos.id) AS categorias,
            (SELECT GROUP_CONCAT(m.nombre ORDER BY m.nombre SEPARATOR ', ')
                FROM producto_material pm JOIN materiales m ON pm.material_id = m.id
                WHERE pm.producto_id = productos.id) AS materiales
          FROM productos
          ORDER BY productos.id DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$productos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Productos - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>Productos</h2>
    <a href="producto_crear.php" class="btn btn-success mb-3">+ Nuevo Producto</a>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>ID</th>
                <th>Imagen</th>
                <th>Nombre</th>
                <th>Categoría</th>
                <th>Material</th>
                <th>Precio</th>
                <th>Stock</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($productos as $prod): ?>
            <tr>
                <td><?= $prod['id'] ?></td>
                <td>
                    <?php if (!empty($prod['imagen'])): ?>
                        <img src="<?= htmlspecialchars(url_imagen($prod['imagen'], '../img/')) ?>" width="60" style="object-fit:cover;max-height:60px;">
                    <?php else: ?>
                        <span class="text-muted">Sin imagen</span>
                    <?php endif ?>
                </td>
                <td><?= htmlspecialchars($prod['nombre']) ?></td>
                <td><?= htmlspecialchars($prod['categorias'] ?? 'Sin categoría') ?></td>
                <td><?= htmlspecialchars($prod['materiales'] ?? 'Sin material') ?></td>
                <td>$<?= number_format($prod['precio'], 2) ?></td>
                <td><?= $prod['stock'] ?></td>
                <td>
                    <a href="producto_editar.php?id=<?= $prod['id'] ?>" class="btn btn-warning btn-sm">Editar</a>
                    <a href="producto_fotos.php?producto_id=<?= $prod['id'] ?>" class="btn btn-info btn-sm">Fotos</a>
                    <form method="post" action="producto_eliminar.php" style="display:inline" onsubmit="return confirm('¿Seguro de eliminar? Solo podrás eliminar si no está en pedidos activos.');">
                        <input type="hidden" name="id" value="<?= $prod['id'] ?>">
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