<?php
require_once "../../APP/conexion.php";
require_once "../../APP/respuestas.php";
require_once "../../APP/sesiones.php";
require_once "../../APP/medicos.php";

// Solo aceptamos peticiones GET
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    responderError("Método no permitido", 405);
}

// Comprobamos sesión y que sea un médico
verificarSesion("medico");
$idMedico = (int) $_SESSION["id"];

// Pedimos los datos a las funciones de APP/medicos.php
$medico = obtenerDatosMedico($conexion, $idMedico);
$citasSemana = contarConsultasSemana($conexion, $idMedico);
$consultasHoy = obtenerConsultasHoy($conexion, $idMedico);

// Devolvemos la respuesta en JSON
responderExito([
    "medico" => $medico,
    "citasSemana" => $citasSemana,
    "consultasHoy" => $consultasHoy
]);
?>