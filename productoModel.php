<?php
class ProductoModel {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function obtenerTodos() {
        $stmt = $this->pdo->query("SELECT * FROM productos ORDER BY descripcion ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerInventarioPorLotes($busqueda = '') {
        $sql = "SELECT l.id_lote, p.codigo_barras, p.descripcion, l.cantidad_disponible, l.numero_lote, l.fecha_vencimiento,
                       DATEDIFF(l.fecha_vencimiento, CURDATE()) AS dias_para_vencer
                FROM lotes l
                INNER JOIN productos p ON l.id_producto = p.id_producto";

        if (!empty($busqueda)) {
            $sql .= " WHERE p.codigo_barras LIKE :b1 OR p.descripcion LIKE :b2 OR l.numero_lote LIKE :b3";
        }

        $sql .= " ORDER BY l.fecha_vencimiento ASC";

        $stmt = $this->pdo->prepare($sql);

        if (!empty($busqueda)) {
            $stmt->execute([
                'b1' => "%$busqueda%",
                'b2' => "%$busqueda%",
                'b3' => "%$busqueda%"
            ]);
        } else {
            $stmt->execute();
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}