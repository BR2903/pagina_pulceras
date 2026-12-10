<?php
require_once 'session_init.php';
require_once 'csrf.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = 'Token de seguridad inválido. Intenta de nuevo.';
    } elseif (!$email || !$password) {
        $error = 'Por favor, ingresa tu correo y contraseña.';
    } else {
        require 'conection/db.php'; // Conexión centralizada
        $stmt = $conn->prepare("SELECT id, nombre, password_hash, suspendido, es_admin FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($id, $nombre, $password_hash, $suspendido, $es_admin);
            $stmt->fetch();

            if (!password_verify($password, $password_hash)) {
                $error = 'Contraseña incorrecta.';
            } elseif ($suspendido) {
                $error = 'Esta cuenta ha sido suspendida. Si crees que es un error, contáctanos.';
            } else {
                // Inicio de sesión exitoso
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = $id;
                $_SESSION['usuario_nombre'] = $nombre;
                $_SESSION['usuario_email'] = $email;
                $_SESSION['es_admin'] = ((int)$es_admin === 1);

                // Redirige al panel si el usuario es administrador (columna usuarios.es_admin)
                if ($_SESSION['es_admin']) {
                    header('Location: admin/');
                } else {
                    // Redirige a la página de inicio para usuarios normales
                    header('Location: index.php');
                }
                exit;
            }
        } else {
            $error = 'El usuario no existe.';
        }
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Iniciar sesión</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5" style="max-width:400px;">
    <div class="card shadow">
        <div class="card-body">
            <h3 class="card-title text-center mb-4">Iniciar sesión</h3>
            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            <form method="post" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <div class="mb-3">
                    <label for="email" class="form-label">Correo electrónico</label>
                    <input type="email" class="form-control" id="email" name="email" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Ingresar</button>
            </form>
            <hr>
            <div class="text-center">
                <a href="register.php" style="color:#e14b7b; font-weight:600; text-decoration:none;">¿No tienes cuenta? Regístrate</a><br>
                <a href="index.php" class="mt-2 d-inline-block" style="color:#e14b7b; font-weight:600; text-decoration:none;">← Volver al catálogo</a>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>