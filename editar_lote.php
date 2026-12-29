<?php
session_start();

$rolActual = $_SESSION['rol'] ?? '';
if (!in_array($rolActual, ['Farmaceutico', 'Farmacéutico', 'Dueño', 'Dueno', 'Administrador'])) {
    header("Location: gestion.php?error=acceso_denegado");
    exit;
}

date_default_timezone_set('America/Argentina/Buenos_Aires');
require_once "conexion.php";

$idLote = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)
    ?? filter_input(INPUT_POST, 'id_lote', FILTER_VALIDATE_INT);

if (!$idLote || $idLote <= 0) {
    header("Location: stock.php?error=id_lote_invalido");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numeroLote       = trim($_POST['numero_lote'] ?? '');
    $cantidad         = filter_input(INPUT_POST, 'cantidad_disponible', FILTER_VALIDATE_INT);
    $fechaVencimiento = trim($_POST['fecha_vencimiento'] ?? '');

    $fechaValida = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaVencimiento);

    if ($numeroLote === '' || $cantidad === false || $cantidad === null || $cantidad < 0 || !$fechaValida) {
        $error = "Completa todos los campos con valores válidos.";
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE lotes
                SET numero_lote = :numero_lote,
                    cantidad_disponible = :cantidad_disponible,
                    fecha_vencimiento = :fecha_vencimiento
                WHERE id_lote = :id_lote
            ");
            $stmt->execute([
                'numero_lote'        => $numeroLote,
                'cantidad_disponible' => $cantidad,
                'fecha_vencimiento'  => $fechaVencimiento,
                'id_lote'            => $idLote,
            ]);

            header("Location: stock.php?mensaje=actualizado");
            exit;
        } catch (PDOException $e) {
            $error = "No se pudo actualizar el lote: " . $e->getMessage();
        }
    }
}

$stmt = $pdo->prepare("
    SELECT l.id_lote, l.numero_lote, l.cantidad_disponible, l.fecha_vencimiento, p.descripcion, p.codigo_barras
    FROM lotes l
    INNER JOIN productos p ON l.id_producto = p.id_producto
    WHERE l.id_lote = :id_lote
    LIMIT 1
");
$stmt->execute(['id_lote' => $idLote]);
$lote = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lote) {
    header("Location: stock.php?error=lote_no_encontrado");
    exit;
}

$tituloPagina = "Editar Lote";
require "header.php";
?>

<main class="contenedor-principal" style="max-width: 600px; margin: 30px auto;">
    <div class="tarjeta-card">
        <h2>Editar Lote #<?= (int)$idLote ?></h2>
        <p><strong>Producto:</strong> <?= htmlspecialchars($lote['descripcion']) ?> (<?= htmlspecialchars($lote['codigo_barras']) ?>)</p>

        <?php if ($error !== ''): ?>
            <div class="alerta-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="editar_lote.php?id=<?= (int)$idLote ?>">
            <input type="hidden" name="id_lote" value="<?= (int)$idLote ?>">

            <div class="campo-login">
                <label for="numero_lote">N° Lote:</label>
                <input type="text" id="numero_lote" name="numero_lote" class="input-login" required
                       value="<?= htmlspecialchars($lote['numero_lote']) ?>">
            </div>

            <div class="campo-login" style="margin-top: 12px;">
                <label for="cantidad_disponible">Cantidad disponible:</label>
                <input type="number" id="cantidad_disponible" name="cantidad_disponible" class="input-login" min="0" required
                       value="<?= (int)$lote['cantidad_disponible'] ?>">
            </div>

            <div class="campo-login" style="margin-top: 12px;">
                <label for="fecha_vencimiento">Fecha de vencimiento:</label>
                <input type="date" id="fecha_vencimiento" name="fecha_vencimiento" class="input-login" required
                       value="<?= htmlspecialchars(substr((string)$lote['fecha_vencimiento'], 0, 10)) ?>">
            </div>

            <div style="margin-top: 20px; display: flex; gap: 10px;">
                <button type="submit" class="btn-card btn-exito">Guardar cambios</button>
                <a href="stock.php" class="btn-card btn-peligro" style="text-decoration: none; text-align: center;">Cancelar</a>
            </div>
        </form>
    </div>
</main>

<?php require "footer.php"; ?>