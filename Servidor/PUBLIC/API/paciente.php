<?php
// API del paciente: recibe la petición del JS y responde en JSON.
// Las consultas a la base de datos están en APP/pacientes.php

session_start();
header("Content-Type: application/json");

require_once "../../APP/conexion.php";
require_once "../../APP/pacientes.php";

// Si no hay sesión de paciente, no dejamos seguir
if (!isset($_SESSION["id"]) || $_SESSION["tipo"] != "paciente") {
    echo json_encode(["ok" => false, "mensaje" => "No has iniciado sesión"]);
    exit;
}

$idPaciente = $_SESSION["id"];

// POST: el paciente pide una cita
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Leemos el JSON que manda el JS
    $datos = json_decode(file_get_contents("php://input"), true);

    // Comprobamos que el médico es suyo
    if (!comprobarMedicoPaciente($conexion, $idPaciente, $datos["medico"])) {
        echo json_encode(["ok" => false, "mensaje" => "Ese médico no es tuyo"]);
        exit;
    }

    // Guardamos la cita
    pedirCita($conexion, $idPaciente, $datos["medico"], $datos["fecha"], $datos["sintomas"]);
    echo json_encode(["ok" => true, "mensaje" => "Cita pedida correctamente"]);
    exit;
}

// GET: devolvemos todos los datos de la página
echo json_encode([
    "ok" => true,
    "paciente" => obtenerDatosPaciente($conexion, $idPaciente),
    "citas" => obtenerProximasCitas($conexion, $idPaciente),
    "medicacion" => obtenerMedicacion($conexion, $idPaciente),
    "consultas" => obtenerConsultasPasadas($conexion, $idPaciente),
    "medicos" => obtenerMedicos($conexion, $idPaciente)
]);