<?php
/* ============================================================
   header.php — Farmacia del Cruce
   ============================================================ */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$nombreSitio = "Farmacia del Cruce";
$rolCrudo = $_SESSION['rol'] ?? 'Cajero';
$rolActual = trim($rolCrudo);

// Verificación de roles según la documentación del proyecto
$esDueñoAdmin = in_array($rolActual, ['Dueño', 'Dueno', 'Administrador']);
$esFarmaceutico = in_array($rolActual, ['Farmacéutico', 'Farmaceutico']);
$esOperador = in_array($rolActual, ['Mostrador', 'Cajero']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= "$nombreSitio — " . ($tituloPagina ?? 'Gestión') ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/formulario.css">
</head>
<body>
    <nav id="menu">
        <ul>
            <li><a href="index.php">Inicio</a></li>
            <li><a href="servicios.php">Servicios</a></li>
                    
            <li class="menu-id">
                <a href="ingreso.php">Sistema Interno</a>
                <ul class="desplegable">
                    <!-- PUNTO DE VENTA: Visible para Cajeros, Operadores, Farmacéuticos y Dueños -->
                    <li><a href="ventas.php">Punto de Venta (POS)</a></li>

                    <!-- INVENTARIO, COMPRAS Y REPORTES: Exclusivo para Farmacéuticos y Dueños / Administradores -->
                    <?php if ($esDueñoAdmin || $esFarmaceutico): ?>
                        <li><a href="stock.php">Inventario y Stock</a></li>
                        <li><a href="compras.php">Ordenes de Compra</a></li>
                        <li><a href="reportes.php">Reportes / Control</a></li>
                    <?php endif; ?>
                    
                    <!-- GESTIÓN DE USUARIOS: Exclusivo para Dueño / Administrador -->
                    <?php if ($esDueñoAdmin): ?>
                        <li><a href="usuarios.php" class="enlace-admin-usuarios">👥 Gestión de Usuarios</a></li>
                    <?php endif; ?>
                </ul>
            </li>

            <?php if (isset($_SESSION['usuario'])): ?>
                <li class="menu-usuario">
                    <a href="perfil.php" class="enlace-usuario">
                        👤 <?= htmlspecialchars($_SESSION['usuario_nombre'] ?? $_SESSION['usuario'] ?? 'Usuario') ?>
                    </a>
                    <ul class="desplegable">
                        <li><a href="logout.php">Cerrar Sesión</a></li>
                    </ul>
                </li>
            <?php endif; ?>
        </ul>
    </nav>