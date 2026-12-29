<?php
session_start();
$rolActual = $_SESSION['rol'] ?? '';
if (!in_array($rolActual, ['Farmaceutico', 'Farmacéutico', 'Dueño', 'Dueno', 'Administrador'])) {
    header("Location: gestion.php?error=acceso_denegado");
    exit;
}

date_default_timezone_set('America/Argentina/Buenos_Aires');
$tituloPagina = "Control de Inventario y Lotes";
require "header.php";
require_once "conexion.php";
require_once "ProductoModel.php";

$modelo = new ProductoModel($pdo);

$busqueda = isset($_GET['busqueda']) ? trim($_GET['busqueda']) : '';
$mensaje = $_GET['mensaje'] ?? '';
$error = $_GET['error'] ?? '';
$inventario = [];

try {
    $inventario = $modelo->obtenerInventarioPorLotes($busqueda);
} catch (PDOException $e) {
    $inventario = [];
}
?>

<style>
    .tabla-stock .celda-acciones {
        white-space: nowrap;
        min-width: 175px;
    }

    .tabla-stock .acciones-fila {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .tabla-stock .form-eliminar-fila {
        display: inline-flex;
        margin: 0;
    }

    .tabla-stock .btn-tabla-accion {
        position: relative;
        z-index: 1;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 6px 10px;
        border: none;
        border-radius: 6px;
        font-size: 0.85rem;
        line-height: 1;
        text-decoration: none;
        cursor: pointer;
        overflow: visible;
    }

    .tabla-stock .btn-tabla-accion::before,
    .tabla-stock .btn-tabla-accion::after {
        content: none !important;
    }

    .tabla-stock .btn-editar {
        background-color: #2563eb;
        color: #fff;
    }

    .tabla-stock .btn-editar:hover {
        background-color: #1d4ed8;
    }

    .tabla-stock .btn-eliminar {
        background-color: #dc2626;
        color: #fff;
    }

    .tabla-stock .btn-eliminar:hover {
        background-color: #b91c1c;
    }
</style>

<section class="banner-modulo no-imprimir">
    <div class="contenedor-banner-modulo">
        <img src="img/cruz-logo.png" alt="Logo Farmacia del Cruce" class="logo-modulo">
        <div class="texto-banner-modulo">
            <h1>Control de Inventario por Lotes (FEFO)</h1>
            <p>Visualización en tiempo real de existencias, números de lote y alertas de vencimiento.</p>
        </div>
    </div>
</section>

<!-- Contenedor principal fluido para abarcar toda la pantalla -->
<main class="contenedor-principal contenedor-fluido">

    <?php if ($mensaje === 'actualizado'): ?>
        <div class="alerta-exito no-imprimir">Lote actualizado correctamente.</div>
    <?php elseif ($mensaje === 'eliminado'): ?>
        <div class="alerta-exito no-imprimir">Lote eliminado correctamente.</div>
    <?php elseif (!empty($error)): ?>
        <div class="alerta-error no-imprimir">No se pudo completar la acción: <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Estructura de dos columnas lado a lado de ancho completo -->
    <div class="contenedor-dos-columnas-fluido">

        <!-- Columna Izquierda: Panel de Búsqueda y Filtros -->
        <div class="columna-formulario no-imprimir">
            <h2>Filtrar Inventario</h2>
            
            <form method="GET" action="stock.php" class="form-busqueda-lateral">
                <div class="campo-login">
                    <label for="busqueda">Buscar por Código, Lote o Descripción:</label>
                    <input type="text" id="busqueda" name="busqueda" value="<?= htmlspecialchars($busqueda) ?>" placeholder="Ej: Ibuprofeno, L-2026...">
                </div>

                <div class="contenedor-acciones-busqueda">
                    <button type="submit" class="btn-card btn-accion-full"> Buscar</button>
                    <?php if (!empty($busqueda)): ?>
                        <a href="stock.php" class="btn-card btn-peligro" style="text-align: center; text-decoration: none; display: block; margin-top: 10px;">Limpiar Filtro</a>
                    <?php endif; ?>
                </div>
            </form>

            <hr class="separador-formulario">

            <div class="acciones-adicionales-stock">
                <button type="button" onclick="window.print()" class="btn-card btn-exito btn-accion-full">
                    🖨️ Imprimir Inventario
                </button>
            </div>
        </div>

        <!-- Columna Derecha: Tabla de Existencias por Lote extendida -->
        <div class="columna-tabla bloque-comprobante-imprimir columna-tabla-amplia">
            <div class="ticket-limpio">
                <div class="encabezado-tabla">
                    <h2>FARMACIA DEL CRUCE</h2>
                    <h3>Existencias por Lote (FEFO)</h3>
                    <p>San Carlos de Bariloche | Fecha: <?= date('d/m/Y H:i') ?></p>
                    <?php if (!empty($busqueda)): ?>
                        <p class="filtro-activo"><em>Filtrado por: "<?= htmlspecialchars($busqueda) ?>"</em></p>
                    <?php endif; ?>
                    <div class="linea-decorativa"></div>
                </div>

                <table class="colapsado tabla-stock" border="1" cellpadding="6">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Descripción</th>
                            <th class="texto-centro">Cantidad</th>
                            <th>N° Lote</th>
                            <th>Vencimiento</th>
                            <th class="texto-centro no-imprimir">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($inventario) > 0): ?>
                            <?php foreach ($inventario as $item): ?>
                                <?php
                                    $dias = $item['dias_para_vencer'];
                                    $esCritico = ($dias !== null && $dias <= 45);
                                    $claseFila = $esCritico ? 'fila-alerta-vencimiento' : '';
                                    $idLote = (int)($item['id_lote'] ?? $item['id'] ?? 0);
                                ?>
                                <tr class="<?= $claseFila ?>">
                                    <td><?= htmlspecialchars($item['codigo_barras']) ?></td>
                                    <td><?= htmlspecialchars($item['descripcion']) ?></td>
                                    <td class="texto-centro texto-negrita"><?= $item['cantidad_disponible'] ?></td>
                                    <td><?= htmlspecialchars($item['numero_lote']) ?></td>
                                    <td>
                                        <?= date('d/m/Y', strtotime($item['fecha_vencimiento'])) ?>
                                        <?php if ($dias !== null && $dias < 0): ?>
                                            <span class="alerta-vencimiento-texto">(❌ Vencido hace <?= abs($dias) ?> días)</span>
                                        <?php elseif ($esCritico): ?>
                                            <span class="alerta-vencimiento-texto">(⚠️ Vence en <?= $dias ?> días)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="texto-centro no-imprimir celda-acciones">
                                        <div class="acciones-fila">
                                            <a href="editar_lote.php?id=<?= $idLote ?>" class="btn-tabla-accion btn-editar">
                                                ✏️ Editar
                                            </a>
                                            <form method="POST" action="eliminar_lote.php" class="form-eliminar-fila" onsubmit="return confirm('¿Seguro que deseas eliminar el lote <?= htmlspecialchars(addslashes($item['numero_lote'])) ?>?');">
                                                <input type="hidden" name="id_lote" value="<?= $idLote ?>">
                                                <button type="submit" class="btn-tabla-accion btn-eliminar">
                                                    🗑️ Eliminar
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="texto-centro">No se encontraron registros de inventario que coincidan con la búsqueda.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <div class="contenedor-volver no-imprimir" style="margin-top: 30px;">
        <a href="gestion.php" class="btn-volver-panel" title="Volver al Panel de Gestión">
            ← Volver al Panel
        </a>
    </div>
</main>

<?php require "footer.php"; ?>