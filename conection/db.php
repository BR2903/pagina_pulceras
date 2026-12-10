<?php
// En Heroku, los addons de MySQL (JawsDB / ClearDB) exponen la conexión
// como una URL en una variable de entorno, no como host/usuario/clave fijos.
$database_url = getenv('JAWSDB_URL') ?: getenv('CLEARDB_DATABASE_URL') ?: false;

if ($database_url) {
    $db_parts = parse_url($database_url);
    $host = $db_parts['host'];
    $user = $db_parts['user'];
    $pass = $db_parts['pass'] ?? '';
    $db   = ltrim($db_parts['path'] ?? '', '/');
    $port = $db_parts['port'] ?? 3306;
} else {
    // Configuración local (XAMPP): credenciales en conection/db_local.php (no se sube a git).
    // Sin ese archivo se usan los valores por defecto de XAMPP.
    $host = "localhost"; $user = "root"; $pass = ""; $db = "pulseras_db"; $port = 3306;
    if (file_exists(__DIR__ . '/db_local.php')) {
        require __DIR__ . '/db_local.php';
    }
}

$conn = new mysqli($host, $user, $pass, $db, $port);

if ($conn->connect_error) {
    error_log("Error de conexión: " . $conn->connect_error);
    echo "Error de conexión a la base de datos";
    exit();
}
?>