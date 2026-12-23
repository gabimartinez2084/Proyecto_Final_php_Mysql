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
$inventario = [];

try {
    $inventario = $modelo->obtenerInventarioPorLotes($busqueda);
} catch (PDOException $e) {
    $inventario = [];
}
?>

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
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($inventario) > 0): ?>
                            <?php foreach ($inventario as $item): ?>
                                <?php 
                                    $dias = $item['dias_para_vencer'];
                                    $esCritico = ($dias !== null && $dias <= 45);
                                    $claseFila = $esCritico ? 'fila-alerta-vencimiento' : '';
                                ?>
                                <tr class="<?= $claseFila ?>">
                                    <td><?= htmlspecialchars($item['codigo_barras']) ?></td>
                                    <td><?= htmlspecialchars($item['descripcion']) ?></td>
                                    <td class="texto-centro texto-negrita"><?= $item['cantidad_disponible'] ?></td>
                                    <td><?= htmlspecialchars($item['numero_lote']) ?></td>
                                    <td>
                                        <?= date('d/m/Y', strtotime($item['fecha_vencimiento'])) ?>
                                        <?php if ($esCritico): ?>
                                            <span class="alerta-vencimiento-texto">(⚠️ Vence en <?= $dias ?> días)</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="texto-centro">No se encontraron registros de inventario que coincidan con la búsqueda.</td>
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