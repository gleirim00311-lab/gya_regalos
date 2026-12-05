<?php
require_once "../../includes/auth.php";
require_once "../../config/conexion.php";

if ($_SESSION['rol'] !== 'admin') {
    header("Location: ../vendedor/dashboard.php");
    exit();
}

$mensaje = "";
$error = "";

// --- PROCESAR REFRESCAR TASA VÍA API ---
if (isset($_POST['accion']) && $_POST['accion'] === 'refrescar_api') {
    // Usamos una API gratuita que obtiene el valor directamente del sitio del BCV
    $apiUrl = "https://ve.dolarapi.com/v1/dolares/oficial";
    
    // Configurar contexto con Timeout por si el BCV tarda en responder
    $ctx = stream_context_create(['http' => ['timeout' => 5]]);
    $json = @file_get_contents($apiUrl, false, $ctx);
    
    if ($json !== false) {
        $data = json_decode($json, true);
        if (isset($data['promedio']) && is_numeric($data['promedio'])) {
            $nueva_tasa = number_format((float)$data['promedio'], 2, '.', '');
            
            // Guardar en la base de datos
            $stmt = $pdo->prepare("INSERT INTO configuracion (clave, valor) VALUES ('tasa_bcv', ?) ON DUPLICATE KEY UPDATE valor = ?");
            $stmt->execute([$nueva_tasa, $nueva_tasa]);
            
            $mensaje = "Tasa BCV sincronizada con éxito desde el Banco Central: <strong>Bs. {$nueva_tasa}</strong>";
        } else {
            $error = "La respuesta de la API no tuvo el formato esperado.";
        }
    } else {
        $error = "No se pudo conectar con el servicio de consulta del BCV. Intenta de nuevo o ingresa la tasa manualmente.";
    }
}

// --- PROCESAR ACTUALIZACIÓN MANUAL ---
if (isset($_POST['accion']) && $_POST['accion'] === 'manual') {
    $tasa_input = str_replace(',', '.', trim($_POST['tasa_manual']));
    if (is_numeric($tasa_input) && $tasa_input > 0) {
        $nueva_tasa = number_format((float)$tasa_input, 2, '.', '');
        $stmt = $pdo->prepare("INSERT INTO configuracion (clave, valor) VALUES ('tasa_bcv', ?) ON DUPLICATE KEY UPDATE valor = ?");
        $stmt->execute([$nueva_tasa, $nueva_tasa]);
        $mensaje = "Tasa de cambio actualizada manualmente a: <strong>Bs. {$nueva_tasa}</strong>";
    } else {
        $error = "Por favor ingresa un número válido para la tasa.";
    }
}

// --- OBTENER TASA Y FECHA DE ÚLTIMA ACTUALIZACIÓN ---
$stmt = $pdo->prepare("SELECT valor, updated_at FROM configuracion WHERE clave = 'tasa_bcv'");
$stmt->execute();
$config = $stmt->fetch(PDO::FETCH_ASSOC);

$tasa_actual = $config['valor'] ?? '45.50';
$ultima_actualizacion = isset($config['updated_at']) ? date("d/m/Y, h:i a", strtotime($config['updated_at'])) : "No registrada";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GYA Regalos - Tasa BCV</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../style.css?v=<?php echo time(); ?>">
    <style>
        .card-tasa { background: #ffffff; border-radius: 16px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); border: 1px solid #f3f4f6; }
        .valor-tasa { font-size: 3rem; font-weight: 800; color: #7c3aed; }
        .btn-refrescar { background-color: #d946ef; color: white; border: none; padding: 10px 24px; border-radius: 10px; font-weight: 600; transition: all 0.2s; }
        .btn-refrescar:hover { background-color: #c026d3; color: white; }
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
                    <strong>Bs. <?php echo htmlspecialchars($tasa_actual); ?></strong>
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
            <div class="mb-4">
                <h1 class="h3 mb-1 fw-bold">Tasa BCV</h1>
                <p class="text-muted m-0">Configuración de la tasa oficial del Banco Central de Venezuela</p>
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

            <div class="card-tasa mb-4">
                <h5 class="fw-bold mb-1">Tasa BCV del Día</h5>
                <p class="text-muted small mb-4">Tasa de cambio oficial del Banco Central de Venezuela</p>

                <p class="text-muted mb-0 small">Tasa actual</p>
                <div class="d-flex align-items-baseline gap-3 my-2 flex-wrap">
                    <div class="valor-tasa">Bs. <?php echo htmlspecialchars($tasa_actual); ?></div>
                    <form method="POST" action="tasa_bcv.php" class="d-inline">
                        <input type="hidden" name="accion" value="refrescar_api">
                        <button type="submit" class="btn-refrescar d-flex align-items-center gap-2">
                            <i class="bi bi-arrow-clockwise"></i> Refrescar Tasa
                        </button>
                    </form>
                </div>
                <p class="text-muted small mb-0">por cada 1 USD</p>

                <hr class="my-4" style="border-color: #f3f4f6;">

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="text-muted small">
                        <i class="bi bi-clock-history me-1"></i> Última actualización: <strong><?php echo $ultima_actualizacion; ?></strong>
                    </span>

                    <!-- Opción de ajuste manual por contingencia -->
                    <button class="btn btn-sm btn-link text-decoration-none text-muted" data-bs-toggle="collapse" data-bs-target="#ajusteManual">
                        <i class="bi bi-pencil me-1"></i> Ajustar manualmente
                    </button>
                </div>

                <div class="collapse mt-3" id="ajusteManual">
                    <form method="POST" action="tasa_bcv.php" class="row g-2 align-items-center">
                        <input type="hidden" name="accion" value="manual">
                        <div class="col-auto">
                            <input type="text" name="tasa_manual" class="form-control" placeholder="Ej: 45.50" required>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-secondary">Guardar Tasa</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>