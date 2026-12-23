<!-- para el cierre de sesion -->

<?php
session_start();

// Limpiar todas las variables de sesión
$_SESSION = array();

// Destruir la sesión en el servidor
session_destroy();

// Redirigir al formulario de login
header("Location: ingreso.php");
exit;
?>