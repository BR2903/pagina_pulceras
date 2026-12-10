<?php
require_once 'session_init.php';
require_once 'csrf.php';
require_once 'conection/db.php';

// Inicializa el carrito si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// Lógica para agregar productos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['producto_id']) && csrf_verify($_POST['csrf_token'] ?? '')) {
    $productoId = intval($_POST['producto_id']);
    $cantidad = max(1, intval($_POST['cantidad'] ?? 1));

    $stmt_stock = $conn->prepare("SELECT stock FROM productos WHERE id = ?");
    $stmt_stock->bind_param("i", $productoId);
    $stmt_stock->execute();
    $productoValido = $stmt_stock->get_result()->fetch_assoc();
    $stmt_stock->close();

    if ($productoValido) {
        $stockDisponible = (int) $productoValido['stock'];
        $cantidadActual = $_SESSION['carrito'][$productoId] ?? 0;
        $nuevaCantidad = min($cantidadActual + $cantidad, $stockDisponible);

        if ($nuevaCantidad > 0) {
            $_SESSION['carrito'][$productoId] = $nuevaCantidad;
        } elseif (isset($_SESSION['carrito'][$productoId])) {
            unset($_SESSION['carrito'][$productoId]);
        }
    }
}

// Lógica para obtener detalles de los productos del carrito
$ids = array_keys($_SESSION['carrito']);
$productosCarrito = [];
$total = 0;

if (!empty($ids)) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("SELECT id, nombre, precio FROM productos WHERE id IN ($placeholders)");
    $types = str_repeat('i', count($ids));
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($producto = $result->fetch_assoc()) {
        $productosCarrito[$producto['id']] = $producto;
    }
    $stmt->close();
}
$conn->close();

// Aquí iría el HTML para mostrar el carrito
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Carrito de Compras</title>
</head>
<body>
    <h1>Tu Carrito de Compras</h1>
    <?php if (empty($_SESSION['carrito'])): ?>
        <p>Tu carrito está vacío.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Precio</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($_SESSION['carrito'] as $id => $cantidad): ?>
                    <?php if (isset($productosCarrito[$id])): ?>
                        <?php
                            $producto = $productosCarrito[$id];
                            $subtotal = $producto['precio'] * $cantidad;
                            $total += $subtotal;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($producto['nombre']) ?></td>
                            <td><?= $cantidad ?></td>
                            <td>$<?= htmlspecialchars($producto['precio']) ?></td>
                            <td>$<?= number_format($subtotal, 2) ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
        <h3>Total: $<?= number_format($total, 2) ?></h3>
        <a href="checkout.php" style="color:#e14b7b; font-weight:600; text-decoration:none;">Proceder al pago</a>
    <?php endif; ?>
    <a href="index.php" style="color:#e14b7b; font-weight:600; text-decoration:none;">Seguir comprando</a>
</body>
</html>