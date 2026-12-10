<?php
// 1. Incluir el header
include 'templates/header.php';
require_once 'csrf.php';
require_once 'conection/db.php';
require_once 'img_helper.php';

// 2. Obtener el ID del producto
$id = intval($_GET['id'] ?? 0);
$producto = null; 

if ($id > 0) {
    // 3. Buscar el producto de forma segura
    $stmt = $conn->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $producto = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// 4. Manejar producto no encontrado
if (!$producto) {
    echo '<div class="container my-5">
            <div class="alert alert-danger text-center">
                <strong>Error:</strong> Product not found.
            </div>
            <div class="text-center">
                <a href="catalogo.php" class="btn btn-primary">Back to catalog</a>
            </div>
          </div>';
    // (CAMBIO) Cerramos la conexión aquí también
    $conn->close(); 
    include 'templates/footer.php';
    exit;
}

// =================================================
// Categorías y materiales del producto actual
// =================================================
$stmt_cat = $conn->prepare("SELECT c.nombre FROM producto_categoria pc JOIN categorias c ON pc.categoria_id = c.id WHERE pc.producto_id = ? ORDER BY c.nombre");
$stmt_cat->bind_param("i", $id);
$stmt_cat->execute();
$categorias_producto = array_column($stmt_cat->get_result()->fetch_all(MYSQLI_ASSOC), 'nombre');
$stmt_cat->close();

$stmt_mat = $conn->prepare("SELECT m.nombre FROM producto_material pm JOIN materiales m ON pm.material_id = m.id WHERE pm.producto_id = ? ORDER BY m.nombre");
$stmt_mat->bind_param("i", $id);
$stmt_mat->execute();
$materiales_producto = array_column($stmt_mat->get_result()->fetch_all(MYSQLI_ASSOC), 'nombre');
$stmt_mat->close();

// =================================================
// Fotos adicionales
// =================================================
$stmt_fotos = $conn->prepare("SELECT imagen FROM producto_fotos WHERE producto_id = ? ORDER BY id ASC");
$stmt_fotos->bind_param("i", $id);
$stmt_fotos->execute();
$fotos_adicionales = array_column($stmt_fotos->get_result()->fetch_all(MYSQLI_ASSOC), 'imagen');
$stmt_fotos->close();

// =================================================
// Reseñas
// =================================================
$stmt_avg = $conn->prepare("SELECT AVG(calificacion) AS promedio, COUNT(*) AS total FROM resenas WHERE producto_id = ?");
$stmt_avg->bind_param("i", $id);
$stmt_avg->execute();
$resumen_resenas = $stmt_avg->get_result()->fetch_assoc();
$stmt_avg->close();

$stmt_resenas = $conn->prepare("SELECT r.calificacion, r.comentario, r.creado_en, u.nombre AS usuario_nombre
                                 FROM resenas r JOIN usuarios u ON r.usuario_id = u.id
                                 WHERE r.producto_id = ? ORDER BY r.creado_en DESC");
$stmt_resenas->bind_param("i", $id);
$stmt_resenas->execute();
$resenas = $stmt_resenas->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_resenas->close();

$resena_propia = null;
if (isset($_SESSION['usuario_id'])) {
    $stmt_propia = $conn->prepare("SELECT calificacion, comentario FROM resenas WHERE producto_id = ? AND usuario_id = ?");
    $stmt_propia->bind_param("ii", $id, $_SESSION['usuario_id']);
    $stmt_propia->execute();
    $resena_propia = $stmt_propia->get_result()->fetch_assoc();
    $stmt_propia->close();
}

// =================================================
// (NUEVO) LÓGICA DE PRODUCTOS RECOMENDADOS
// =================================================
$recommended_products = [];
$current_product_id = $producto['id'];

// Productos que comparten al menos una categoría con el actual
$sql_related = "SELECT DISTINCT p.id, p.nombre, p.precio, p.imagen, p.descripcion
                FROM productos p
                JOIN producto_categoria pc ON pc.producto_id = p.id
                WHERE pc.categoria_id IN (SELECT categoria_id FROM producto_categoria WHERE producto_id = ?)
                  AND p.id != ?
                ORDER BY p.id DESC LIMIT 4";
$stmt_related = $conn->prepare($sql_related);
$stmt_related->bind_param("ii", $current_product_id, $current_product_id);
$stmt_related->execute();
$result_related = $stmt_related->get_result();
while ($row = $result_related->fetch_assoc()) {
    $recommended_products[] = $row;
}
$stmt_related->close();

// Si no hay relacionados, mostrar los más nuevos (fallback)
if (empty($recommended_products)) {
    $sql_fallback = "SELECT id, nombre, precio, imagen, descripcion FROM productos 
                     WHERE id != ? 
                     ORDER BY id DESC LIMIT 4";
    $stmt_fallback = $conn->prepare($sql_fallback);
    $stmt_fallback->bind_param("i", $current_product_id);
    $stmt_fallback->execute();
    $result_fallback = $stmt_fallback->get_result();
    while ($row = $result_fallback->fetch_assoc()) {
        $recommended_products[] = $row;
    }
    $stmt_fallback->close();
}

// (CAMBIO) Movemos el cierre de la conexión al final de TODAS las consultas
$conn->close();

// 5. Si el producto se encuentra, mostrar el HTML
?>

<div class="container my-5">
    <div class="row g-5">

        <div class="col-md-6 text-center">
            <img src="<?= htmlspecialchars(existe_imagen($producto['imagen'], "img/") ? url_imagen($producto['imagen']) : "img/placeholder.jpg") ?>"
                 alt="<?= htmlspecialchars($producto['nombre']) ?>"
                 class="img-fluid rounded shadow-sm"
                 style="max-height: 450px; width: auto; border: 1px solid #eee; padding: 10px;">

            <?php if (!empty($fotos_adicionales)): ?>
                <div class="galeria-miniaturas d-flex justify-content-center gap-2 mt-3 flex-wrap">
                    <?php foreach ($fotos_adicionales as $foto): ?>
                        <img src="<?= htmlspecialchars(url_imagen($foto)) ?>" alt="<?= htmlspecialchars($producto['nombre']) ?>" style="width:70px;height:70px;object-fit:cover;">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-md-6">

            <h1 style="color: #8d2146; font-weight: 600;"><?= htmlspecialchars($producto['nombre']) ?></h1>

            <?php $promedio_resenas = $resumen_resenas['promedio'] ? round($resumen_resenas['promedio'], 1) : null; ?>
            <?php if ((int)$resumen_resenas['total'] > 0): ?>
                <p class="resena-estrellas">
                    <?php for ($i = 1; $i <= 5; $i++): ?><?= $i <= round($promedio_resenas) ? '&#9733;' : '&#9734;' ?><?php endfor; ?>
                    <span class="text-muted" style="letter-spacing: normal;"><?= $promedio_resenas ?> (<?= (int)$resumen_resenas['total'] ?> review<?= (int)$resumen_resenas['total'] === 1 ? '' : 's' ?>)</span>
                </p>
            <?php else: ?>
                <p class="text-muted">No reviews yet.</p>
            <?php endif; ?>

            <?php if (!empty($categorias_producto) || !empty($materiales_producto)): ?>
                <p>
                    <?php foreach ($categorias_producto as $c): ?>
                        <span class="etiqueta-categoria"><?= htmlspecialchars($c) ?></span>
                    <?php endforeach; ?>
                    <?php foreach ($materiales_producto as $m): ?>
                        <span class="etiqueta-material"><?= htmlspecialchars($m) ?></span>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>

            <h3 class="my-3" style="color: #e14b7b; font-weight: bold;">
                $<?= htmlspecialchars(number_format($producto['precio'], 2)) ?>
            </h3>

            <p class="lead" style="font-size: 1.1em;">
                <?= nl2br(htmlspecialchars($producto['descripcion'])) ?>
            </p>

            <hr class="my-4">

            <?php if ($producto['stock'] > 0): ?>
                
                <p class="text-muted">Available: <?= htmlspecialchars($producto['stock']) ?> units</p>

                <form action="carrito.php" method="post" class="mt-3">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <input type="hidden" name="producto_id" value="<?= $id ?>">
                    
                    <div class="row g-2">
                        <div class="col-auto">
                            <label for="cantidad" class="form-label">Quantity:</label>
                            <input type="number" name="cantidad" id="cantidad" 
                                   class="form-control" 
                                   value="1" min="1" 
                                   max="<?= $producto['stock'] ?>" 
                                   style="width: 100px;">
                        </div>
                        <div class="col-auto d-flex align-items-end">
                            <button type="submit" class="btn btn-primary" style="background-color: #e14b7b; border: none; height: 38px;">
                                Add to cart
                            </button>
                        </div>
                    </div>
                </form>

            <?php else: ?>
                
                <div class="alert alert-warning" role="alert">
                    <strong>Out of stock!</strong> This product is not available at the moment.
                </div>

            <?php endif; ?>
            
            <a href="catalogo.php" class="btn-volver">&larr; Back to catalog</a>
        </div>
    </div>

    <style>
        .star-rating { display: inline-flex; flex-direction: row-reverse; }
        .star-rating input { display: none; }
        .star-rating label { font-size: 2rem; color: #ccc; cursor: pointer; padding: 0 2px; }
        .star-rating input:checked ~ label,
        .star-rating label:hover,
        .star-rating label:hover ~ label { color: #e14b7b; }
    </style>

    <?php if (!empty($resenas)): ?>
        <hr class="my-5">
        <h2 style="text-align: center; color: #8d2146; margin-bottom: 30px;">Reviews</h2>
        <div class="row justify-content-center">
            <div class="col-md-8">
                <?php foreach ($resenas as $r): ?>
                    <div class="resena-tarjeta">
                        <span class="resena-autor"><?= htmlspecialchars($r['usuario_nombre']) ?></span>
                        <span class="resena-estrellas">
                            <?php for ($i = 1; $i <= 5; $i++): ?><?= $i <= $r['calificacion'] ? '&#9733;' : '&#9734;' ?><?php endfor; ?>
                        </span>
                        <span class="resena-fecha"><?= htmlspecialchars(date('M j, Y', strtotime($r['creado_en']))) ?></span>
                        <?php if (!empty($r['comentario'])): ?>
                            <p class="resena-comentario mb-0 mt-2"><?= nl2br(htmlspecialchars($r['comentario'])) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <hr class="my-5">
    <h2 style="text-align: center; color: #8d2146; margin-bottom: 30px;">
        <?= $resena_propia ? 'Update your review' : 'Leave a review' ?>
    </h2>
    <div class="row justify-content-center">
        <div class="col-md-6">
            <?php if (isset($_SESSION['usuario_id'])): ?>
                <form action="resena_guardar.php" method="post" class="resena-formulario text-center">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <input type="hidden" name="producto_id" value="<?= $id ?>">
                    <div class="star-rating mb-3">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="star<?= $i ?>" name="calificacion" value="<?= $i ?>" <?= (int)($resena_propia['calificacion'] ?? 0) === $i ? 'checked' : '' ?> required>
                            <label for="star<?= $i ?>">&#9733;</label>
                        <?php endfor; ?>
                    </div>
                    <textarea name="comentario" class="form-control mb-3" rows="3" placeholder="Optional comment"><?= htmlspecialchars($resena_propia['comentario'] ?? '') ?></textarea>
                    <button type="submit" class="btn btn-primary" style="background-color: #e14b7b; border: none;">
                        <?= $resena_propia ? 'Update review' : 'Submit review' ?>
                    </button>
                </form>
            <?php else: ?>
                <p class="text-center"><a href="login.php" class="enlace-marca">Log in</a> to leave a review.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($recommended_products)): ?>
        <hr class="my-5">
        
        <h2 style="text-align: center; color: #8d2146; margin-bottom: 30px;">
            You might also like
        </h2>
        
        <div class="lista-productos">
            <?php foreach ($recommended_products as $rec_prod): ?>
                <?php
                    $descripcion_larga = htmlspecialchars($rec_prod["descripcion"]);
                    $descripcion_corta = (strlen($descripcion_larga) > 50) ? substr($descripcion_larga, 0, 50) . "..." : $descripcion_larga;
                ?>
                <a href="productos.php?id=<?= htmlspecialchars($rec_prod["id"]) ?>" style="text-decoration: none;">
                    <div class="producto">
                        <?php if (existe_imagen($rec_prod["imagen"], "img/")): ?>
                            <img src="<?= htmlspecialchars(url_imagen($rec_prod["imagen"])) ?>" alt="<?= htmlspecialchars($rec_prod["nombre"]) ?>">
                        <?php else: ?>
                            <img src="img/placeholder.jpg" alt="Image not available">
                        <?php endif; ?>
                        
                        <h3><?= htmlspecialchars($rec_prod["nombre"]) ?></h3>
                        <p><?= $descripcion_corta ?></p>
                        <p class="precio">$<?= htmlspecialchars(number_format($rec_prod["precio"], 2)) ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
</div> <?php
include 'templates/footer.php';
?>