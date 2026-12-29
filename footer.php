<?php
/* ============================================================
   footer.php — Farmacia del Cruce
   Pie de página reutilizable. Genera el año automáticamente
   y lee la información declarada en header.php.
   ============================================================ */

$direccionFooter = $direccion ?? "Av. Bustillo Km 5, San Carlos de Bariloche";
$telefonoFooter  = $telefono ?? "(0294) 440-0000";
?>
    <!-- FOOTER - PIE DE PÁGINA -->
    <footer>
        <div class="contenido-footer">
            <div class="item-footer">
                <img src="iconos/casa.png" alt="Direccion" class="icono-footer">
                <span><?php echo htmlspecialchars($direccionFooter); ?></span>
            </div>
            <span class="separador-footer" aria-hidden="true">|</span>
            <div class="item-footer">
                <img src="iconos/whatsapp.png" alt="WhatsApp" class="icono-footer">
                <span><?php echo htmlspecialchars($telefonoFooter); ?></span>
            </div>
        </div>

        <div class="copyright-container">
            <img src="iconos/cruz.png" alt="Cruz Farmacia del Cruce" class="icono-cruz-footer">
            <p class="copyright"><?php echo "&copy; " . date('Y') . " Farmacia del Cruce - Módulo de Gestión"; ?></p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/alertas.js"></script>

</body>
</html>