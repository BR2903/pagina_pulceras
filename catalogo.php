<?php
include 'templates/header.php';
include_once 'conection/db.php';
include_once 'img_helper.php';

// Get categories and materials for filters
$categorias = $conn->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC")->fetch_all(MYSQLI_ASSOC);
$materiales = $conn->query("SELECT id, nombre FROM materiales ORDER BY nombre ASC")->fetch_all(MYSQLI_ASSOC);

// Build the SQL query with filters
$sql = "SELECT id, nombre, descripcion, precio, imagen FROM productos";
$params = [];
$types = "";
$where = [];

// Get filter values from the URL
$categoria_id = intval($_GET['categoria'] ?? 0);
$material_id = intval($_GET['material'] ?? 0);

if ($categoria_id > 0) {
    $where[] = "id IN (SELECT producto_id FROM producto_categoria WHERE categoria_id = ?)";
    $params[] = $categoria_id;
    $types .= "i";
}

if ($material_id > 0) {
    $where[] = "id IN (SELECT producto_id FROM producto_material WHERE material_id = ?)";
    $params[] = $material_id;
    $types .= "i";
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$productos = [];
if ($result) {
    $productos = $result->fetch_all(MYSQLI_ASSOC);
}

$stmt->close();
$conn->close();
?>

<section class="catalogo-con-filtros">
    <h1 class="text-center my-4">Explore our Catalog</h1>
    <div class="row">
        <div class="col-md-3">
            <h3>Filters</h3>
            <form action="catalogo.php" method="get">
                <div class="mb-3">
                    <label for="categoria" class="form-label">Category</label>
                    <select class="form-select" id="categoria" name="categoria">
                        <option value="">All</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $categoria_id == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="material" class="form-label">Material</label>
                    <select class="form-select" id="material" name="material">
                        <option value="">All</option>
                        <?php foreach ($materiales as $mat): ?>
                            <option value="<?= $mat['id'] ?>" <?= $material_id == $mat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($mat['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
            </form>
        </div>

        <div class="col-md-9">
            <div class="lista-productos">
                <?php if (!empty($productos)): ?>
                    <?php foreach ($productos as $prod): ?>
                        <a href="productos.php?id=<?= $prod['id'] ?>" style="text-decoration: none;">
                            <div class="producto">
                                <?php if (existe_imagen($prod['imagen'], "img/")): ?>
                                    <img src="<?= htmlspecialchars(url_imagen($prod['imagen'])) ?>" alt="<?= htmlspecialchars($prod['nombre']) ?>">
                                <?php else: ?>
                                    <img src="img/placeholder.jpg" alt="Image not available">
                                <?php endif; ?>
                                <h3><?= htmlspecialchars($prod['nombre']) ?></h3>
                                <p><?= htmlspecialchars($prod['descripcion']) ?></p>
                                <p class="precio">$<?= htmlspecialchars(number_format($prod['precio'], 2)) ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No products were found with the selected filters.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include 'templates/footer.php'; ?>