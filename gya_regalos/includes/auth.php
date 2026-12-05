<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si no hay sesión iniciada, lo devuelve al login
if (!isset($_SESSION['user_id'])) {
    header("Location: /gya_regalos/index.php");
    exit();
}
?>