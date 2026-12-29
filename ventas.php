<?php
session_start();
$rolActual = $_SESSION['rol'] ?? '';
if (!in_array($rolActual, ['Mostrador', 'Cajero', 'Farmaceutico', 'Farmacéutico', 'Dueño', 'Dueno', 'Administrador'])) {
    header("Location: gestion.php?error=acceso_denegado");
    exit;
}

date_default_timezone_set('America/Argentina/Buenos_Aires');
$tituloPagina = "Punto de Venta (POS)";
require "header.php";
require_once "conexion.php";
require_once "ProductoModel.php";

$modelo = new ProductoModel($pdo);

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$mensajeFeedback = '';
$tipoAlerta = '';
$imprimirAuto = false;
$idVentaGenerada = 0;

// Constante de impuesto para rentabilidad (IVA 21%)
define('IVA_PORCENTAJE', 0.21);

// Cargar catálogos
try {
    $productosStock = $modelo->obtenerTodos();
    $obrasSociales = $pdo->query("SELECT * FROM obras_sociales WHERE estado = 'Activo'")->fetchAll();
} catch (PDOException $e) {
    $productosStock = [];
    $obrasSociales = [];
}

// Persistencia de Obra Social
if (isset($_POST['id_obra_social'])) {
    $_SESSION['id_obra_social_pos'] = (int)$_POST['id_obra_social'];
}
$idObraSocial = $_SESSION['id_obra_social_pos'] ?? 1;

// 1. Agregar al carrito (aplicando 21% de IVA al precio de venta)
if (isset($_POST['agregar_producto']) && !isset($_SESSION['ticket_venta_imprimir'])) {
    $codigoProd = trim($_POST['codigo_producto']);
    $cantidad = (int)$_POST['cantidad'];

    if ($codigoProd !== '' && $cantidad > 0) {
        $prodEncontrado = null;
        foreach ($productosStock as $p) {
            if (trim($p['codigo_barras']) === $codigoProd) {
                $prodEncontrado = $p;
                break;
            }
        }

        if ($prodEncontrado) {
            $precioBase = (float)$prodEncontrado['precio_venta'];
            $precioConIVA = $precioBase * (1 + IVA_PORCENTAJE);

            $existenteKey = -1;
            foreach ($_SESSION['carrito'] as $index => $item) {
                if ($item['id_producto'] === $prodEncontrado['id_producto']) {
                    $existenteKey = $index;
                    break;
                }
            }

            if ($existenteKey >= 0) {
                $_SESSION['carrito'][$existenteKey]['cantidad'] += $cantidad;
                $_SESSION['carrito'][$existenteKey]['subtotal'] = $_SESSION['carrito'][$existenteKey]['cantidad'] * $precioConIVA;
            } else {
                $_SESSION['carrito'][] = [
                    'id_producto'   => $prodEncontrado['id_producto'],
                    'codigo_barras' => $prodEncontrado['codigo_barras'],
                    'descripcion'   => $prodEncontrado['descripcion'],
                    'precio_venta'  => $precioConIVA,
                    'cantidad'      => $cantidad,
                    'subtotal'      => $cantidad * $precioConIVA
                ];
            }
            $mensajeFeedback = "Producto agregado al carrito.";
            $tipoAlerta = "exito";
        }
    }
}

// 2. Eliminar item
if (isset($_GET['eliminar_item']) && !isset($_SESSION['ticket_venta_imprimir'])) {
    $indexEliminar = (int)$_GET['eliminar_item'];
    if (isset($_SESSION['carrito'][$indexEliminar])) {
        array_splice($_SESSION['carrito'], $indexEliminar, 1);
        $mensajeFeedback = "Producto quitado del carrito.";
        $tipoAlerta = "exito";
    }
}

// 3. Vaciar carrito o iniciar nueva venta
if (isset($_POST['vaciar_carrito']) || isset($_GET['nueva_venta'])) {
    $_SESSION['carrito'] = [];
    unset($_SESSION['ticket_venta_imprimir']);
    header("Location: ventas.php");
    exit;
}

$osSeleccionada = null;
foreach ($obrasSociales as $os) {
    if ((int)$os['id_obra_social'] === $idObraSocial) {
        $osSeleccionada = $os;
        break;
    }
}
$porcentajeDesc = $osSeleccionada ? (float)$osSeleccionada['porcentaje_cobertura'] : 0;
$nombreOsMostrar = $osSeleccionada ? $osSeleccionada['nombre_obra_social'] : 'Particular';

// 4. Confirmar Venta y Aplicar FEFO
if (isset($_POST['registrar_venta_multiproducto'])) {
    if (count($_SESSION['carrito']) === 0) {
        $mensajeFeedback = "El carrito está vacío. Agregá al menos un producto.";
        $tipoAlerta = "error";
    } else {
        try {
            $pdo->beginTransaction();

            foreach ($_SESSION['carrito'] as $item) {
                $stmtStockCheck = $pdo->prepare("SELECT SUM(cantidad_disponible) as total_disp FROM lotes WHERE id_producto = :id_prod");
                $stmtStockCheck->execute(['id_prod' => $item['id_producto']]);
                $stockData = $stmtStockCheck->fetch();
                $disp = $stockData ? (int)$stockData['total_disp'] : 0;

                if ($disp < $item['cantidad']) {
                    throw new Exception("Stock insuficiente para '{$item['descripcion']}'. Disponibles: {$disp}, Solicitados: {$item['cantidad']}.");
                }
            }

            $subTemp = 0;
            foreach ($_SESSION['carrito'] as $it) {
                $subTemp += $it['subtotal'];
            }
            $descTemp = $subTemp * ($porcentajeDesc / 100);
            $netoTemp = $subTemp - $descTemp;

            $idUsuarioActual = $_SESSION['id_usuario'] ?? 1;
            $stmtVenta = $pdo->prepare("INSERT INTO ventas (id_usuario, id_obra_social, fecha_hora, total_bruto, descuento_os, total_neto, medio_pago) VALUES (:user, :os, NOW(), :bruto, :desc, :neto, 'Efectivo')");
            $stmtVenta->execute([
                'user'  => $idUsuarioActual,
                'os'    => $idObraSocial,
                'bruto' => $subTemp,
                'desc'  => $descTemp,
                'neto'  => $netoTemp
            ]);
            $idVentaGenerada = $pdo->lastInsertId();

            foreach ($_SESSION['carrito'] as $item) {
                $cantRestante = $item['cantidad'];
                $stmtLotes = $pdo->prepare("SELECT id_lote, cantidad_disponible FROM lotes WHERE id_producto = :id_prod AND cantidad_disponible > 0 ORDER BY fecha_vencimiento ASC");
                $stmtLotes->execute(['id_prod' => $item['id_producto']]);
                $lotesDisponibles = $stmtLotes->fetchAll();

                foreach ($lotesDisponibles as $lote) {
                    if ($cantRestante <= 0) break;
                    $loteId = $lote['id_lote'];
                    $cantEnLote = (int)$lote['cantidad_disponible'];
                    $aDescontar = ($cantEnLote >= $cantRestante) ? $cantRestante : $cantEnLote;
                    $cantRestante -= $aDescontar;

                    $stmtDetalle = $pdo->prepare("INSERT INTO detalle_ventas (id_venta, id_lote, cantidad, precio_unitario) VALUES (:venta, :lote, :cant, :precio)");
                    $stmtDetalle->execute([
                        'venta'  => $idVentaGenerada,
                        'lote'   => $loteId,
                        'cant'   => $aDescontar,
                        'precio' => $item['precio_venta']
                    ]);

                    $stmtUpdate = $pdo->prepare("UPDATE lotes SET cantidad_disponible = cantidad_disponible - :cant WHERE id_lote = :lote");
                    $stmtUpdate->execute(['cant' => $aDescontar, 'lote' => $loteId]);
                }
            }

            $pdo->commit();

            $_SESSION['ticket_venta_imprimir'] = [
                'id_venta'    => $idVentaGenerada,
                'obra_social' => $nombreOsMostrar,
                'porcentaje'  => $porcentajeDesc,
                'items'       => $_SESSION['carrito'],
                'subtotal'    => $subTemp,
                'descuento'   => $descTemp,
                'total'       => $netoTemp
            ];

            $_SESSION['carrito'] = [];
            $imprimirAuto = true;
            $mensajeFeedback = "¡Venta registrada con éxito! Imprimiendo ticket...";
            $tipoAlerta = "exito";

        } catch (Exception $e) {
            $pdo->rollBack();
            $mensajeFeedback = "Error al procesar la venta: " . $e->getMessage();
            $tipoAlerta = "error";
        }
    }
}

if (isset($_SESSION['ticket_venta_imprimir'])) {
    $itemsParaMostrar      = $_SESSION['ticket_venta_imprimir']['items'];
    $subtotalGeneral       = $_SESSION['ticket_venta_imprimir']['subtotal'];
    $montoDescuentoGeneral = $_SESSION['ticket_venta_imprimir']['descuento'];
    $totalFinalGeneral     = $_SESSION['ticket_venta_imprimir']['total'];
    $nombreOsMostrar       = $_SESSION['ticket_venta_imprimir']['obra_social'];
    $porcentajeDesc        = $_SESSION['ticket_venta_imprimir']['porcentaje'];
    $idVentaGenerada       = $_SESSION['ticket_venta_imprimir']['id_venta'];
} else {
    $itemsParaMostrar = $_SESSION['carrito'];
    $subtotalGeneral = 0;
    foreach ($itemsParaMostrar as $item) {
        $subtotalGeneral += $item['subtotal'];
    }
    $montoDescuentoGeneral = $subtotalGeneral * ($porcentajeDesc / 100);
    $totalFinalGeneral = $subtotalGeneral - $montoDescuentoGeneral;
    $nombreOsMostrar = $osSeleccionada ? $osSeleccionada['nombre_obra_social'] : 'Particular';
}

// Cálculos de IVA discriminado (21%) para visualización en ticket
$subtotalNetoSinIVA = $subtotalGeneral / (1 + IVA_PORCENTAJE);
$montoIvaAcumulado  = $subtotalGeneral - $subtotalNetoSinIVA;
?>

<section class="banner-modulo no-imprimir">
    <div class="contenedor-banner-modulo">
        <img src="img/cruz-logo.png" alt="Logo Farmacia del Cruce" class="logo-modulo">
        <div class="texto-banner-modulo">
            <h1>Punto de Venta (POS)</h1>
            <p>Control de mostrador, validación de obras sociales y registro con regla FEFO.</p>
        </div>
    </div>
</section>

<main class="contenedor-principal contenedor-fluido">
    <div class="contenedor-dos-columnas-fluido">
        <!-- Columna Izquierda: Formularios -->
        <div class="columna-formulario no-imprimir tarjeta-card">
            <h2>Agregar Productos</h2>
            <form method="POST" action="ventas.php">
                <div class="campo-login">
                    <label for="codigo_producto">Seleccionar Producto:</label>
                    <select name="codigo_producto" id="codigo_producto" class="input-login" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($productosStock as $prod): ?>
                            <?php $precioConIvaVisual = (float)$prod['precio_venta'] * (1 + IVA_PORCENTAJE); ?>
                            <option value="<?= htmlspecialchars($prod['codigo_barras']) ?>">
                                <?= htmlspecialchars($prod['descripcion']) ?> ($<?= number_format($precioConIvaVisual, 2, ',', '.') ?> con IVA)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo-login" style="margin-top: 15px;">
                    <label for="cantidad">Cantidad:</label>
                    <input type="number" id="cantidad" name="cantidad" class="input-login" min="1" value="1" required>
                </div>
                <button type="submit" name="agregar_producto" class="btn-card" style="margin-top: 15px;">➕ Agregar al Carrito</button>
            </form>

            <hr class="separador-formulario">

            <form method="POST" action="ventas.php">
                <div class="campo-login">
                    <label for="id_obra_social">Obra Social:</label>
                    <select name="id_obra_social" id="id_obra_social" class="input-login" onchange="this.form.submit()">
                        <?php foreach ($obrasSociales as $os): ?>
                            <option value="<?= $os['id_obra_social'] ?>" <?= $idObraSocial == $os['id_obra_social'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($os['nombre_obra_social']) ?> (<?= (int)$os['porcentaje_cobertura'] ?>% Cobertura)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>

        <!-- Columna Derecha: Ticket / Carrito -->
        <div class="columna-tabla-amplia bloque-comprobante-imprimir tarjeta-card">
            <div class="ticket-contenedor">
                <div class="ticket-encabezado">
                    <h3>FARMACIA DEL CRUCE</h3>
                    <p>Ticket de Venta / Detalle de Carrito</p>
                    <p>San Carlos de Bariloche | Fecha: <?= date('d/m/Y H:i') ?></p>
                    <p><strong>Cobertura:</strong> <?= htmlspecialchars($nombreOsMostrar) ?></p>
                    <?php if ($idVentaGenerada > 0): ?>
                        <p><strong>N° de Ticket / Venta:</strong> #<?= $idVentaGenerada ?></p>
                    <?php endif; ?>
                </div>

                <table class="ticket-tabla" cellpadding="6">
                    <thead>
                        <tr>
                            <th>Descripción</th>
                            <th class="texto-centro">Cant.</th>
                            <th class="texto-derecha">Precio U. (IVA inc.)</th>
                            <th class="texto-derecha">Subtotal</th>
                            <th class="no-imprimir texto-centro">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($itemsParaMostrar) > 0): ?>
                            <?php foreach ($itemsParaMostrar as $index => $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['descripcion']) ?></td>
                                    <td class="texto-centro"><?= $item['cantidad'] ?></td>
                                    <td class="texto-derecha">$<?= number_format($item['precio_venta'], 2, ',', '.') ?></td>
                                    <td class="texto-derecha">$<?= number_format($item['subtotal'], 2, ',', '.') ?></td>
                                    <td class="no-imprimir texto-centro">
                                        <?php if (!isset($_SESSION['ticket_venta_imprimir'])): ?>
                                            <a href="ventas.php?eliminar_item=<?= $index ?>"
                                               onclick="event.preventDefault(); mostrarAlertaFarmacia({
                                                   titulo: 'Quitar producto',
                                                   texto: '¿Seguro que querés eliminar este producto del carrito?',
                                                   icono: 'warning',
                                                   confirmarUrl: this.href
                                               });"
                                               style="text-decoration: none;">❌</a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="mensaje-vacio">🛒 El carrito está vacío.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <?php if (count($itemsParaMostrar) > 0): ?>
                    <div class="resumen-parcial">
                        <p><strong>Subtotal Neto (Sin IVA):</strong> $<?= number_format($subtotalNetoSinIVA, 2, ',', '.') ?></p>
                        <p><strong>IVA (21%):</strong> $<?= number_format($montoIvaAcumulado, 2, ',', '.') ?></p>
                        <p class="texto-descuento-os"><strong>Descuento Obra Social (<?= (int)$porcentajeDesc ?>%):</strong> -$<?= number_format($montoDescuentoGeneral, 2, ',', '.') ?></p>
                    </div>

                    <div class="ticket-total">
                        <span>TOTAL A PAGAR:</span>
                        <span>$<?= number_format($totalFinalGeneral, 2, ',', '.') ?></span>
                    </div>

                    <?php if (!isset($_SESSION['ticket_venta_imprimir'])): ?>
                        <form id="form-confirmar-venta" method="POST" action="ventas.php" class="no-imprimir contenedor-acciones-carrito">
                            <button type="button"
                                    class="btn-card btn-secundario"
                                    onclick="mostrarAlertaFarmacia({
                                        titulo: 'Vaciar carrito',
                                        texto: '¿Seguro que querés vaciar el carrito actual?',
                                        icono: 'warning',
                                        confirmarUrl: 'ventas.php?nueva_venta=1'
                                    });">
                                Vaciar Carrito
                            </button>
                            <input type="hidden" name="registrar_venta_multiproducto" value="1">
                            <button type="button"
                                    class="btn-card"
                                    onclick="mostrarAlertaFarmacia({
                                        titulo: 'Confirmar venta',
                                        texto: 'Se descontará el stock por regla FEFO y se emitirá el ticket.',
                                        icono: 'question',
                                        onConfirm: () => document.getElementById('form-confirmar-venta').submit()
                                    });">
                                ✅ Registrar Venta
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="no-imprimir mensaje-exito-impresion">
                            ✨ ¡Venta registrada e impresa con éxito! <a href="ventas.php?nueva_venta=1" class="enlace-nueva-venta">Iniciar nueva venta</a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Botón Volver al Panel -->
    <a href="gestion.php" class="btn-volver-panel" title="Volver al Panel de Gestión">
        ← Volver al Panel
    </a>
</main>

<?php require "footer.php"; ?>

<?php if ($imprimirAuto): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Venta registrada',
            text: <?= json_encode($mensajeFeedback) ?>,
            icon: 'success',
            confirmButtonColor: '#205278',
            didClose: () => window.print()
        });
    } else {
        alert(<?= json_encode($mensajeFeedback) ?>);
        window.print();
    }
});
</script>
<?php elseif ($mensajeFeedback !== ''): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    mostrarAlertaFarmacia({
        titulo: <?= json_encode($tipoAlerta === 'exito' ? 'Operación exitosa' : 'Atención') ?>,
        texto: <?= json_encode($mensajeFeedback) ?>,
        icono: <?= json_encode($tipoAlerta === 'exito' ? 'success' : 'error') ?>
    });
});
</script>
<?php endif; ?>