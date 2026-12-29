<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: ingreso.php");
    exit;
}

$tituloPagina = "Panel de Gestión";
require "header.php";
require_once "conexion.php";

$rolCrudo = $_SESSION['rol'] ?? 'Cajero';
$rolActual = trim($rolCrudo);

// Normalización de roles
$esDueñoAdmin = in_array($rolActual, ['Dueño', 'Dueno', 'Administrador']);
$esFarmaceutico = in_array($rolActual, ['Farmacéutico', 'Farmaceutico']);
$esOperador = in_array($rolActual, ['Mostrador', 'Cajero']);

// Consultas dinámicas para métricas, reposición y alertas FEFO
try {
    $totalItems = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
    $totalUsuarios = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();

    // 1. Consulta de productos con stock en mínimo o crítico
    $stmtAlertas = $pdo->query("
        SELECT p.codigo_barras, p.descripcion, COALESCE(SUM(l.cantidad_disponible), 0) as stock_actual, p.stock_minimo, p.precio_venta
        FROM productos p
        LEFT JOIN lotes l ON p.id_producto = l.id_producto
        GROUP BY p.id_producto, p.codigo_barras, p.descripcion, p.stock_minimo, p.precio_venta
        HAVING stock_actual <= p.stock_minimo
        LIMIT 5
    ");
    $listaAlertas = $stmtAlertas->fetchAll(PDO::FETCH_ASSOC);
    $alertasStock = count($listaAlertas);

    // 2. Consulta de lotes próximos a vencer (Regla FEFO <= 45 días)
    $stmtFefo = $pdo->query("
        SELECT p.codigo_barras, p.descripcion, l.numero_lote, l.cantidad_disponible, l.fecha_vencimiento,
               DATEDIFF(l.fecha_vencimiento, CURDATE()) AS dias_para_vencer
        FROM lotes l
        INNER JOIN productos p ON l.id_producto = p.id_producto
        WHERE l.cantidad_disponible > 0 AND DATEDIFF(l.fecha_vencimiento, CURDATE()) <= 45
        ORDER BY l.fecha_vencimiento ASC
        LIMIT 5
    ");
    $listaFefo = $stmtFefo->fetchAll(PDO::FETCH_ASSOC);
    $alertasFefo = count($listaFefo);

} catch (PDOException $e) {
    $totalItems = 0;
    $totalUsuarios = 0;
    $alertasStock = 0;
    $listaAlertas = [];
    $alertasFefo = 0;
    $listaFefo = [];
}

$errorAcceso = $_GET['error'] ?? '';
$mostrarToastPanel = empty($_SESSION['alerta_panel_mostrada']) && ($alertasStock > 0 || $alertasFefo > 0);
if ($mostrarToastPanel) {
    $_SESSION['alerta_panel_mostrada'] = true;
}
?>

<section class="banner-modulo no-imprimir">
    <div class="contenedor-banner-modulo">
        <img src="img/cruz-logo.png" alt="Logo Farmacia del Cruce" class="logo-modulo">
        <div class="texto-banner-modulo">
            <h1>Bienvenido/a, <?= htmlspecialchars($_SESSION['usuario_nombre'] ?? $_SESSION['usuario']) ?></h1>
            <p>Rol actual: <strong><?= htmlspecialchars($rolActual) ?></strong> | Sede: San Carlos de Bariloche</p>
        </div>
    </div>
</section>

<main class="contenedor-principal contenedor-fluido">

    <!-- Contenedor general en dos columnas -->
    <div class="panel-layout-dos-columnas">

        <!-- Columna Izquierda: Botones de Acceso Rápido -->
        <aside class="panel-sidebar-izq">
            <h3>Navegación</h3>
            <div class="grupo-botones-lateral">
                <?php if ($esOperador || $esFarmaceutico || $esDueñoAdmin): ?>
                    <a href="ventas.php" class="btn-card btn-lateral">
                        <img src="iconos/gestion/venta.png" alt="Ventas" class="icono-btn-lateral"> Punto de Venta (POS)
                    </a>
                <?php endif; ?>

                <?php if ($esFarmaceutico || $esDueñoAdmin): ?>
                    <a href="stock.php" class="btn-card btn-lateral">
                        <img src="iconos/gestion/stock.png" alt="Stock" class="icono-btn-lateral"> Inventario y Stock
                    </a>
                    <a href="compras.php" class="btn-card btn-lateral">
                        <img src="iconos/gestion/compras.png" alt="Compras" class="icono-btn-lateral"> Órdenes de Compra
                    </a>
                    <a href="reportes.php" class="btn-card btn-lateral">
                        <img src="iconos/gestion/reporte.png" alt="Reportes" class="icono-btn-lateral"> Reportes y Control
                    </a>
                <?php endif; ?>

                <?php if ($esDueñoAdmin): ?>
                    <a href="usuarios.php" class="btn-card btn-lateral btn-lateral-admin">
                        <img src="iconos/gestion/usuario.png" alt="Usuarios" class="icono-btn-lateral"> Gestión de Usuarios
                    </a>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Columna Derecha: Métricas y Tablas de Control -->
        <div class="panel-contenido-der">

            <!-- Tarjetas de Métricas Superiores -->
            <div class="dashboard-cards">
                <div class="card-metrica card-metrica-azul">
                    <h3>Catálogo Total</h3>
                    <p class="metrica-valor"><?= $totalItems ?> ítems</p>
                </div>

                <div class="card-metrica card-metrica-alerta">
                    <h3>Alertas de Stock</h3>
                    <p class="metrica-valor texto-alerta-rojo"><?= $alertasStock ?> en mínimo</p>
                </div>

                <div class="card-metrica card-metrica-alerta">
                    <h3>Vencimientos FEFO</h3>
                    <p class="metrica-valor texto-alerta-rojo"><?= $alertasFefo ?> por vencer</p>
                </div>

                <?php if ($esDueñoAdmin): ?>
                    <div class="card-metrica card-metrica-verde">
                        <h3>Personal Activo</h3>
                        <p class="metrica-valor texto-verde"><?= $totalUsuarios ?> usuarios</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Tabla 1: Reposición Prioritaria de Medicamentos -->
            <div class="ticket-contenedor" style="margin-top: 30px;">
                <div class="alerta-titulo-seccion">
                    <span class="icono-advertencia">⚠️</span>
                    <h3>Reposición Prioritaria de Medicamentos</h3>
                </div>

                <table class="ticket-tabla" cellpadding="8">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Descripción / Medicamento</th>
                            <th class="texto-centro">Stock Actual</th>
                            <th class="texto-centro">Stock Mínimo</th>
                            <th class="texto-derecha">Precio Unit.</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($listaAlertas) > 0): ?>
                            <?php foreach ($listaAlertas as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['codigo_barras']) ?></td>
                                    <td><?= htmlspecialchars($item['descripcion']) ?></td>
                                    <td class="texto-centro texto-alerta-rojo"><strong><?= $item['stock_actual'] ?></strong></td>
                                    <td class="texto-centro"><?= $item['stock_minimo'] ?></td>
                                    <td class="texto-derecha">$<?= number_format($item['precio_venta'], 2, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="mensaje-vacio">No hay alertas críticas de stock en este momento.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Tabla 2: Alertas Preventivas de Vencimiento (Regla FEFO <= 45 días) -->
            <div class="ticket-contenedor" style="margin-top: 25px;">
                <div class="alerta-titulo-seccion">
                    <span class="icono-advertencia">⏳</span>
                    <h3>Alertas Preventivas de Vencimiento (FEFO ≤ 45 días)</h3>
                </div>

                <table class="ticket-tabla" cellpadding="8">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Descripción / Medicamento</th>
                            <th class="texto-centro">N° Lote</th>
                            <th class="texto-centro">Stock Lote</th>
                            <th class="texto-derecha">Vencimiento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($listaFefo) > 0): ?>
                            <?php foreach ($listaFefo as $lote): ?>
                                <?php
                                    $dias = (int)$lote['dias_para_vencer'];
                                    $vencido = $dias < 0;
                                ?>
                                <tr style="background-color: <?= $vencido ? '#ffe3e6' : '#fff9db' ?>;">
                                    <td><?= htmlspecialchars($lote['codigo_barras']) ?></td>
                                    <td><?= htmlspecialchars($lote['descripcion']) ?></td>
                                    <td class="texto-centro"><strong><?= htmlspecialchars($lote['numero_lote']) ?></strong></td>
                                    <td class="texto-centro"><?= $lote['cantidad_disponible'] ?> u.</td>
                                    <td class="texto-derecha texto-alerta-rojo">
                                        <strong><?= date('d/m/Y', strtotime($lote['fecha_vencimiento'])) ?></strong>
                                        <small>
                                            <?= $vencido ? '(¡VENCIDO!)' : "(Vence en {$dias} días)" ?>
                                        </small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="mensaje-vacio">No hay lotes próximos a vencer dentro de los próximos 45 días.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </div>
</main>

<?php require "footer.php"; ?>

<?php if ($errorAcceso === 'acceso_denegado'): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    mostrarAlertaFarmacia({
        titulo: 'Acceso denegado',
        texto: 'Tu rol actual no tiene permisos para acceder a ese módulo.',
        icono: 'error'
    });
});
</script>
<?php elseif ($mostrarToastPanel): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    mostrarToastFarmacia({
        titulo: <?= json_encode("Alertas activas: {$alertasStock} en stock mínimo · {$alertasFefo} FEFO") ?>,
        icono: 'warning'
    });
});
</script>
<?php endif; ?>