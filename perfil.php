<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: ingreso.php");
    exit;
}

date_default_timezone_set('America/Argentina/Buenos_Aires');
$tituloPagina = "Perfil de Usuario";
require "header.php";
require_once "conexion.php";

$idUsuario = $_SESSION['id_usuario'] ?? 1;
try {
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id_usuario = :id");
    $stmt->execute(['id' => $idUsuario]);
    $datosUser = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $datosUser = [];
}

$nombreCompleto = $datosUser['nombre_completo'] ?? $_SESSION['usuario_nombre'] ?? $_SESSION['usuario'] ?? 'Usuario';
$rolUsuario = $datosUser['rol'] ?? $_SESSION['rol'] ?? 'Operador';
$estadoUsuario = $datosUser['estado'] ?? 'Activo';
$emailUsuario = $datosUser['email'] ?? 'No especificado';
?>

<section class="banner-modulo no-imprimir">
    <div class="contenedor-banner-modulo">
        <img src="img/cruz-logo.png" alt="Logo Farmacia del Cruce" class="logo-modulo">
        <div class="texto-banner-modulo">
            <h1>Perfil del Usuario</h1>
            <p>Informacion institucional y credenciales de acceso al sistema.</p>
        </div>
    </div>
</section>

<main class="contenedor-principal contenedor-fluido contenedor-perfil">

    <div class="ticket-contenedor">
        <div class="ticket-encabezado">
            <h3>FARMACIA DEL CRUCE</h3>
            <p>Credencial Digital de Usuario</p>
            <p>San Carlos de Bariloche | Sede Central</p>
        </div>

        <div class="perfil-cuerpo">
            <p class="perfil-item"><strong>Nombre Completo:</strong> <span class="perfil-valor"><?= htmlspecialchars($nombreCompleto) ?></span></p>
            <p class="perfil-item"><strong>Nombre de Usuario:</strong> <span class="perfil-valor"><?= htmlspecialchars($_SESSION['usuario']) ?></span></p>
            <p class="perfil-item"><strong>Rol Asignado:</strong> <span class="perfil-rol"><?= htmlspecialchars($rolUsuario) ?></span></p>
            <p class="perfil-item"><strong>Correo Electronico:</strong> <span class="perfil-valor"><?= htmlspecialchars($emailUsuario) ?></span></p>
            <p class="perfil-item"><strong>Estado de la Cuenta:</strong> <span class="perfil-estado"><?= htmlspecialchars($estadoUsuario) ?></span></p>
        </div>
		</div>

</main>
        
    <!-- Boton Volver al Panel -->
    <a href="gestion.php" class="btn-volver-panel" title="Volver al Panel de Gestión">
         Volver al Panel
    </a>
   


<?php require "footer.php"; ?>