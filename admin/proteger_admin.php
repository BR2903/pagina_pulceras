<?php
// Acceso al panel: solo usuarios con usuarios.is_admin = 1 (se guarda en la sesión al hacer login).
if (empty($_SESSION['es_admin'])) {
    header('Location: ../index.php');
    exit;
}
?>
