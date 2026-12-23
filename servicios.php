<?php
  $tituloPagina = "Servicios";
  require "header.php";
?>


<main>
    <div class="contenedor-tarjetas">
        
        <div class="tarjeta">
            <img src="img/servicios/servicio.png" alt="Servicio Con la Comunidad">
            <div class="contenido">
                <h2>Servicio Con la Comunidad</h2>
                <p>¿Sabías que podés cambiar tu obra social? Enterate más mirando el siguiente video:</p> 
                <br>
                <a href="https://www.youtube.com/watch?v=8CjFtE7gtgA" target="_blank" class="boton-enlace">
                    Ver video en YouTube
                </a>
            </div>
        </div>

        <div class="tarjeta">
            <img src="img/servicios/obrasocial.png" alt="Obras Sociales">
            <div class="contenido">
                <h2>Obras Sociales</h2>
                <ul>
                    <li>Validación online de recetas</li>
                    <li>Reportes especiales</li>
                    <li>Vacunación</li>
                </ul>
            </div>
        </div>

        <div class="tarjeta">
            <img src="img/servicios/turno.png" alt="Turnos Online">
            <div class="contenido">
                <h2>Turnos Online</h2>
                <p>Solicitá tu turno para vacunación de forma rápida y sencilla desde nuestro sistema.</p>
                <br>
                <a href="turnos.php" class="boton-enlace">Solicitar Turno</a>
            </div>
        </div>		

    </div>
</main>

<?php require "footer.php"; ?>