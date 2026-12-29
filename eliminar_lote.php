<?php
session_start();

$rolActual = $_SESSION['rol'] ?? '';
if (!in_array($rolActual, ['Farmaceutico', 'Farmacéutico', 'Dueño', 'Dueno', 'Administrador'])) {
    header("Location: gestion.php?error=acceso_denegado");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: stock.php?error=metodo_no_permitido");
    exit;
}

$idLote = filter_input(INPUT_POST, 'id_lote', FILTER_VALIDATE_INT);
if (!$idLote || $idLote <= 0) {
    header("Location: stock.php?error=id_lote_invalido");
    exit;
}

require_once "conexion.php";

try {
    $pdo->beginTransaction();

    $stmtLote = $pdo->prepare("
        SELECT id_lote, cantidad_disponible, fecha_vencimiento
        FROM lotes
        WHERE id_lote = :id_lote
        FOR UPDATE
    ");
    $stmtLote->execute(['id_lote' => $idLote]);
    $lote = $stmtLote->fetch(PDO::FETCH_ASSOC);

    if (!$lote) {
        $pdo->rollBack();
        header("Location: stock.php?error=lote_no_encontrado");
        exit;
    }

    $cantidad = (int)$lote['cantidad_disponible'];
    $estaVencido = strtotime((string)$lote['fecha_vencimiento']) < strtotime(date('Y-m-d'));

    if ($cantidad > 0 && !$estaVencido) {
        $pdo->rollBack();
        header("Location: stock.php?error=solo_se_elimina_si_es_0_o_vencido");
        exit;
    }

    // Borrado físico directo del lote
    $stmtDel = $pdo->prepare("DELETE FROM lotes WHERE id_lote = :id_lote");
    $stmtDel->execute(['id_lote' => $idLote]);

    $pdo->commit();
    header("Location: stock.php?mensaje=eliminado");
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Ocurre si detalle_compras o detalle_ventas tiene FK RESTRICT/NO ACTION hacia lotes.id_lote
    header("Location: stock.php?error=lote_en_uso_o_no_eliminable");
    exit;
}