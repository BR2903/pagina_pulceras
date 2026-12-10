<?php
include 'templates/header.php';
require_once 'csrf.php';

$admin_email = 'amayabryan579@gmail.com';
$errores = [];
$enviado = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errores[] = 'Invalid security token. Please try again.';
    } else {
        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mensaje = trim($_POST['mensaje'] ?? '');

        if ($nombre === '' || $email === '' || $mensaje === '') {
            $errores[] = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Please enter a valid email address.';
        }

        if (empty($errores)) {
            $asunto = 'New contact message - Bracelet Store';
            $cuerpo = "Name: $nombre\nEmail: $email\n\nMessage:\n$mensaje";
            $cabeceras = "Reply-To: " . $email . "\r\nContent-Type: text/plain; charset=UTF-8";

            if (mail($admin_email, $asunto, $cuerpo, $cabeceras)) {
                $enviado = true;
            } else {
                $errores[] = 'We could not send your message right now. Please email us directly at ' . htmlspecialchars($admin_email) . '.';
            }
        }
    }
}
?>

<div class="container my-5" style="max-width: 700px;">
    <h1 style="text-align: center; color: #8d2146; margin-bottom: 30px;">Contact Us</h1>

    <p style="text-align: center;">
        Have a question about an order or a custom bracelet? Send us a message and we'll get back to you soon,
        or email us directly at <a href="mailto:<?= htmlspecialchars($admin_email) ?>" class="enlace-marca"><?= htmlspecialchars($admin_email) ?></a>.
    </p>

    <?php foreach ($errores as $error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>

    <?php if ($enviado): ?>
        <div class="alert alert-success">Thanks! Your message has been sent.</div>
    <?php else: ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="mb-3">
                <label for="nombre" class="form-label">Name</label>
                <input type="text" class="form-control" id="nombre" name="nombre"
                       value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label for="mensaje" class="form-label">Message</label>
                <textarea class="form-control" id="mensaje" name="mensaje" rows="5" required><?= htmlspecialchars($_POST['mensaje'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary w-100" style="background-color: #e14b7b; border: none;">Send message</button>
        </form>
    <?php endif; ?>
</div>

<?php include 'templates/footer.php'; ?>
