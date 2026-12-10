<?php
require_once 'session_init.php';
require_once 'csrf.php';
require_once 'conection/db.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

// Si la cuenta fue suspendida después de iniciar sesión, la cerramos aquí.
$stmt_susp = $conn->prepare("SELECT suspendido FROM usuarios WHERE id = ?");
$stmt_susp->bind_param("i", $_SESSION['usuario_id']);
$stmt_susp->execute();
$suspendido = $stmt_susp->get_result()->fetch_assoc()['suspendido'] ?? 0;
$stmt_susp->close();

if ($suspendido) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

$producto_id = intval($_POST['producto_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? '')) {
    header('Location: productos.php?id=' . $producto_id);
    exit;
}

$calificacion = intval($_POST['calificacion'] ?? 0);
$comentario = trim($_POST['comentario'] ?? '');
$usuario_id = $_SESSION['usuario_id'];

if ($producto_id > 0 && $calificacion >= 1 && $calificacion <= 5) {
    $stmt = $conn->prepare(
        "INSERT INTO resenas (producto_id, usuario_id, calificacion, comentario) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE calificacion = VALUES(calificacion), comentario = VALUES(comentario)"
    );
    $stmt->bind_param("iiis", $producto_id, $usuario_id, $calificacion, $comentario);
    $stmt->execute();
    $stmt->close();
}

$conn->close();
header('Location: productos.php?id=' . $producto_id);
exit;
