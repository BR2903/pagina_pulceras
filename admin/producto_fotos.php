<?php
require_once '../session_init.php';
require_once 'proteger_admin.php';
require_once 'csrf.php';
require_once '../conection/db.php';
require_once '../cloudinary.php';
require_once '../img_helper.php';

const MAX_FOTOS_ADICIONALES = 5;

$producto_id = intval($_GET['producto_id'] ?? 0);

$stmt = $conn->prepare("SELECT id, nombre FROM productos WHERE id = ?");
$stmt->bind_param("i", $producto_id);
$stmt->execute();
$producto = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$producto) {
    die("Product not found.");
}

$error = "";
$mensajes_error_subida = [
    UPLOAD_ERR_INI_SIZE => "The image is too large (10MB maximum).",
    UPLOAD_ERR_FORM_SIZE => "The image is too large.",
    UPLOAD_ERR_PARTIAL => "The image was only partially uploaded. Please try again.",
    UPLOAD_ERR_NO_TMP_DIR => "Server error while uploading the image (missing temp folder).",
    UPLOAD_ERR_CANT_WRITE => "Server error while saving the image.",
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify($_POST['csrf_token'] ?? '')) {
    $error = "Invalid security token. Please try again.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt_count = $conn->prepare("SELECT COUNT(*) AS n FROM producto_fotos WHERE producto_id = ?");
    $stmt_count->bind_param("i", $producto_id);
    $stmt_count->execute();
    $total_actual = $stmt_count->get_result()->fetch_assoc()['n'];
    $stmt_count->close();

    if ($total_actual >= MAX_FOTOS_ADICIONALES) {
        $error = "This product already has the maximum of " . MAX_FOTOS_ADICIONALES . " additional photos.";
    } elseif (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] === UPLOAD_ERR_NO_FILE) {
        $error = "Please choose an image to upload.";
    } elseif ($_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
        $error = $mensajes_error_subida[$_FILES['imagen']['error']] ?? "Error uploading the image.";
    } else {
        $nombre_original = basename($_FILES['imagen']['name']);
        $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
        $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (!in_array($extension, $extensiones_permitidas)) {
            $error = "Error: Only image files (jpg, jpeg, png, webp, gif) are allowed.";
        } elseif (cloudinary_configurado()) {
            $url_subida = subir_a_cloudinary($_FILES['imagen']['tmp_name']);
            if ($url_subida) {
                $imagen_guardada = $url_subida;
            } else {
                $error = "Error uploading new image to Cloudinary.";
            }
        } else {
            $dir_subida = '../img/';
            if (!is_dir($dir_subida)) {
                mkdir($dir_subida, 0777, true);
            }
            $imagen_guardada = uniqid() . '_' . $nombre_original;
            if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $dir_subida . $imagen_guardada)) {
                $error = "Error uploading the image.";
                $imagen_guardada = "";
            }
        }

        if ($error === "" && !empty($imagen_guardada)) {
            $stmt_ins = $conn->prepare("INSERT INTO producto_fotos (producto_id, imagen) VALUES (?, ?)");
            $stmt_ins->bind_param("is", $producto_id, $imagen_guardada);
            $stmt_ins->execute();
            $stmt_ins->close();
            header('Location: producto_fotos.php?producto_id=' . $producto_id);
            exit;
        }
    }
}

$stmt_fotos = $conn->prepare("SELECT id, imagen FROM producto_fotos WHERE producto_id = ? ORDER BY id ASC");
$stmt_fotos->bind_param("i", $producto_id);
$stmt_fotos->execute();
$fotos = $stmt_fotos->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_fotos->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Product Photos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>Additional photos — <?= htmlspecialchars($producto['nombre']) ?></h2>
    <p class="text-muted"><?= count($fotos) ?> / <?= MAX_FOTOS_ADICIONALES ?> additional photos (plus the cover photo set on the product itself).</p>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif ?>

    <div class="row g-3 mb-4">
        <?php foreach ($fotos as $foto): ?>
            <div class="col-auto text-center">
                <img src="<?= htmlspecialchars(url_imagen($foto['imagen'], '../img/')) ?>" width="150" height="150" style="object-fit:cover; border: 1px solid #ddd; border-radius: 5px;">
                <form method="post" action="foto_eliminar.php" class="mt-1" onsubmit="return confirm('Delete this photo?');">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= $foto['id'] ?>">
                    <input type="hidden" name="producto_id" value="<?= $producto_id ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </div>
        <?php endforeach ?>
    </div>

    <?php if (count($fotos) < MAX_FOTOS_ADICIONALES): ?>
        <form method="post" enctype="multipart/form-data" class="mb-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="mb-3">
                <label for="imagen" class="form-label">Add a photo</label>
                <input type="file" name="imagen" class="form-control" id="imagen" accept="image/*" required>
            </div>
            <button type="submit" class="btn btn-success">Upload</button>
        </form>
    <?php endif ?>

    <a href="producto_editar.php?id=<?= $producto_id ?>" class="btn btn-secondary">Back to product</a>
    <a href="productos_list.php" class="btn btn-link">Products list</a>
</div>
</body>
</html>
