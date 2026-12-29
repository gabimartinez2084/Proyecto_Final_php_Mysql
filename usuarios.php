<?php
session_start();
$rolActual = $_SESSION['rol'] ?? '';
if (!in_array($rolActual, ['Dueño', 'Dueno', 'Administrador'])) {
    header("Location: gestion.php?error=acceso_denegado");
    exit;
}

date_default_timezone_set('America/Argentina/Buenos_Aires');
$tituloPagina = "Gestión de Usuarios y Seguridad";
require "header.php";
require_once "conexion.php";

$mensaje = "";
$tipoAlerta = "";

// 1. Lógica para Crear Usuario Nuevo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_usuario'])) {
    $nombreUsuario  = trim($_POST['nombre_usuario']);
    $nombreCompleto = trim($_POST['nombre_completo']);
    $password       = $_POST['password'];
    $rol            = $_POST['rol'];
    $estado         = 'Activo';

    if (!empty($nombreUsuario) && !empty($password) && !empty($rol)) {
        try {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre_usuario, contrasena_hash, nombre_completo, rol, estado) VALUES (:user, :pass, :nombre, :rol, :estado)");
            $stmt->execute([
                'user'   => $nombreUsuario,
                'pass'   => $passwordHash,
                'nombre' => $nombreCompleto,
                'rol'    => $rol,
                'estado' => $estado
            ]);

            $mensaje = "¡Usuario creado con éxito!";
            $tipoAlerta = "exito";
        } catch (PDOException $e) {
            $mensaje = "Error al crear usuario: " . $e->getMessage();
            $tipoAlerta = "error";
        }
    }
}

// 2. Lógica para Actualizar Rol y Estado de un Usuario Existente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_usuario'])) {
    $idUsuario   = intval($_POST['id_usuario']);
    $nuevoRol    = $_POST['rol_actualizar'];
    $nuevoEstado = $_POST['estado_actualizar'];

    if ($idUsuario > 0 && !empty($nuevoRol) && !empty($nuevoEstado)) {
        try {
            $stmt = $pdo->prepare("UPDATE usuarios SET rol = :rol, estado = :estado WHERE id_usuario = :id");
            $stmt->execute([
                'rol'    => $nuevoRol,
                'estado' => $nuevoEstado,
                'id'     => $idUsuario
            ]);

            $mensaje = "¡Usuario actualizado correctamente!";
            $tipoAlerta = "exito";
        } catch (PDOException $e) {
            $mensaje = "Error al actualizar: " . $e->getMessage();
            $tipoAlerta = "error";
        }
    }
}

try {
    $usuariosList = $pdo->query("SELECT id_usuario, nombre_usuario, nombre_completo, rol, estado FROM usuarios ORDER BY id_usuario DESC")->fetchAll();
} catch (PDOException $e) {
    $usuariosList = [];
}
?>

<main class="contenedor-principal">
    <section class="banner-modulo no-imprimir">
        <div class="contenedor-banner-modulo">
            <img src="img/cruz-logo.png" alt="Logo Farmacia del Cruce" class="logo-modulo">
            <div class="texto-banner-modulo">
                <h1>Administración de Usuarios y Seguridad</h1>
                <p>Gestión de altas, asignación de roles (Dueño, Farmacéutico, Mostrador, Cajero) y control de estados.</p>
            </div>
        </div>
    </section>

    <div class="contenedor-dos-columnas" style="margin-top: 20px;">
        <!-- Columna Izquierda: Formulario de Alta -->
        <div class="columna-formulario no-imprimir">
            <h2>Registrar Nuevo Operador</h2>
            <form method="POST" action="">
                <div class="campo-login">
                    <label for="nombre_usuario">Nombre de Usuario (Nick):</label>
                    <input type="text" id="nombre_usuario" name="nombre_usuario" required placeholder="Ej: gmartinez">
                </div>

                <div class="campo-login">
                    <label for="nombre_completo">Nombre Completo:</label>
                    <input type="text" id="nombre_completo" name="nombre_completo" required placeholder="Ej: Gabriela Martinez">
                </div>

                <div class="campo-login">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••">
                </div>

                <div class="campo-login">
                    <label for="rol">Rol / Permisos:</label>
                    <select name="rol" id="rol" required>
                        <option value="Cajero">Cajero</option>
                        <option value="Mostrador">Auxiliar de Mostrador</option>
                        <option value="Farmaceutico">Farmacéutico</option>
                        <option value="Dueno">Dueño / Administrador</option>
                    </select>
                </div>

                <input type="submit" name="crear_usuario" value="Guardar Usuario" class="btn-card" style="margin-top: 15px; width: 100%;">
            </form>
        </div>

        <!-- Columna Derecha: Tabla de Personal y Edición Directa -->
        <div class="columna-tabla">
            <h2>Personal Autorizado</h2>
            <table border="1" cellpadding="8" style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background-color:#f1f1f1;">
                        <th>ID</th>
                        <th>Usuario / Nombre</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th class="no-imprimir">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuariosList as $usr): ?>
                        <tr>
                            <td>#<?= $usr['id_usuario'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($usr['nombre_usuario']) ?></strong><br>
                                <small style="color: #666;"><?= htmlspecialchars($usr['nombre_completo'] ?? '-') ?></small>
                            </td>
                            <!-- Formulario integrado en cada fila para actualizar rol y estado de forma dinámica -->
                            <form id="form-usr-<?= $usr['id_usuario'] ?>" method="POST" action="">
                                <input type="hidden" name="id_usuario" value="<?= $usr['id_usuario'] ?>">
                                <td>
                                    <select name="rol_actualizar" style="padding: 4px; font-size: 0.9rem;">
                                        <option value="Cajero" <?= ($usr['rol'] === 'Cajero') ? 'selected' : '' ?>>Cajero</option>
                                        <option value="Mostrador" <?= ($usr['rol'] === 'Mostrador') ? 'selected' : '' ?>>Mostrador</option>
                                        <option value="Farmaceutico" <?= ($usr['rol'] === 'Farmaceutico' || $usr['rol'] === 'Farmacéutico') ? 'selected' : '' ?>>Farmacéutico</option>
                                        <option value="Dueno" <?= ($usr['rol'] === 'Dueno' || $usr['rol'] === 'Dueño') ? 'selected' : '' ?>>Dueño</option>
                                    </select>
                                </td>
                                <td>
                                    <select name="estado_actualizar" style="padding: 4px; font-size: 0.9rem;">
                                        <option value="Activo" <?= ($usr['estado'] === 'Activo') ? 'selected' : '' ?>>Activo</option>
                                        <option value="Inactivo" <?= ($usr['estado'] === 'Inactivo') ? 'selected' : '' ?>>Inactivo</option>
                                    </select>
                                </td>
                                <td class="no-imprimir" style="text-align: center;">
                                    <input type="hidden" name="actualizar_usuario" value="1">
                                    <button type="button"
                                            class="btn-card"
                                            style="padding: 5px 10px; font-size: 0.85rem; background-color: #0056b3; color: white; border: none; border-radius: 4px; cursor: pointer;"
                                            onclick="mostrarAlertaFarmacia({
                                                titulo: 'Guardar cambios',
                                                texto: '¿Confirmás actualizar el rol y estado de <?= htmlspecialchars($usr['nombre_usuario'], ENT_QUOTES) ?>?',
                                                icono: 'question',
                                                onConfirm: () => document.getElementById('form-usr-<?= $usr['id_usuario'] ?>').submit()
                                            });">
                                        Guardar
                                    </button>
                                </td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- Botón Volver al Panel -->
    <a href="gestion.php" class="btn-volver-panel" title="Volver al Panel de Gestión">
        ← Volver al Panel
    </a>
</main>

<?php require "footer.php"; ?>

<?php if ($mensaje !== ''): ?>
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
