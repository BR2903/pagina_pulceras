<?php
require_once '../session_init.php';
require_once 'proteger_admin.php';
require_once 'csrf.php';
require_once '../conection/db.php';

$stmt = $conn->prepare(
    "SELECT r.id, r.calificacion, r.comentario, r.creado_en, u.id AS usuario_id, u.nombre AS usuario_nombre, u.suspendido, p.nombre AS producto_nombre
     FROM resenas r
     JOIN usuarios u ON r.usuario_id = u.id
     JOIN productos p ON r.producto_id = p.id
     ORDER BY r.creado_en DESC"
);
$stmt->execute();
$resenas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reviews - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>Reviews</h2>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Product</th>
                <th>User</th>
                <th>Rating</th>
                <th>Comment</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($resenas as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['producto_nombre']) ?></td>
                <td><?= htmlspecialchars($r['usuario_nombre']) ?></td>
                <td><?= str_repeat('★', $r['calificacion']) . str_repeat('☆', 5 - $r['calificacion']) ?></td>
                <td><?= htmlspecialchars($r['comentario'] ?? '') ?></td>
                <td><?= htmlspecialchars(date('M j, Y', strtotime($r['creado_en']))) ?></td>
                <td>
                    <form method="post" action="resena_eliminar.php" style="display:inline" onsubmit="return confirm('Delete this review?');">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                    <?php if (!$r['suspendido']): ?>
                        <form method="post" action="usuario_suspender.php" style="display:inline" onsubmit="return confirm('Suspend the account of <?= htmlspecialchars(addslashes($r['usuario_nombre'])) ?>?');">
                            <input type="hidden" name="id" value="<?= $r['usuario_id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Suspend user</button>
                        </form>
                    <?php else: ?>
                        <span class="badge bg-danger">User suspended</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <a href="index.php" class="btn btn-secondary">Back to panel</a>
</div>
</body>
</html>
