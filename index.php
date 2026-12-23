<?php
  $tituloPagina = "Farmacia del Cruce - Inicio";
  require "header.php";

  // Datos de Farmacias de Turno
  $farmaciasTurno = [
      ['nombre' => 'Farmacia del Cruce', 'direccion' => 'Av. Bustillo Km 5', 'telefono' => '294 440-0000', 'horario' => '24 hs (De Turno Hoy)'],
      ['nombre' => 'Farmacia Centro',     'direccion' => 'Mitre 450',         'telefono' => '294 442-1122', 'horario' => '08:30 a 20:30 hs'],
      ['nombre' => 'Farmacia del Lago',   'direccion' => 'Moreno 120',        'telefono' => '294 443-3344', 'horario' => '09:00 a 21:00 hs']
  ];

  // Lógica de respuesta del Chatbot con condicionales
  $mensajeConsulta = isset($_POST['consulta_bot']) ? trim($_POST['consulta_bot']) : '';
  $respuestaBot = '';

  if ($mensajeConsulta !== '') {
      $consultaMinuscula = mb_strtolower($mensajeConsulta);

      if (stristr($consultaMinuscula, 'ubicacion') !== false || stristr($consultaMinuscula, 'direccion') !== false || stristr($consultaMinuscula, 'donde') !== false || stristr($consultaMinuscula, 'contacto') !== false) {
          $respuestaBot = "📍 <strong>Ubicación y Contacto:</strong><br>Estamos en San Carlos de Bariloche, Río Negro.<br>Atención al cliente: <strong>(294) 440-0000</strong>.";
      
      } elseif (stristr($consultaMinuscula, 'pago') !== false || stristr($consultaMinuscula, 'tarjeta') !== false || stristr($consultaMinuscula, 'mercado') !== false || stristr($consultaMinuscula, 'efectivo') !== false) {
          $respuestaBot = "💳 <strong>Medios de Pago Aceptados:</strong><br>• Efectivo (Pesos Argentinos)<br>• Débito / Crédito (Visa, Mastercard)<br>• Mercado Pago / MODO / Cuenta DNI";
      
      } elseif (stristr($consultaMinuscula, 'obra social') !== false || stristr($consultaMinuscula, 'prepaga') !== false || stristr($consultaMinuscula, 'pami') !== false || stristr($consultaMinuscula, 'cobertura') !== false) {
          $respuestaBot = "🏥 <strong>Obras Sociales y Prepagas Aceptadas:</strong><br>PAMI, IAPOS, OSECAC, OSDE, Swiss Medical, Galeno, Medifé y Unión Personal.";
      
      } elseif (stristr($consultaMinuscula, 'horario') !== false || stristr($consultaMinuscula, 'turno') !== false || stristr($consultaMinuscula, 'abierto') !== false) {
          $respuestaBot = "🕒 Hoy estamos de guardia <strong>24 hs</strong> en Av. Bustillo Km 5. Podés consultar el cronograma completo de turno en la tabla de la derecha.";
      
            
      } else {
          $respuestaBot = "Gracias por tu consulta. Podés preguntarme sobre: <strong>ubicación, medios de pago, obras sociales, horarios </strong>.";
      }
  }
?>

<section class="banner-modulo">
    <div class="contenedor-banner-modulo">
        <img src="img/cruz-logo.png" alt="Logo Farmacia del Cruce" class="logo-modulo">
        <div class="texto-banner-modulo">
            <h1>Bienvenidos a Farmacia del Cruce</h1>
            <p>Comprometidos con la salud y el bienestar de San Carlos de Bariloche.</p>
        </div>
    </div>
</section>

<main class="contenedor-principal">

    <div class="contenedor-dos-columnas">

        <!-- COLUMNA IZQUIERDA: CHATBOT -->
        <div class="columna-formulario">
            <div class="chatbot-cabecera">
                <span class="chatbot-avatar">🤖</span>
                <div>
                    <h3 class="chatbot-titulo">Asistente Virtual</h3>
                    <small class="chatbot-estado">● En línea</small>
                </div>
            </div>

            <div class="chatbot-globo">
                <?php if ($respuestaBot !== ''): ?>
                    <p><?= $respuestaBot ?></p>
                <?php else: ?>
                    <p>¡Hola! ¿En qué puedo ayudarte? Escribí tu pregunta (ej: <em>dirección, medios de pago, obras sociales, horarios</em>).</p>
                <?php endif; ?>
            </div>

            <form method="POST" action="" class="chatbot-form">
                <input type="text" name="consulta_bot" class="chatbot-input" placeholder="Escribí tu consulta acá..." required autocomplete="off">
                <input type="submit" value="Enviar" class="btn-card">
            </form>
        </div>

        <!-- COLUMNA DERECHA: FARMACIAS DE TURNO -->
        <div class="columna-tabla">
            <div class="encabezado-tabla">
                <h2>FARMACIA DEL CRUCE</h2>
                <h3>Cronograma de Farmacias de Turno</h3>
                <p>San Carlos de Bariloche | Actualizado: <?= date('d/m/Y') ?></p>
                <div class="linea-decorativa"></div>
            </div>

            <table class="colapsado tabla-compras">
                <thead>
                    <tr>
                        <th>Farmacia</th>
                        <th>Dirección</th>
                        <th>Teléfono</th>
                        <th class="texto-centro">Horario / Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($farmaciasTurno as $farma): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($farma['nombre']) ?></strong></td>
                            <td><?= htmlspecialchars($farma['direccion']) ?></td>
                            <td><?= htmlspecialchars($farma['telefono']) ?></td>
                            <td class="texto-centro">
                                <?php if (stristr($farma['horario'], '24 hs') !== false): ?>
                                    <span class="estado-orden estado-entregado"><?= htmlspecialchars($farma['horario']) ?></span>
                                <?php else: ?>
                                    <span class="estado-orden estado-en-tránsito"><?= htmlspecialchars($farma['horario']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>

</main>

<?php require "footer.php"; ?>