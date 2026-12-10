<?php
require_once '../session_init.php';
require_once 'proteger_admin.php';
require_once 'csrf.php';
require_once '../conection/db.php';
require_once '../img_helper.php';

$producto_id = intval($_POST['producto_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? '')) {
    header('Location: producto_fotos.php?producto_id=' . $producto_id);
    exit;
}

$id = intval($_POST['id'] ?? 0);

$stmt = $conn->prepare("SELECT imagen FROM producto_fotos WHERE id = ? AND producto_id = ?");
$stmt->bind_param("ii", $id, $producto_id);
$stmt->execute();
$foto = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($foto) {
    if (!es_imagen_remota($foto['imagen'])) {
        $ruta_local = '../img/' . $foto['imagen'];
        if (file_exists($ruta_local)) {
            unlink($ruta_local);
        }
    }

    $stmt_del = $conn->prepare("DELETE FROM producto_fotos WHERE id = ? AND producto_id = ?");
    $stmt_del->bind_param("ii", $id, $producto_id);
    $stmt_del->execute();
    $stmt_del->close();
}

$conn->close();
header('Location: producto_fotos.php?producto_id=' . $producto_id);
exit;
