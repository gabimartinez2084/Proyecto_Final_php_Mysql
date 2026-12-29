<?php
session_start();
$rolActual = $_SESSION['rol'] ?? '';
if (!in_array($rolActual, ['Farmaceutico', 'Farmacéutico', 'Dueño', 'Dueno', 'Administrador'])) {
    header("Location: gestion.php?error=acceso_denegado");
    exit;
}

date_default_timezone_set('America/Argentina/Buenos_Aires');
$tituloPagina = "Módulo de Compras e Inventario";
require "header.php";
require_once "conexion.php";

$mensaje = "";
$tipoAlerta = "";
$imprimirAuto = false;
$idCompraGenerada = 0;

if (!isset($_SESSION['carrito_compras'])) {
    $_SESSION['carrito_compras'] = [];
}

try {
    $proveedores = $pdo->query("SELECT * FROM proveedores")->fetchAll(PDO::FETCH_ASSOC);
    $productos   = $pdo->query("SELECT * FROM productos ORDER BY descripcion ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $proveedores = [];
    $productos   = [];
}

if (isset($_POST['id_proveedor']) && !empty($_POST['id_proveedor'])) {
    $_SESSION['id_proveedor_compra'] = (int)$_POST['id_proveedor'];
}
$idProveedorActual = $_SESSION['id_proveedor_compra'] ?? 0;

if (isset($_POST['agregar_item_compra'])) {
    $idProducto  = (int)$_POST['id_producto'];
    $numeroLote  = trim($_POST['numero_lote']);
    $fechaVenc   = $_POST['fecha_vencimiento'];
    $cantidad    = (int)$_POST['cantidad'];
    $precioCosto = (float)$_POST['precio_costo'];

    if ($idProducto > 0 && $cantidad > 0 && !empty($numeroLote) && !empty($fechaVenc) && $precioCosto > 0) {
        $nombreProd = "Producto desconocido";
        foreach ($productos as $p) {
            if ((int)$p['id_producto'] === $idProducto) {
                $nombreProd = $p['descripcion'];
                break;
            }
        }

        $_SESSION['carrito_compras'][] = [
            'id_producto'       => $idProducto,
            'descripcion'       => $nombreProd,
            'numero_lote'       => $numeroLote,
            'fecha_vencimiento' => $fechaVenc,
            'cantidad'          => $cantidad,
            'precio_costo'      => $precioCosto,
            'subtotal'          => $cantidad * $precioCosto
        ];

        unset($_SESSION['ticket_imprimir']);

        $mensaje = "Ítem agregado al pedido correctamente.";
        $tipoAlerta = "exito";
    } else {
        $mensaje = "Complete todos los campos correctamente para agregar el producto.";
        $tipoAlerta = "error";
    }
}

if (isset($_GET['eliminar_item'])) {
    $indexEliminar = (int)$_GET['eliminar_item'];
    if (isset($_SESSION['carrito_compras'][$indexEliminar])) {
        array_splice($_SESSION['carrito_compras'], $indexEliminar, 1);
        $mensaje = "Ítem eliminado del pedido.";
        $tipoAlerta = "exito";
    }
}

if (isset($_POST['vaciar_carrito_compras']) || isset($_GET['nueva_compra'])) {
    $_SESSION['carrito_compras'] = [];
    unset($_SESSION['id_proveedor_compra']);
    unset($_SESSION['ticket_imprimir']);
    header("Location: compras.php");
    exit;
}

$nombreProveedorActual = "Sin seleccionar";
foreach ($proveedores as $prov) {
    if ((int)$prov['id_proveedor'] === $idProveedorActual) {
        $nombreProveedorActual = $prov['razon_social'];
        break;
    }
}

if (isset($_POST['confirmar_compra_total'])) {
    if ($idProveedorActual <= 0 || count($_SESSION['carrito_compras']) === 0) {
        $mensaje = "Debe seleccionar un proveedor y tener al menos un producto en el pedido.";
        $tipoAlerta = "error";
    } else {
        try {
            $pdo->beginTransaction();

            $totalCompraGeneral = 0;
            foreach ($_SESSION['carrito_compras'] as $item) {
                $totalCompraGeneral += $item['subtotal'];
            }

            $idUsuarioActual = $_SESSION['id_usuario'] ?? 1;

            $stmtC = $pdo->prepare("INSERT INTO compras (id_proveedor, id_usuario, fecha_compra, total_compra) VALUES (:prov, :user, NOW(), :total)");
            $stmtC->execute([
                'prov'  => $idProveedorActual,
                'user'  => $idUsuarioActual,
                'total' => $totalCompraGeneral
            ]);
            $idCompraGenerada = $pdo->lastInsertId();

            foreach ($_SESSION['carrito_compras'] as $item) {
                $stmtL = $pdo->prepare("SELECT id_lote FROM lotes WHERE id_producto = :prod AND numero_lote = :lote");
                $stmtL->execute(['prod' => $item['id_producto'], 'lote' => $item['numero_lote']]);
                $loteExistente = $stmtL->fetch(PDO::FETCH_ASSOC);

                if ($loteExistente) {
                    $idLote = $loteExistente['id_lote'];
                    $stmtU = $pdo->prepare("UPDATE lotes SET cantidad_disponible = cantidad_disponible + :cant WHERE id_lote = :lote");
                    $stmtU->execute(['cant' => $item['cantidad'], 'lote' => $idLote]);
                } else {
                    $stmtI = $pdo->prepare("INSERT INTO lotes (id_producto, numero_lote, fecha_vencimiento, cantidad_disponible) VALUES (:prod, :lote, :venc, :cant)");
                    $stmtI->execute([
                        'prod' => $item['id_producto'],
                        'lote' => $item['numero_lote'],
                        'venc' => $item['fecha_vencimiento'],
                        'cant' => $item['cantidad']
                    ]);
                    $idLote = $pdo->lastInsertId();
                }

                $stmtD = $pdo->prepare("INSERT INTO detalle_compras (id_compra, id_lote, cantidad, precio_costo) VALUES (:compra, :lote, :cant, :costo)");
                $stmtD->execute([
                    'compra' => $idCompraGenerada,
                    'lote'   => $idLote,
                    'cant'   => $item['cantidad'],
                    'costo'  => $item['precio_costo']
                ]);
            }

            $pdo->commit();

            $_SESSION['ticket_imprimir'] = [
                'id_compra' => $idCompraGenerada,
                'proveedor' => $nombreProveedorActual,
                'items' => $_SESSION['carrito_compras']
            ];

            $_SESSION['carrito_compras'] = [];
            unset($_SESSION['id_proveedor_compra']);
            $idProveedorActual = 0;

            $imprimirAuto = true;
            $mensaje = "¡Compra registrada con éxito! Imprimiendo comprobante...";
            $tipoAlerta = "exito";

        } catch (Exception $e) {
            $pdo->rollBack();
            $mensaje = "Error al procesar la compra: " . $e->getMessage();
            $tipoAlerta = "error";
        }
    }
}

if (isset($_SESSION['ticket_imprimir'])) {
    $itemsParaMostrar = $_SESSION['ticket_imprimir']['items'];
    $nombreProveedorMostrar = $_SESSION['ticket_imprimir']['proveedor'];
    $idCompraGenerada = $_SESSION['ticket_imprimir']['id_compra'];
} else {
    $itemsParaMostrar = $_SESSION['carrito_compras'];
    $nombreProveedorMostrar = $nombreProveedorActual;
}

$subtotalPedido = 0;
foreach ($itemsParaMostrar as $item) {
    $subtotalPedido += $item['subtotal'];
}
?>

<main class="contenedor-principal contenedor-fluido">
    <section class="banner-modulo no-imprimir">
        <div class="contenedor-banner-modulo">
            <img src="img/cruz-logo.png" alt="Logo Farmacia del Cruce" class="logo-modulo">
            <div class="texto-banner-modulo">
                <h1>Módulo de Compras a Droguerías</h1>
                <p>Generación de pedidos, control de lotes y trazabilidad de ingresos.</p>
            </div>
        </div>
    </section>

    <div class="contenedor-dos-columnas-fluido" style="margin-top:20px;">

        <!-- Columna Izquierda: Formulario de Carga (No Imprimir) -->
        <div class="columna-formulario no-imprimir tarjeta-card">
            <h2>Registrar Ingreso de Mercadería</h2>

            <form method="POST" action="">
                <div class="campo-login">
                    <label for="id_proveedor">1. Seleccionar Proveedor / Droguería:</label>
                    <select name="id_proveedor" id="id_proveedor" class="input-login" onchange="this.form.submit()" required>
                        <option value="">-- Seleccionar Proveedor --</option>
                        <?php foreach ($proveedores as $prov): ?>
                            <option value="<?= $prov['id_proveedor'] ?>" <?= $idProveedorActual == $prov['id_proveedor'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($prov['razon_social']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <hr class="separador-formulario">

            <form method="POST" action="">
                <input type="hidden" name="id_proveedor" value="<?= $idProveedorActual ?>">

                <div class="campo-login">
                    <label for="id_producto">2. Medicamento / Producto:</label>
                    <select name="id_producto" id="id_producto" class="input-login" required>
                        <option value="">-- Seleccionar Producto --</option>
                        <?php foreach ($productos as $p): ?>
                            <option value="<?= $p['id_producto'] ?>"><?= htmlspecialchars($p['descripcion']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo-login" style="margin-top: 10px;">
                    <label for="numero_lote">Número de Lote:</label>
                    <input type="text" id="numero_lote" name="numero_lote" class="input-login" required placeholder="Ej: L-2026-05">
                </div>

                <div class="campo-login" style="margin-top: 10px;">
                    <label for="fecha_vencimiento">Fecha de Vencimiento:</label>
                    <input type="date" id="fecha_vencimiento" name="fecha_vencimiento" class="input-login" required>
                </div>

                <div class="campo-login" style="margin-top: 10px;">
                    <label for="cantidad">Cantidad Recibida:</label>
                    <input type="number" id="cantidad" name="cantidad" class="input-login" min="1" value="1" required>
                </div>

                <div class="campo-login" style="margin-top: 10px;">
                    <label for="precio_costo">Precio Costo Unitario ($):</label>
                    <input type="number" step="0.01" id="precio_costo" name="precio_costo" class="input-login" required placeholder="0.00">
                </div>

                <input type="submit" name="agregar_item_compra" value="➕ Agregar al Pedido" class="btn-card" style="margin-top:15px;">
            </form>
        </div>

        <!-- Columna Derecha: Comprobante / Detalle del Pedido (Imprimible) -->
        <div class="columna-tabla-amplia bloque-comprobante-imprimir tarjeta-card">
            <div class="ticket-contenedor">
                <div class="ticket-encabezado">
                    <h3>FARMACIA DEL CRUCE</h3>
                    <p>Orden de Compra / Ingreso a Stock</p>
                    <p>San Carlos de Bariloche | Fecha: <?= date('d/m/Y H:i') ?></p>
                    <p><strong>Proveedor:</strong> <?= htmlspecialchars($nombreProveedorMostrar) ?></p>
                    <?php if ($idCompraGenerada > 0): ?>
                        <p><strong>N° de Comprobante / Compra:</strong> #<?= $idCompraGenerada ?></p>
                    <?php endif; ?>
                </div>

                <table class="ticket-tabla" cellpadding="6" style="width:100%; margin-bottom:15px;">
                    <thead>
                        <tr style="border-bottom: 1px solid #ccc;">
                            <th>Producto</th>
                            <th>Lote</th>
                            <th>Vencimiento</th>
                            <th class="texto-centro">Cant.</th>
                            <th class="texto-derecha">Costo U.</th>
                            <th class="texto-derecha">Subtotal</th>
                            <th class="no-imprimir texto-centro">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($itemsParaMostrar) > 0): ?>
                            <?php foreach ($itemsParaMostrar as $index => $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['descripcion']) ?></td>
                                    <td><?= htmlspecialchars($item['numero_lote']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($item['fecha_vencimiento'])) ?></td>
                                    <td class="texto-centro"><?= $item['cantidad'] ?></td>
                                    <td class="texto-derecha">$<?= number_format($item['precio_costo'], 2, ',', '.') ?></td>
                                    <td class="texto-derecha">$<?= number_format($item['subtotal'], 2, ',', '.') ?></td>
                                    <td class="no-imprimir texto-centro">
                                        <?php if (!isset($_SESSION['ticket_imprimir'])): ?>
                                            <a href="compras.php?eliminar_item=<?= $index ?>"
                                               onclick="event.preventDefault(); mostrarAlertaFarmacia({
                                                   titulo: 'Quitar producto',
                                                   texto: '¿Seguro que querés eliminar este ítem del pedido?',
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
                                <td colspan="7" class="mensaje-vacio">🛒 No hay productos agregados a este pedido de compra. Seleccioná un proveedor y agregá productos.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <?php if (count($itemsParaMostrar) > 0): ?>
                    <div class="ticket-total">
                        <span>TOTAL GENERAL DEL PEDIDO:</span>
                        <span>$<?= number_format($subtotalPedido, 2, ',', '.') ?></span>
                    </div>

                    <?php if (!isset($_SESSION['ticket_imprimir'])): ?>
                        <form id="form-confirmar-compra" method="POST" action="" class="no-imprimir" style="display: flex; gap: 10px; margin-top: 20px;">
                            <button type="button"
                                    class="btn-card btn-secundario"
                                    style="flex: 1;"
                                    onclick="mostrarAlertaFarmacia({
                                        titulo: 'Vaciar pedido',
                                        texto: '¿Seguro que querés vaciar el carrito de compras?',
                                        icono: 'warning',
                                        confirmarUrl: 'compras.php?nueva_compra=1'
                                    });">
                                Vaciar
                            </button>
                            <input type="hidden" name="confirmar_compra_total" value="1">
                            <button type="button"
                                    class="btn-card"
                                    style="flex: 2;"
                                    onclick="mostrarAlertaFarmacia({
                                        titulo: 'Confirmar compra',
                                        texto: 'Se registrará el ingreso de mercadería y se actualizará el stock por lote.',
                                        icono: 'question',
                                        onConfirm: () => document.getElementById('form-confirmar-compra').submit()
                                    });">
                                ✅ Confirmar
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="no-imprimir" style="text-align: center; padding: 12px; background: #e2f0d9; border: 1px solid #c8e1b9; border-radius: 6px; color: #385723; font-weight: bold; margin-top: 20px;">
                            ✨ ¡Pedido impreso y registrado con éxito! <a href="compras.php?nueva_compra=1" style="color: #205278; text-decoration: underline; margin-left: 10px;">Iniciar nueva compra</a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>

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
            title: 'Compra registrada',
            text: <?= json_encode($mensaje) ?>,
            icon: 'success',
            confirmButtonColor: '#205278',
            didClose: () => window.print()
        });
    } else {
        alert(<?= json_encode($mensaje) ?>);
        window.print();
    }
});
</script>
<?php elseif ($mensaje !== ''): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    mostrarAlertaFarmacia({
        titulo: <?= json_encode($tipoAlerta === 'exito' ? 'Operación exitosa' : 'Atención') ?>,
        texto: <?= json_encode($mensaje) ?>,
        icono: <?= json_encode($tipoAlerta === 'exito' ? 'success' : 'error') ?>
    });
});
</script>
<?php endif; ?>