<?php
require_once '../session_init.php';
require_once 'proteger_admin.php';
require_once 'csrf.php';
require_once '../conection/db.php';
require_once '../cloudinary.php';

$categorias = $conn->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC")->fetch_all(MYSQLI_ASSOC);
$materiales = $conn->query("SELECT id, nombre FROM materiales ORDER BY nombre ASC")->fetch_all(MYSQLI_ASSOC);

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify($_POST['csrf_token'] ?? '')) {
    $error = "Token de seguridad inválido. Intenta de nuevo.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nombre = trim($_POST['nombre']);
    $precio = floatval($_POST['precio']);
    
    if ($nombre === "" || $precio <= 0) {
        $error = "El Nombre y el Precio (mayor a 0) son obligatorios.";
    }

    // --- CAMBIO AQUÍ: Campos opcionales se preparan para NULL ---
    $descripcion = trim($_POST['descripcion']);
    $stock = intval($_POST['stock']); // intval de "" es 0, lo cual es correcto para stock

    $categoria_ids = array_map('intval', $_POST['categoria_ids'] ?? []);
    $material_ids = array_map('intval', $_POST['material_ids'] ?? []);

    $mensajes_error_subida = [
        UPLOAD_ERR_INI_SIZE => "La imagen es demasiado grande (máximo 10MB).",
        UPLOAD_ERR_FORM_SIZE => "La imagen es demasiado grande.",
        UPLOAD_ERR_PARTIAL => "La imagen se subió solo parcialmente. Intenta de nuevo.",
        UPLOAD_ERR_NO_TMP_DIR => "Error del servidor al subir la imagen (sin carpeta temporal).",
        UPLOAD_ERR_CANT_WRITE => "Error del servidor al guardar la imagen.",
    ];

    $imagen_nombre = "";
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE && $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
        $error = $mensajes_error_subida[$_FILES['imagen']['error']] ?? "Error al subir la imagen.";
    } elseif (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $nombre_original = basename($_FILES['imagen']['name']);
        $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
        $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (!in_array($extension, $extensiones_permitidas)) {
            $error = "Error: Solo se permiten archivos de imagen (jpg, jpeg, png, webp, gif).";
        } elseif (cloudinary_configurado()) {
            // En Heroku (o cualquier entorno con CLOUDINARY_URL configurada) el disco es
            // efímero, así que subimos la imagen a Cloudinary en vez de guardarla localmente.
            $url_subida = subir_a_cloudinary($_FILES['imagen']['tmp_name']);
            if ($url_subida) {
                $imagen_nombre = $url_subida;
            } else {
                $error = "Error al subir la imagen a Cloudinary.";
            }
        } else {
            // (Recomendación de seguridad de antes)
            $dir_subida = '../img/';
            if (!is_dir($dir_subida)) {
                mkdir($dir_subida, 0777, true);
            }
            $archivo_tmp = $_FILES['imagen']['tmp_name'];
            $imagen_nombre = uniqid() . '_' . $nombre_original;
            $ruta_destino = $dir_subida . $imagen_nombre;

            if (!move_uploaded_file($archivo_tmp, $ruta_destino)) {
                $error = "Error al subir la imagen.";
                $imagen_nombre = ""; // Limpiar si falla la subida
            }
        }
    }

    if ($error === "") {
        $stmt = $conn->prepare("INSERT INTO productos (nombre, descripcion, precio, stock, imagen) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdis", $nombre, $descripcion, $precio, $stock, $imagen_nombre);

        if ($stmt->execute()) {
            $producto_id = $stmt->insert_id;
            $stmt->close();

            if (!empty($categoria_ids)) {
                $stmt_cat = $conn->prepare("INSERT INTO producto_categoria (producto_id, categoria_id) VALUES (?, ?)");
                foreach ($categoria_ids as $cid) {
                    $stmt_cat->bind_param("ii", $producto_id, $cid);
                    $stmt_cat->execute();
                }
                $stmt_cat->close();
            }
            if (!empty($material_ids)) {
                $stmt_mat = $conn->prepare("INSERT INTO producto_material (producto_id, material_id) VALUES (?, ?)");
                foreach ($material_ids as $mid) {
                    $stmt_mat->bind_param("ii", $producto_id, $mid);
                    $stmt_mat->execute();
                }
                $stmt_mat->close();
            }

            header('Location: productos_list.php');
            exit;
        } else {
            $error = "Error al guardar en la base de datos: " . $stmt->error;
            $stmt->close();
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nuevo Producto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>Agregar nuevo producto</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
            <input type="text" name="nombre" class="form-control" required autofocus>
        </div>
        <div class="mb-3">
            <label for="descripcion" class="form-label">Descripción</label>
            <textarea name="descripcion" class="form-control" rows="3"></textarea>
        </div>
        <div class="mb-3">
            <label for="precio" class="form-label">Precio <span class="text-danger">*</span></label>
            <input type="number" name="precio" class="form-control" step="0.01" min="0.01" required>
        </div>
        <div class="mb-3">
            <label for="stock" class="form-label">Stock</label>
            <input type="number" name="stock" class="form-control" min="0">
        </div>
        <div class="mb-3">
            <label class="form-label d-block">Categorías</label>
            <?php foreach ($categorias as $cat): ?>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="categoria_ids[]" value="<?= $cat['id'] ?>" id="cat_<?= $cat['id'] ?>">
                    <label class="form-check-label" for="cat_<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></label>
                </div>
            <?php endforeach ?>
        </div>
        <div class="mb-3">
            <label class="form-label d-block">Materiales</label>
            <?php foreach ($materiales as $mat): ?>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="material_ids[]" value="<?= $mat['id'] ?>" id="mat_<?= $mat['id'] ?>">
                    <label class="form-check-label" for="mat_<?= $mat['id'] ?>"><?= htmlspecialchars($mat['nombre']) ?></label>
                </div>
            <?php endforeach ?>
        </div>
        <div class="mb-3">
            <label for="imagen" class="form-label">Imagen (Opcional)</label>
            <input type="file" name="imagen" class="form-control" id="imagen" accept="image/*">
        </div>
        <button type="submit" class="btn btn-success">Guardar</button>
        <a href="productos_list.php" class="btn btn-secondary">Cancelar</a>
    </form>
</div>
</body>
</html>