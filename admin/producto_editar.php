<?php
require_once '../session_init.php';
require_once 'proteger_admin.php';
require_once 'csrf.php';
require_once '../conection/db.php';
require_once '../cloudinary.php';
require_once '../img_helper.php';

$id = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM productos WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$producto = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$producto) {
    // (Texto traducido)
    die("Product not found.");
}

$categorias = $conn->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC")->fetch_all(MYSQLI_ASSOC);
$materiales = $conn->query("SELECT id, nombre FROM materiales ORDER BY nombre ASC")->fetch_all(MYSQLI_ASSOC);

$stmt_cat_actual = $conn->prepare("SELECT categoria_id FROM producto_categoria WHERE producto_id = ?");
$stmt_cat_actual->bind_param("i", $id);
$stmt_cat_actual->execute();
$categoria_ids_actuales = array_column($stmt_cat_actual->get_result()->fetch_all(MYSQLI_ASSOC), 'categoria_id');
$stmt_cat_actual->close();

$stmt_mat_actual = $conn->prepare("SELECT material_id FROM producto_material WHERE producto_id = ?");
$stmt_mat_actual->bind_param("i", $id);
$stmt_mat_actual->execute();
$material_ids_actuales = array_column($stmt_mat_actual->get_result()->fetch_all(MYSQLI_ASSOC), 'material_id');
$stmt_mat_actual->close();

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify($_POST['csrf_token'] ?? '')) {
    $error = "Invalid security token. Please try again.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nombre = trim($_POST['nombre']);
    $precio = floatval($_POST['precio']);
    
    if ($nombre === "" || $precio <= 0) {
        // (Texto traducido)
        $error = "Name and Price (greater than 0) are required.";
    }

    $descripcion = trim($_POST['descripcion']);
    $stock = intval($_POST['stock']);

    $categoria_ids = array_map('intval', $_POST['categoria_ids'] ?? []);
    $material_ids = array_map('intval', $_POST['material_ids'] ?? []);

    $mensajes_error_subida = [
        UPLOAD_ERR_INI_SIZE => "The image is too large (10MB maximum).",
        UPLOAD_ERR_FORM_SIZE => "The image is too large.",
        UPLOAD_ERR_PARTIAL => "The image was only partially uploaded. Please try again.",
        UPLOAD_ERR_NO_TMP_DIR => "Server error while uploading the image (missing temp folder).",
        UPLOAD_ERR_CANT_WRITE => "Server error while saving the image.",
    ];

    $imagen_nombre = $producto['imagen'];
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE && $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
        $error = $mensajes_error_subida[$_FILES['imagen']['error']] ?? "Error uploading the image.";
    } elseif (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {

        $dir_subida = '../img/';
        $nombre_original = basename($_FILES['imagen']['name']);
        $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
        $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (!in_array($extension, $extensiones_permitidas)) {
            // (Texto traducido)
            $error = "Error: Only image files (jpg, jpeg, png, webp, gif) are allowed.";
        } elseif (cloudinary_configurado()) {
            $url_subida = subir_a_cloudinary($_FILES['imagen']['tmp_name']);
            if ($url_subida) {
                if (!empty($producto['imagen']) && !es_imagen_remota($producto['imagen']) && file_exists($dir_subida . $producto['imagen'])) {
                    unlink($dir_subida . $producto['imagen']);
                }
                $imagen_nombre = $url_subida;
            } else {
                $error = "Error uploading new image to Cloudinary.";
            }
        } else {
            $archivo_tmp = $_FILES['imagen']['tmp_name'];
            $imagen_nombre_nueva = uniqid() . '_' . $nombre_original;
            $ruta_destino = $dir_subida . $imagen_nombre_nueva;

            if (move_uploaded_file($archivo_tmp, $ruta_destino)) {
                if (!empty($producto['imagen']) && !es_imagen_remota($producto['imagen']) && file_exists($dir_subida . $producto['imagen'])) {
                    unlink($dir_subida . $producto['imagen']);
                }
                $imagen_nombre = $imagen_nombre_nueva;
            } else {
                // (Texto traducido)
                $error = "Error uploading new image.";
            }
        }
    }

    if ($error === "") {
        $stmt = $conn->prepare("UPDATE productos SET nombre=?, descripcion=?, precio=?, stock=?, imagen=? WHERE id=?");
        $stmt->bind_param("ssdisi", $nombre, $descripcion, $precio, $stock, $imagen_nombre, $id);

        if ($stmt->execute()) {
            $stmt->close();

            $stmt_del_cat = $conn->prepare("DELETE FROM producto_categoria WHERE producto_id = ?");
            $stmt_del_cat->bind_param("i", $id);
            $stmt_del_cat->execute();
            $stmt_del_cat->close();

            $stmt_del_mat = $conn->prepare("DELETE FROM producto_material WHERE producto_id = ?");
            $stmt_del_mat->bind_param("i", $id);
            $stmt_del_mat->execute();
            $stmt_del_mat->close();

            if (!empty($categoria_ids)) {
                $stmt_cat = $conn->prepare("INSERT INTO producto_categoria (producto_id, categoria_id) VALUES (?, ?)");
                foreach ($categoria_ids as $cid) {
                    $stmt_cat->bind_param("ii", $id, $cid);
                    $stmt_cat->execute();
                }
                $stmt_cat->close();
            }
            if (!empty($material_ids)) {
                $stmt_mat = $conn->prepare("INSERT INTO producto_material (producto_id, material_id) VALUES (?, ?)");
                foreach ($material_ids as $mid) {
                    $stmt_mat->bind_param("ii", $id, $mid);
                    $stmt_mat->execute();
                }
                $stmt_mat->close();
            }

            header('Location: productos_list.php');
            exit;
        } else {
            // (Texto traducido)
            $error = "Error updating: " . $stmt->error;
            $stmt->close();
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Product</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>Edit Product</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <div class="mb-3">
            <label for="nombre" class="form-label">Name <span class="text-danger">*</span></label>
            <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($producto['nombre']) ?>" required autofocus>
        </div>
        <div class="mb-3">
            <label for="descripcion" class="form-label">Description</label>
            <textarea name="descripcion" class="form-control" rows="3"><?= htmlspecialchars($producto['descripcion']) ?></textarea>
        </div>
        <div class="mb-3">
            <label for="precio" class="form-label">Price <span class="text-danger">*</span></label>
            <input type="number" name="precio" class="form-control" step="0.01" min="0.01" value="<?= htmlspecialchars($producto['precio']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="stock" class="form-label">Stock</label>
            <input type="number" name="stock" class="form-control" min="0" value="<?= htmlspecialchars($producto['stock']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label d-block">Categories</label>
            <?php foreach ($categorias as $cat): ?>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="categoria_ids[]" value="<?= $cat['id'] ?>" id="cat_<?= $cat['id'] ?>" <?= in_array($cat['id'], $categoria_ids_actuales) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="cat_<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></label>
                </div>
            <?php endforeach ?>
        </div>
        <div class="mb-3">
            <label class="form-label d-block">Materials</label>
            <?php foreach ($materiales as $mat): ?>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="material_ids[]" value="<?= $mat['id'] ?>" id="mat_<?= $mat['id'] ?>" <?= in_array($mat['id'], $material_ids_actuales) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="mat_<?= $mat['id'] ?>"><?= htmlspecialchars($mat['nombre']) ?></label>
                </div>
            <?php endforeach ?>
        </div>
        <div class="mb-3">
            <label for="imagen" class="form-label">Image</label>
            <?php if ($producto['imagen']): ?>
                <div>
                    <img src="<?= htmlspecialchars(url_imagen($producto['imagen'], '../img/')) ?>" width="100" style="object-fit:cover;max-height:100px; border: 1px solid #ddd; padding: 5px; border-radius: 5px;">
                    <br><small>Upload a new image to replace it (optional)</small>
                </div>
            <?php else: ?>
                 <small>No image. Upload one (optional).</small>
            <?php endif ?>
            <input type="file" name="imagen" class="form-control mt-2" id="imagen" accept="image/*">
        </div>
        <button type="submit" class="btn btn-primary">Update</button>
        <a href="productos_list.php" class="btn btn-secondary">Back</a>
        <a href="producto_fotos.php?producto_id=<?= $id ?>" class="btn btn-outline-primary">Manage additional photos</a>
    </form>
</div>
</body>
</html>