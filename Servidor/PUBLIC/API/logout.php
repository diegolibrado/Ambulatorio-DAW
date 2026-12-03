<?php
require_once "../../APP/respuestas.php";
require_once "../../APP/sesiones.php";

// Comprobamos que la petición se hace por POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responderError("Método no permitido", 405);
}

// Vaciamos $_SESSION, borramos la cookie y destruimos la sesión
cerrarSesionUsuario();

// Devolvemos la confirmación en JSON para que JS redirija a login.html
responderExito([
    "mensaje" => "Sesión cerrada correctamente"
]);
?>