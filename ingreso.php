<?php
session_start();
date_default_timezone_set('America/Argentina/Buenos_Aires');

require_once "conexion.php";

$tituloPagina = "Iniciar Sesión - Farmacia del Cruce";
$mensajeError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuarioIngresado = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
    $claveIngresada   = isset($_POST['clave']) ? trim($_POST['clave']) : '';

    if ($usuarioIngresado !== '' && $claveIngresada !== '') {
        try {
            $sql = "SELECT * FROM usuarios WHERE nombre_usuario = :usuario";

            $stmt = $pdo->prepare($sql);
            $stmt->execute(['usuario' => $usuarioIngresado]);
            $datosUsuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($datosUsuario) {
                if ($datosUsuario['estado'] === 'Inactivo') {
                    $mensajeError = "Usuario inactivo. Acceso denegado, consulte con la administración.";
                } elseif ($datosUsuario['contrasena_hash'] === $claveIngresada) {
                    $_SESSION['usuario']        = $datosUsuario['nombre_usuario'];
                    $_SESSION['usuario_nombre'] = $datosUsuario['nombre_completo'];
                    $_SESSION['id_usuario']     = $datosUsuario['id_usuario'];
                    $_SESSION['rol']            = $datosUsuario['rol'];

                    header("Location: gestion.php");
                    exit;
                } else {
                    $mensajeError = "Usuario o contraseña incorrectos.";
                }
            } else {
                $mensajeError = "Usuario o contraseña incorrectos.";
            }
        } catch (PDOException $e) {
            $mensajeError = "Error en el sistema: " . $e->getMessage();
        }
    } else {
        $mensajeError = "Por favor, complete todos los campos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $tituloPagina ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="body-login-fullscreen">

    <!-- Botón Flotante Volver al Inicio -->
    <div class="top-volver-container">
        <a href="index.php" class="btn-volver-inicio">← Volver al inicio</a>
    </div>

    <div class="login-fullscreen-wrapper">
        <!-- Columna Izquierda (Logo y Banner Institucional) -->
        <div class="login-left-pane">
            <img src="img/cruz-logo-ingreso.png" alt="Logo Farmacia del Cruce">
            <h1>Farmacia del Cruce</h1>
            <p>Sistema Integral de Gestión, Stock y Facturación para San Carlos de Bariloche.</p>
        </div>

        <!-- Columna Derecha (Formulario de Acceso) -->
        <div class="login-right-pane">
            <h2>Iniciar sesión</h2>
            <p class="subtext">Ingresá tus credenciales autorizadas</p>

            <form action="" method="POST">
                <div class="campo-form">
                    <label for="usuario">Usuario:</label>
                    <input type="text" id="usuario" name="usuario" placeholder="Ej: marcos_aguilar" required autocomplete="off">
                </div>

                <div class="campo-form">
                    <label for="clave">Contraseña:</label>
                    <input type="password" id="clave" name="clave" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn-ingresar-personalizado">Iniciar sesión</button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/alertas.js"></script>
    <?php if ($mensajeError !== ''): ?>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        mostrarAlertaFarmacia({
            titulo: 'Acceso denegado',
            texto: <?= json_encode($mensajeError) ?>,
            icono: 'error'
        });
    });
    </script>
    <?php endif; ?>

</body>
</html>