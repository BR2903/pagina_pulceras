<?php
// Quitamos la depuración de errores
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

include 'templates/header.php';
?>

<section class="bienvenida">
    <h1>Welcome to the Bracelet Store</h1>
    <p>Discover our exclusive collection of handmade bracelets.</p>
</section>

<div class="container">

    <section class="productos-destacados" style="background: none; padding-top: 20px;">
        
        <h2 style="text-align: center; color: #8d2146; margin-bottom: 30px;">
            Our Newest Products
        </h2>
        
        <div class="lista-productos">
            <?php
            include_once 'conection/db.php';
            include_once 'img_helper.php';

            if (!isset($conn) || $conn->connect_error) {
                 error_log("Database connection failed on index.php: " . ($conn->connect_error ?? 'unknown'));
                 die("<p style='color: red; text-align: center;'><strong>Error:</strong> The store is temporarily unavailable. Please try again later.</p>");
            }

            $sql_newest = "SELECT id, nombre, descripcion, precio, imagen FROM productos ORDER BY id DESC LIMIT 8";
            $result_newest = $conn->query($sql_newest);

            if (!$result_newest) {
                error_log("Query Error (Newest): " . $conn->error);
            }

            if ($result_newest && $result_newest->num_rows > 0) {
                while($row = $result_newest->fetch_assoc()) {
                    
                    // =============================================
                    // (CAMBIO AQUÍ) Reemplazo de mb_strimwidth
                    // =============================================
                    $descripcion = htmlspecialchars($row["descripcion"]);
                    $descripcion_corta = (strlen($descripcion) > 50) ? substr($descripcion, 0, 50) . "..." : $descripcion;
                    // =============================================

                    echo '<a href="productos.php?id=' . htmlspecialchars($row["id"]) . '" style="text-decoration: none;">';
                    echo '<div class="producto">';
                    if (existe_imagen($row["imagen"], "img/")) {
                        echo '<img src="' . htmlspecialchars(url_imagen($row["imagen"])) . '" alt="' . htmlspecialchars($row["nombre"]) . '">';
                    } else {
                        echo '<img src="img/placeholder.jpg" alt="Image not available">';
                    }
                    echo '<h3>' . htmlspecialchars($row["nombre"]) . '</h3>';
                    echo '<p>' . $descripcion_corta . '</p>'; // Usamos la nueva variable
                    echo '<p class="precio">$' . htmlspecialchars(number_format($row["precio"], 2)) . '</p>';
                    echo '</div>';
                    echo '</a>';
                }
            } else {
                echo "<p style='text-align: center;'>No featured products at this time.</p>";
            }
            ?>
        </div>
    </section>

    <section class="productos-destacados" style="background: none; padding-top: 40px; border-top: 1px solid #eee; margin-top: 40px;">
        
        <h2 style="text-align: center; color: #8d2146; margin-bottom: 30px;">
            Our Best Sellers
        </h2>
        
        <div class="lista-productos">
            <?php
            if (!$conn || $conn->connect_error) {
                 echo "<p style='color: red; text-align: center;'><strong>ERROR:</strong> Connection lost before Best Sellers.</p>";
            } else {

                $sql_best_sellers = "SELECT
                                        productos.id,
                                        productos.nombre,
                                        productos.descripcion,
                                        productos.precio,
                                        productos.imagen,
                                        SUM(detalle_pedidos.cantidad) AS total_vendido
                                    FROM
                                        detalle_pedidos
                                    JOIN
                                        productos ON detalle_pedidos.producto_id = productos.id
                                    GROUP BY
                                        productos.id
                                    ORDER BY
                                        total_vendido DESC
                                    LIMIT 4";

                $result_best_sellers = $conn->query($sql_best_sellers);

                if (!$result_best_sellers) {
                    error_log("Query Error (Best Sellers): " . $conn->error);
                }

                // Todavía no hay pedidos registrados: mostramos productos al azar mientras tanto
                if (!$result_best_sellers || $result_best_sellers->num_rows === 0) {
                    $result_best_sellers = $conn->query("SELECT id, nombre, descripcion, precio, imagen FROM productos ORDER BY RAND() LIMIT 4");
                }

                if ($result_best_sellers && $result_best_sellers->num_rows > 0) {
                    while($row = $result_best_sellers->fetch_assoc()) {
                        
                        // =============================================
                        // (CAMBIO AQUÍ) Reemplazo de mb_strimwidth
                        // =============================================
                        $descripcion_bs = htmlspecialchars($row["descripcion"]);
                        $descripcion_corta_bs = (strlen($descripcion_bs) > 50) ? substr($descripcion_bs, 0, 50) . "..." : $descripcion_bs;
                        // =============================================

                        echo '<a href="productos.php?id=' . htmlspecialchars($row["id"]) . '" style="text-decoration: none;">';
                        echo '<div class="producto">';
                        if (existe_imagen($row["imagen"], "img/")) {
                            echo '<img src="' . htmlspecialchars(url_imagen($row["imagen"])) . '" alt="' . htmlspecialchars($row["nombre"]) . '">';
                        } else {
                            echo '<img src="img/placeholder.jpg" alt="Image not available">';
                        }
                        echo '<h3>' . htmlspecialchars($row["nombre"]) . '</h3>';
                        echo '<p>' . $descripcion_corta_bs . '</p>'; // Usamos la nueva variable
                        echo '<p class="precio">$' . htmlspecialchars(number_format($row["precio"], 2)) . '</p>';
                        echo '</div>';
                        echo '</a>';
                    }
                } else {
                    echo "<p style='text-align: center;'>No best sellers to show yet.</p>";
                }

                $conn->close();
            }
            ?>
        </div>
    </section>
    
</div> <?php
include 'templates/footer.php';
?>