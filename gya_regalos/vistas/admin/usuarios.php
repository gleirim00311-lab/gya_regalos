<?php
require_once "../../includes/auth.php";
require_once "../../config/conexion.php";

// Obtener la tasa BCV actual desde la base de datos
$stmt_tasa = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'tasa_bcv'");
$stmt_tasa->execute();
$tasa_bcv = $stmt_tasa->fetchColumn() ?: '0.00';
if ($_SESSION['rol'] !== 'admin') {
    header("Location: ../vendedor/dashboard.php");
    exit();
}

$mensaje = "";
$error = "";

// --- PROCESAR CREACIÓN DE USUARIO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'crear') {
    $nombre_completo = trim($_POST['nombre_completo']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $rol = $_POST['rol'];

    if (!empty($nombre_completo) && !empty($username) && !empty($password) && !empty($rol)) {
        $stmt_check = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE username = ?");
        $stmt_check->execute([$username]);
        if ($stmt_check->rowCount() > 0) {
            $error = "El nombre de usuario ya está registrado.";
        } else {
            $sql = "INSERT INTO usuarios (nombre_completo, username, password, rol, estado) VALUES (?, ?, ?, ?, 1)";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([$nombre_completo, $username, $password, $rol])) {
                $mensaje = "Usuario creado exitosamente.";
            } else {
                $error = "Error al crear el usuario.";
            }
        }
    } else {
        $error = "Por favor completa todos los campos obligatorios.";
    }
}

// --- PROCESAR EDICIÓN DE USUARIO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'editar') {
    $id_usuario = intval($_POST['id_usuario']);
    $nombre_completo = trim($_POST['nombre_completo']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $rol = $_POST['rol'];

    if (!empty($nombre_completo) && !empty($username) && !empty($rol)) {
        $stmt_check = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE username = ? AND id_usuario != ?");
        $stmt_check->execute([$username, $id_usuario]);
        if ($stmt_check->rowCount() > 0) {
            $error = "El nombre de usuario ya pertenece a otra cuenta.";
        } else {
            if (!empty($password)) {
                $sql = "UPDATE usuarios SET nombre_completo = ?, username = ?, password = ?, rol = ? WHERE id_usuario = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$nombre_completo, $username, $password, $rol, $id_usuario]);
            } else {
                $sql = "UPDATE usuarios SET nombre_completo = ?, username = ?, rol = ? WHERE id_usuario = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$nombre_completo, $username, $rol, $id_usuario]);
            }
            $mensaje = "Usuario actualizado correctamente.";
        }
    } else {
        $error = "Los campos Nombre y Usuario son obligatorios.";
    }
}

// --- PROCESAR ELIMINACIÓN DE USUARIO ---
if (isset($_GET['eliminar_id'])) {
    $id_eliminar = intval($_GET['eliminar_id']);
    
    if (isset($_SESSION['id_usuario']) && $_SESSION['id_usuario'] == $id_eliminar) {
        $error = "No puedes eliminar tu propia cuenta en uso.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id_usuario = ?");
        if ($stmt->execute([$id_eliminar])) {
            header("Location: usuarios.php?msg=deleted");
            exit();
        } else {
            $error = "No se pudo eliminar el usuario.";
        }
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'deleted') {
    $mensaje = "Usuario eliminado correctamente.";
}

// --- OBTENER LISTA DE USUARIOS ---
$stmt = $pdo->query("SELECT * FROM usuarios ORDER BY id_usuario DESC");
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GYA Regalos - Gestión de Usuarios</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../style.css?v=<?php echo time(); ?>">
    <style>
        .badge-admin { background-color: #7c3aed; color: #fff; font-weight: 500; }
        .badge-vendedor { background-color: #0284c7; color: #fff; font-weight: 500; }
        .table-card { background: #ffffff; border-radius: 12px; padding: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        
        /* Solución para superposición del modal */
        .modal { z-index: 1060 !important; }
        .modal-backdrop { z-index: 1050 !important; }
    </style>
</head>
<body class="dashboard-body" style="background-color: #ffffffb7 !important;">

<div class="dashboard-container">
    <aside class="sidebar">
        <div class="brand">
            <img src="../../logo.png" alt="Logo GYA Regalos">
            <div class="brand-text">
                <h2>GYA Regalos</h2>
                <p>Control de Ventas e Inventario</p>
            </div>
        </div>
          <ul class="sidebar-menu">
            <li class="active">
                <a href="dashboard.php"><i class="bi bi-grid-fill"></i> Dashboard / Resumen</a>
            </li>
            <li>
                <a href="insumos_vista.php"><i class="bi bi-box-seam"></i> Inventario de Insumos</a>
            </li>
            <li>
                <a href="productos_vista.php"><i class="bi bi-box"></i> Catálogo de Productos</a>
            </li>
            <li>
                <a href="pos.php"><i class="bi bi-cart"></i> Punto de Venta / Facturación</a>
            </li>
            <li>
                <a href="reportes.php"><i class="bi bi-bar-chart-line"></i> Reportes</a>
            </li>
            <li>
                <a href="usuarios.php"><i class="bi bi-person"></i> Usuarios</a>
            </li>
            <li>
                <a href="tasa_bcv.php"><i class="bi bi-gear"></i> Tasa BCV</a>
            </li>
        </ul>
        <div class="sidebar-footer">
            &copy; 2026 GYA Regalos • <br> Todos los derechos reservados
        </div>
    </aside>

    <main class="main-content" style="background-color: #ffffff !important;">
        <header class="top-header">
            <div class="header-status">
                <div class="bcv-box">
    <span>Tasa BCV</span>
    <strong>Bs. <?php echo htmlspecialchars($tasa_bcv); ?></strong>
</div>
            </div>
            <div class="header-user">
                <div class="user-badge">
                    <i class="bi bi-person"></i>
                    <div>
                        <strong><?php echo $_SESSION['username'] ?? 'admin'; ?></strong><br>
                        <small style="color:#6b7280;">Admin</small>
                    </div>
                </div>
                <button><a href="/gya_regalos/index.php" class="logout-btn"><i class="bi bi-box-arrow-right"></i> Salir</a></button>
            </div>
        </header>

        <section class="page-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-1 fw-bold">Gestión de Usuarios</h1>
                    <p class="text-muted m-0">Administración de accesos y roles del sistema</p>
                </div>
                <button class="btn btn-primary" style="background-color: #d946ef; border: none;" data-bs-toggle="modal" data-bs-target="#modalCrearUsuario">
                    <i class="bi bi-person-plus-fill me-1"></i> Nuevo Usuario
                </button>
            </div>

            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="table-card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Nombre Completo</th>
                                <th>Usuario</th>
                                <th>Rol</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $u): ?>
                                <tr>
                                    <td><strong>#<?php echo $u['id_usuario']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($u['nombre_completo']); ?></td>
                                    <td><code><?php echo htmlspecialchars($u['username']); ?></code></td>
                                    <td>
                                        <?php if ($u['rol'] === 'admin'): ?>
                                            <span class="badge badge-admin px-2 py-1"><i class="bi bi-shield-lock me-1"></i> Admin</span>
                                        <?php else: ?>
                                            <span class="badge badge-vendedor px-2 py-1"><i class="bi bi-shop me-1"></i> Vendedor</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary me-1" 
                                                onclick="prepararEdicion(<?php echo htmlspecialchars(json_encode($u)); ?>)" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalEditarUsuario">
                                            <i class="bi bi-pencil-square"></i> Editar
                                        </button>
                                        <a href="usuarios.php?eliminar_id=<?php echo $u['id_usuario']; ?>" 
                                           class="btn btn-sm btn-outline-danger" 
                                           onclick="return confirm('¿Estás seguro de eliminar este usuario?');">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>

<!-- MODALES FUERA DEL CONTENEDOR PRINCIPAL -->

<!-- MODAL CREAR USUARIO -->
<div class="modal fade" id="modalCrearUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="usuarios.php">
                <input type="hidden" name="action" value="crear">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-person-plus me-2"></i> Registrar Nuevo Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Nombre Completo</label>
                        <input type="text" name="nombre_completo" class="form-control" placeholder="Ej. Maria Perez" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Nombre de Usuario (Login)</label>
                        <input type="text" name="username" class="form-control" placeholder="Ej. mperez" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Contraseña</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Rol de Usuario</label>
                        <select name="rol" class="form-select" required>
                            <option value="vendedor">Vendedor</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" style="background-color: #d946ef; border: none;">Guardar Usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDITAR USUARIO -->
<div class="modal fade" id="modalEditarUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="usuarios.php">
                <input type="hidden" name="action" value="editar">
                <input type="hidden" name="id_usuario" id="edit_id_usuario">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i> Editar Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Nombre Completo</label>
                        <input type="text" name="nombre_completo" id="edit_nombre_completo" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Nombre de Usuario</label>
                        <input type="text" name="username" id="edit_username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Nueva Contraseña <small class="text-muted">(dejar en blanco para conservar la actual)</small></label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••">
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Rol de Usuario</label>
                        <select name="rol" id="edit_rol" class="form-select" required>
                            <option value="vendedor">Vendedor</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" style="background-color: #d946ef; border: none;">Actualizar Usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function prepararEdicion(usuario) {
    document.getElementById('edit_id_usuario').value = usuario.id_usuario;
    document.getElementById('edit_nombre_completo').value = usuario.nombre_completo;
    document.getElementById('edit_username').value = usuario.username;
    document.getElementById('edit_rol').value = usuario.rol;
}
</script>
</body>
</html>