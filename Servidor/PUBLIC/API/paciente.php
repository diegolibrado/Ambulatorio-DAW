<?php
// API del paciente: recibe la petición del JS y responde en JSON.
// Las consultas a la base de datos están en APP/pacientes.php y APP/medicamentos.php

// (1) Ficheros que necesitamos
require_once "../../APP/conexion.php";
require_once "../../APP/respuestas.php";
require_once "../../APP/sesiones.php";
require_once "../../APP/pacientes.php";
require_once "../../APP/medicamentos.php";

// (2) Si no hay sesión de paciente, verificarSesion responde con error y para
verificarSesion("paciente");

$idPaciente = $_SESSION["id"];

// (3) Si falla algo de la base de datos, saltamos al catch
try {

    // POST: el paciente pide una cita
    if ($_SERVER["REQUEST_METHOD"] == "POST") {

        // (4) Leemos el JSON que manda el JS
        $datos = json_decode(file_get_contents("php://input"), true);
        if (!is_array($datos)) {
            responderError("Datos no válidos", 400);
        }

        // Cogemos cada campo solo si existe, para que no salgan avisos
        $idMedico = 0;
        if (isset($datos["medico"])) {
            $idMedico = (int) $datos["medico"];
        }
        $fecha = "";
        if (isset($datos["fecha"])) {
            $fecha = trim($datos["fecha"]);
        }
        $sintomas = "";
        if (isset($datos["sintomas"])) {
            $sintomas = trim($datos["sintomas"]);
        }

        if ($idMedico <= 0) {
            responderError("Elige un médico", 400);
        }

        // (5) Comprobamos la fecha también en el servidor
        $errorFecha = validarFechaCita($fecha);
        if ($errorFecha != "") {
            responderError($errorFecha, 400);
        }

        // (6) Comprobamos que el médico es suyo
        if (!comprobarMedicoPaciente($conexion, $idPaciente, $idMedico)) {
            responderError("Ese médico no es tuyo", 403);
        }

        // (7) Guardamos la cita y devolvemos su id
        $idCita = pedirCita($conexion, $idPaciente, $idMedico, $fecha, $sintomas);
        responderExito([
            "mensaje" => "Cita pedida correctamente",
            "id" => $idCita
        ]);
    }

    // (8) GET: devolvemos todos los datos de la página
    if ($_SERVER["REQUEST_METHOD"] == "GET") {

        // (9) A cada consulta pasada le añadimos sus recetas
        $consultas = obtenerConsultasPasadas($conexion, $idPaciente);
        for ($i = 0; $i < count($consultas); $i++) {
            $consultas[$i]["recetas"] = obtenerRecetasDeConsulta($conexion, $consultas[$i]["id"]);
        }

        // (10) Respondemos con todo
        responderExito([
            "paciente" => obtenerDatosPaciente($conexion, $idPaciente),
            "citas" => obtenerProximasCitas($conexion, $idPaciente),
            "medicacion" => obtenerMedicacionActivaPaciente($conexion, $idPaciente),
            "consultas" => $consultas,
            "medicos" => obtenerMedicos($conexion, $idPaciente)
        ]);
    }

    // (11) Cualquier otro método no está permitido
    responderError("Método no permitido", 405);

} catch (PDOException $e) {
    responderError("Error en la base de datos", 500);
}