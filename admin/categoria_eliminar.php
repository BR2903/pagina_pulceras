<?php
require_once '../session_init.php';
require_once 'proteger_admin.php';
require_once 'csrf.php';
require_once '../conection/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? '')) {
    header('Location: categorias_list.php');
    exit;
}

$id = intval($_POST['id'] ?? 0);

$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM producto_categoria WHERE categoria_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

if ($total > 0) {
    header('Location: categorias_list.php?error=asociados');
    exit;
}

$stmt = $conn->prepare("DELETE FROM categorias WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

$conn->close();
header('Location: categorias_list.php');
exit;
?>