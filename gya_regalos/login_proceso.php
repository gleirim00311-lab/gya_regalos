<?php
require_once 'config/conexion.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = $_POST['usuario'] ?? '';
    $pass = $_POST['password'] ?? '';

    /* Busca al usuario en la base de datos */
    $sql = "SELECT * FROM usuarios WHERE username = :usuario";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['usuario' => $user]);
    $usuario = $stmt->fetch();

    /* Valida usuario y contraseña */
    if ($usuario && $pass === $usuario['password']) {
        
        // Asignar el ID cómo se llama la columna en la BD
        $_SESSION['user_id']  = $usuario['id_usuario'];
        $_SESSION['username'] = $usuario['username'];
        $_SESSION['rol']      = strtolower(trim($usuario['rol']));

        // Redirección por rol
        if ($_SESSION['rol'] === 'admin') {
            header("Location: vistas/admin/dashboard.php");
            exit();
        } elseif ($_SESSION['rol'] === 'vendedor') {
            header("Location: vistas/vendedor/dashboard.php");
            exit();
        } else {
            echo "El rol no es válido.";
            exit();
        }

    } else {
        echo "<script>
                alert('Usuario o contraseña incorrectos');
                window.location.href = 'index.php';
              </script>";
        exit();
    }
}
?>