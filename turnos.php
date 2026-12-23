<?php
  $tituloPagina = "Reserva de Turnos - Farmacia del Cruce";
  require "header.php";

  $mensajeExito = "";
  $error = "";

  // Procesamiento del formulario al hacer Submit
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $paciente   = trim($_POST['paciente'] ?? '');
      $dni        = trim($_POST['dni'] ?? '');
      $email      = trim($_POST['email'] ?? '');
      $vacuna     = trim($_POST['vacuna'] ?? '');
      $indicacion = trim($_POST['indicaciones'] ?? '');

      if (!empty($paciente) && !empty($dni) && !empty($email) && !empty($vacuna)) {
          $mensajeExito = "¡Solicitud de turno enviada con éxito! Nos pondremos en contacto a " . htmlspecialchars($email) . ".";
      } else {
          $error = "Por favor, completá todos los campos obligatorios.";
      }
  }
?>

<main>

    <!-- Mensajes de estado -->
    <?php if (!empty($mensajeExito)): ?>
        <div class="alerta-exito">
            ✅ <?= $mensajeExito ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alerta-error">
            ⚠️ <?= $error ?>
        </div>
    <?php endif; ?>

    <div class="contenedor-flex">
        <div class="panel-izquierdo">
            
            <div class="grilla-horarios">
                <h3>Seleccione Hora</h3>
                <button class="btn-hora" type="button">09:00</button>
                <button class="btn-hora" type="button">09:30</button>
                <button class="btn-hora" type="button">10:00</button>
            </div>

            <div class="tarjeta-calendario">
                <h3>Seleccione Fecha</h3>
                <input type="date" id="calendario-turno">
            </div>
        </div>    
    
        <section class="seccion-formulario">    
            <form method="POST" action="">
                <h2>Formulario de Solicitud</h2>

                <label>Nombre y Apellido del Paciente:</label><br>
                <input type="text" name="paciente" required placeholder="Ej: Juan Pérez"><br><br>

                <label>Número de DNI:</label><br>
                <input type="text" name="dni" required placeholder="Ej: 30123456"><br><br>

                <label>Correo Electrónico:</label><br>
                <input type="email" name="email" required placeholder="ejemplo@correo.com"><br><br>

                <label>Seleccione el Tipo de Vacuna:</label><br>
                <select name="vacuna" required>
                    <option value="">-- Seleccione una opción --</option>
                    <option value="antigripal">Antigripal Estacional</option>
                    <option value="covid">Refuerzo COVID-19</option>
                    <option value="calendario">Vacunas de Calendario Oficial</option>
                </select><br><br>

                <label>Indicaciones Médicas o Alergias (Opcional):</label><br>
                <textarea name="indicaciones" rows="4" cols="40" placeholder="Escriba aquí si posee alguna condición médica que debamos conocer..."></textarea><br><br>

                <input type="submit" value="Reservar Mi Turno">
            </form>
        </section>
    </div>

</main>

<?php require "footer.php"; ?>