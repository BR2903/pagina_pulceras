<?php
require_once '../session_init.php';
require_once 'proteger_admin.php';
require_once 'csrf.php';
require_once '../conection/db.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? '')) {
    header('Location: usuarios_list.php');
    exit;
}

$id = intval($_POST['id'] ?? 0);

$stmt = $conn->prepare("SELECT es_admin, suspendido FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Nunca permitir suspender la cuenta de administrador (evita bloquearse a sí mismo).
if ($usuario && !$usuario['es_admin']) {
    $nuevo_estado = $usuario['suspendido'] ? 0 : 1;
    $stmt_upd = $conn->prepare("UPDATE usuarios SET suspendido = ? WHERE id = ?");
    $stmt_upd->bind_param("ii", $nuevo_estado, $id);
    $stmt_upd->execute();
    $stmt_upd->close();
}

$conn->close();
header('Location: usuarios_list.php');
exit;
