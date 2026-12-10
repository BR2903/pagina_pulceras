<?php
require_once '../session_init.php';
require_once 'proteger_admin.php';
require_once 'csrf.php';
require_once '../conection/db.php';

$stmt = $conn->prepare("SELECT id, nombre, email, creado_en, suspendido, es_admin FROM usuarios ORDER BY creado_en DESC");
$stmt->execute();
$usuarios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Users - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>Users</h2>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Registered</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?= htmlspecialchars($u['nombre']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars(date('M j, Y', strtotime($u['creado_en']))) ?></td>
                <td>
                    <?php if ($u['suspendido']): ?>
                        <span class="badge bg-danger">Suspended</span>
                    <?php else: ?>
                        <span class="badge bg-success">Active</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($u['es_admin']): ?>
                        <span class="text-muted">Admin account</span>
                    <?php else: ?>
                        <form method="post" action="usuario_suspender.php" style="display:inline" onsubmit="return confirm('<?= $u['suspendido'] ? 'Reactivate' : 'Suspend' ?> this account?');">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <?php if ($u['suspendido']): ?>
                                <button type="submit" class="btn btn-success btn-sm">Reactivate</button>
                            <?php else: ?>
                                <button type="submit" class="btn btn-danger btn-sm">Suspend</button>
                            <?php endif; ?>
                        </form>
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
