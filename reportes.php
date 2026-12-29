<?php
session_start();
$rolActual = $_SESSION['rol'] ?? '';
if (!in_array($rolActual, ['Dueño', 'Dueno', 'Administrador', 'Farmaceutico', 'Farmacéutico'])) {
    header("Location: gestion.php?error=acceso_denegado");
    exit;
}

date_default_timezone_set('America/Argentina/Buenos_Aires');
$tituloPagina = "Reportes Operativos de Gestión";
require "header.php";
require_once "conexion.php";

define('IVA_PORCENTAJE', 0.21);

$fechaConsulta = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');
$filtroItem = isset($_GET['filtro_item']) ? trim($_GET['filtro_item']) : '';

try {
    // 1. Reporte de Ventas
    $sqlVentas = "
        SELECT v.id_venta, v.fecha_hora, u.nombre_usuario, os.nombre_obra_social, v.total_neto, v.medio_pago
        FROM ventas v
        INNER JOIN usuarios u ON v.id_usuario = u.id_usuario
        LEFT JOIN obras_sociales os ON v.id_obra_social = os.id_obra_social
        WHERE DATE(v.fecha_hora) = :fecha
    ";
    if (!empty($filtroItem)) {
        $sqlVentas .= " AND (v.id_venta LIKE :item OR u.nombre_usuario LIKE :item OR os.nombre_obra_social LIKE :item)";
    }
    $sqlVentas .= " ORDER BY v.fecha_hora DESC";

    $stmtVentas = $pdo->prepare($sqlVentas);
    $paramsVentas = ['fecha' => $fechaConsulta];
    if (!empty($filtroItem)) $paramsVentas['item'] = "%$filtroItem%";
    $stmtVentas->execute($paramsVentas);
    $ventas = $stmtVentas->fetchAll(PDO::FETCH_ASSOC);

    // 2. Reporte de Compras
    $sqlCompras = "
        SELECT c.id_compra, c.fecha_compra, p.razon_social, u.nombre_usuario, c.total_compra
        FROM compras c
        INNER JOIN proveedores p ON c.id_proveedor = p.id_proveedor
        INNER JOIN usuarios u ON c.id_usuario = u.id_usuario
        WHERE DATE(c.fecha_compra) = :fecha
    ";
    if (!empty($filtroItem)) {
        $sqlCompras .= " AND (c.id_compra LIKE :item OR p.razon_social LIKE :item OR u.nombre_usuario LIKE :item)";
    }
    $sqlCompras .= " ORDER BY c.fecha_compra DESC";

    $stmtCompras = $pdo->prepare($sqlCompras);
    $paramsCompras = ['fecha' => $fechaConsulta];
    if (!empty($filtroItem)) $paramsCompras['item'] = "%$filtroItem%";
    $stmtCompras->execute($paramsCompras);
    $compras = $stmtCompras->fetchAll(PDO::FETCH_ASSOC);

    // 3. Alertas de Vencimiento y Stock
    $alertas = $pdo->query("
        SELECT p.descripcion, l.numero_lote, l.cantidad_disponible, l.fecha_vencimiento,
               DATEDIFF(l.fecha_vencimiento, CURDATE()) AS dias_para_vencer
        FROM lotes l
        INNER JOIN productos p ON l.id_producto = p.id_producto
        WHERE DATEDIFF(l.fecha_vencimiento, CURDATE()) <= 45 OR l.cantidad_disponible <= p.stock_minimo
        ORDER BY l.fecha_vencimiento ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // 4. Cálculos Financieros del Día
    $totalVentasDia = 0;
    foreach ($ventas as $v) { $totalVentasDia += (float)$v['total_neto']; }

    $totalComprasDia = 0;
    foreach ($compras as $c) { $totalComprasDia += (float)$c['total_compra']; }

    $balanceCajaDia = $totalVentasDia - $totalComprasDia;

} catch (PDOException $e) {
    $ventas  = [];
    $compras = [];
    $alertas = [];
    $totalVentasDia = 0;
    $totalComprasDia = 0;
    $balanceCajaDia = 0;
}
?>

<section class="banner-modulo no-imprimir">
    <div class="contenedor-banner-modulo">
        <img src="img/cruz-logo.png" alt="Logo Farmacia del Cruce" class="logo-modulo">
        <div class="texto-banner-modulo">
            <h1>Reportes y Auditoría Operativa</h1>
            <p>Consolidación de ventas, compras a droguerías y control de vencimientos por FEFO en tiempo real.</p>
        </div>
    </div>
</section>

<main class="contenedor-principal contenedor-fluido">

    <!-- Tarjetas de Balance Financiero del Día -->
    <div class="dashboard-cards no-imprimir" style="margin-bottom: 25px;">
        <div class="card-metrica card-metrica-azul">
            <h3>Total Ingresos (Ventas)</h3>
            <p class="metrica-valor">$<?= number_format($totalVentasDia, 2, ',', '.') ?></p>
        </div>

        <div class="card-metrica card-metrica-alerta">
            <h3>Total Egresos (Compras)</h3>
            <p class="metrica-valor">$<?= number_format($totalComprasDia, 2, ',', '.') ?></p>
        </div>

        <div class="card-metrica card-metrica-verde">
            <h3>Balance Neto de Caja</h3>
            <p class="metrica-valor" style="color: <?= $balanceCajaDia >= 0 ? '#2c7a7b' : '#e53e3e' ?>;">
                $<?= number_format($balanceCajaDia, 2, ',', '.') ?>
            </p>
        </div>
    </div>

    <!-- Barra de Filtro y Búsqueda -->
    <div class="no-imprimir contenedor-barra-filtro">
        <form method="GET" action="" class="form-filtro-fecha">
            <div style="display: flex; align-items: center; gap: 8px;">
                <label for="fecha">Fecha:</label>
                <input type="date" id="fecha" name="fecha" value="<?= htmlspecialchars($fechaConsulta) ?>" class="input-login">
            </div>

            <div style="display: flex; align-items: center; gap: 8px;">
                <label for="filtro_item">Buscar:</label>
                <input type="text" id="filtro_item" name="filtro_item" value="<?= htmlspecialchars($filtroItem) ?>" placeholder="ID, Proveedor, Cajero..." class="input-login">
            </div>

            <button type="submit" class="btn-card">Filtrar</button>
            <?php if (!empty($filtroItem) || $fechaConsulta !== date('Y-m-d')): ?>
                <a href="reportes.php" class="btn-card btn-secundario" style="text-decoration: none; padding: 10px 15px;">Limpiar</a>
            <?php endif; ?>
        </form>

        <button type="button" onclick="window.print()" class="btn-card btn-exito">
            🖨️ Imprimir Reporte Consolidado
        </button>
    </div>

    <!-- Contenedor con formato unificado estilo Comprobante -->
    <div class="ticket-contenedor">
        <div class="ticket-encabezado">
            <h3>FARMACIA DEL CRUCE</h3>
            <p>Informe Consolidado de Gestión y Auditoría</p>
            <p>San Carlos de Bariloche | Fecha Analizada: <?= date('d/m/Y', strtotime($fechaConsulta)) ?> (Emitido: <?= date('d/m/Y H:i') ?>)</p>
        </div>

        <div class="contenedor-dos-columnas-fluido" style="margin-top: 20px;">
            
            <!-- Tabla 1: Resumen de Ventas con Desplegable e IVA discriminado -->
            <div style="flex: 1;">
                <h3 style="color: #1c4563; font-size: 1.1rem; margin-bottom: 15px;">Resumen de Ventas / Facturación</h3>
                <?php if (count($ventas) > 0): ?>
                    <?php foreach ($ventas as $v): ?>
                        <?php 
                            $stmtDetVentas = $pdo->prepare("
                                SELECT COALESCE(p.descripcion, 'Producto de lote eliminado') AS descripcion,
                                       dv.cantidad,
                                       dv.precio_unitario,
                                       COALESCE(l.numero_lote, 'Lote eliminado') AS numero_lote
                                FROM detalle_ventas dv
                                LEFT JOIN lotes l ON dv.id_lote = l.id_lote
                                LEFT JOIN productos p ON l.id_producto = p.id_producto
                                WHERE dv.id_venta = :id_v
                            ");
                            $stmtDetVentas->execute(['id_v' => $v['id_venta']]);
                            $detallesVenta = $stmtDetVentas->fetchAll(PDO::FETCH_ASSOC);
                        ?>
                        <details class="acordeon-registro">
                            <summary class="resumen-cabecera">
                                <span class="span-id">#<?= $v['id_venta'] ?></span>
                                <span><?= date('H:i', strtotime($v['fecha_hora'])) ?>hs</span>
                                <span><?= htmlspecialchars($v['nombre_usuario']) ?></span>
                                <span><?= htmlspecialchars($v['nombre_obra_social'] ?? 'Particular') ?></span>
                                <span class="texto-derecha texto-negrita">$<?= number_format($v['total_neto'], 2, ',', '.') ?></span>
                            </summary>
                            <div class="detalle-desplegable">
                                <h4>Ítems de la Venta #<?= $v['id_venta'] ?> (Con IVA 21%):</h4>
                                <table class="tabla-detalles-interno" cellpadding="6">
                                    <thead>
                                        <tr>
                                            <th>Producto</th>
                                            <th>Lote</th>
                                            <th class="texto-centro">Cant.</th>
                                            <th class="texto-derecha">P. Unit. (Inc. IVA)</th>
                                            <th class="texto-derecha">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $subtotalVentaItems = 0;
                                        foreach ($detallesVenta as $dv): 
                                            $subItem = $dv['cantidad'] * $dv['precio_unitario'];
                                            $subtotalVentaItems += $subItem;
                                        ?>
                                            <tr>
                                                <td><?= htmlspecialchars($dv['descripcion']) ?></td>
                                                <td><?= htmlspecialchars($dv['numero_lote']) ?></td>
                                                <td class="texto-centro"><?= $dv['cantidad'] ?></td>
                                                <td class="texto-derecha">$<?= number_format($dv['precio_unitario'], 2, ',', '.') ?></td>
                                                <td class="texto-derecha">$<?= number_format($subItem, 2, ',', '.') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <?php 
                                    $netoSinIvaVenta = $subtotalVentaItems / (1 + IVA_PORCENTAJE);
                                    $ivaVentaMonto = $subtotalVentaItems - $netoSinIvaVenta;
                                ?>
                                <div style="margin-top: 10px; font-size: 0.85rem; text-align: right; color: #555;">
                                    <span>Neto sin IVA: $<?= number_format($netoSinIvaVenta, 2, ',', '.') ?></span> | 
                                    <span>IVA (21%): $<?= number_format($ivaVentaMonto, 2, ',', '.') ?></span>
                                </div>
                            </div>
                        </details>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="mensaje-vacio">No hay registros de ventas para la fecha seleccionada.</p>
                <?php endif; ?>
            </div>

            <!-- Tabla 2: Alertas de Vencimiento y Stock -->
            <div style="flex: 1;">
                <h3 style="color: #1c4563; font-size: 1.1rem; margin-bottom: 15px;">Alertas de Vencimiento (FEFO) y Stock</h3>
                <table class="ticket-tabla" cellpadding="8">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Lote</th>
                            <th class="texto-centro">Stock Disp.</th>
                            <th>Vencimiento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($alertas) > 0): ?>
                            <?php foreach ($alertas as $a): ?>
                                <?php $esCritico = $a['dias_para_vencer'] <= 45; ?>
                                <tr style="<?= $esCritico ? 'background-color: #ffe3e6;' : '' ?>">
                                    <td><?= htmlspecialchars($a['descripcion']) ?></td>
                                    <td><?= htmlspecialchars($a['numero_lote']) ?></td>
                                    <td class="texto-centro"><strong><?= $a['cantidad_disponible'] ?></strong></td>
                                    <td>
                                        <?= date('d/m/Y', strtotime($a['fecha_vencimiento'])) ?>
                                        <?php if ($esCritico): ?>
                                            <small style="color:#721c24; font-weight:bold;">(⚠️ <?= $a['dias_para_vencer'] ?> días)</small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="mensaje-vacio">No hay alertas críticas de vencimiento ni stock.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

        <!-- Tabla 3: Auditoría de Compras con Desplegable -->
        <div style="margin-top: 30px;">
            <h3 style="color: #1c4563; font-size: 1.1rem; margin-bottom: 15px;">Auditoría de Compras e Ingresos a Droguerías (Neto sin impuestos)</h3>
            <?php if (count($compras) > 0): ?>
                <?php foreach ($compras as $c): ?>
                    <?php 
                        $stmtDetCompras = $pdo->prepare("
                            SELECT COALESCE(p.descripcion, 'Producto de lote eliminado') AS descripcion,
                                   dc.cantidad,
                                   dc.precio_costo,
                                   COALESCE(l.numero_lote, 'Lote eliminado') AS numero_lote,
                                   l.fecha_vencimiento
                            FROM detalle_compras dc
                            LEFT JOIN lotes l ON dc.id_lote = l.id_lote
                            LEFT JOIN productos p ON l.id_producto = p.id_producto
                            WHERE dc.id_compra = :id_c
                        ");
                        $stmtDetCompras->execute(['id_c' => $c['id_compra']]);
                        $detallesCompra = $stmtDetCompras->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                    <details class="acordeon-registro">
                        <summary class="resumen-cabecera">
                            <span class="span-id">#<?= $c['id_compra'] ?></span>
                            <span><?= date('H:i', strtotime($c['fecha_compra'])) ?>hs</span>
                            <span><?= htmlspecialchars($c['razon_social']) ?></span>
                            <span>Receptor: <?= htmlspecialchars($c['nombre_usuario']) ?></span>
                            <span class="texto-derecha texto-negrita">$<?= number_format($c['total_compra'], 2, ',', '.') ?></span>
                        </summary>
                        <div class="detalle-desplegable">
                            <h4>Ítems Ingresados en Compra #<?= $c['id_compra'] ?>:</h4>
                            <table class="tabla-detalles-interno" cellpadding="6">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Lote</th>
                                        <th>Vencimiento</th>
                                        <th class="texto-centro">Cant.</th>
                                        <th class="texto-derecha">Costo U. (Neto)</th>
                                        <th class="texto-derecha">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($detallesCompra as $dc): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($dc['descripcion']) ?></td>
                                            <td><?= htmlspecialchars($dc['numero_lote']) ?></td>
                                            <td>
                                                <?= !empty($dc['fecha_vencimiento']) ? date('d/m/Y', strtotime($dc['fecha_vencimiento'])) : '-' ?>
                                            </td>
                                            <td class="texto-centro"><?= $dc['cantidad'] ?></td>
                                            <td class="texto-derecha">$<?= number_format($dc['precio_costo'], 2, ',', '.') ?></td>
                                            <td class="texto-derecha">$<?= number_format($dc['cantidad'] * $dc['precio_costo'], 2, ',', '.') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </details>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="mensaje-vacio">No hay registros de compras para la fecha seleccionada.</p>
            <?php endif; ?>
        </div>

    </div>

    <div class="contenedor-volver no-imprimir">
        <a href="gestion.php" class="btn-volver-panel" title="Volver al Panel de Gestión">
            ← Volver al Panel
        </a>
    </div>
</main>

<?php require "footer.php"; ?>