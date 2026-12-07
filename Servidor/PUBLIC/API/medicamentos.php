<?php

// API para gestionar las peticiones relacionadas con medicamentos y recetas

session_start();
header("Content-Type: application/json; charset=utf-8");

// Incluimos la conscion y las funciones de medicamentos.php
require_once "../../APP/conexion.php";
require_once "../../APP/medicamentos.php";

// NO se puede acceder sin haber iniciado sesion
if (!isset($_SESSION["id"]) || !isset($_SESSION["tipo"])) {
    echo json_encode([
        "ok" => false,
        "mensaje" => "Debes iniciar sesion para poder acceder a esta informacion"
    ]);
    exit;
}

// Guardamos los datos del usuario conectado
$idUsuario = $_SESSION["id"];
$tipoUsuario = $_SESSION["tipo"];
$metodo = $_SERVER["REQUEST_METHOD"];

try {
    // PETICIONES GET
    if ($metodo === "GET") {
        // Se piden las recetas de una consulta concreta
        if (isset($_GET["id_consulta"])) {
            $idConsulta = filter_var($_GET["id_consulta"], FILTER_VALIDATE_INT);

            if ($idConsulta == false || $idConsulta <= 0) {
                echo json_encode([
                    "ok" => false,
                    "mensaje" => "El identificador de consulta no es valido."
                ]);
                exit;
            }

            // Comprobamos los permisos para que solo pueda ver las recetas las personas que puedan
            if (!puedeVerRecetasConsulta($conexion, $idConsulta, $idUsuario, $tipoUsuario)) {
                echo json_encode([
                    "ok" => false,
                    "mensaje" => "No tienes permiso para ver las recetas de esta consulta."
                ]);
                exit;
            }

            $recetas = obtenerRecetasDeConsulta($conexion, $idConsulta);

            echo json_encode([
                "ok" => true,
                "recetas" => $recetas
            ]);
            exit;
        }

        // Se pide la medicacion activa del paciente actual
        if (isset($_GET["activos"]) && $_GET["activos"] == 1) {
            // Solo un paciente puede consultar su propia medicacion activa
            if ($tipoUsuario !== "paciente") {
                echo json_encode([
                    "ok" => false,
                    "mensaje" => "Solo los pacientes pueden consultar su medicacion activa"
                ]);
                exit;
            }

            $medicacionActiva = obtenerMedicacionActivaPaciente($conexion, $idUsuario);

            echo json_encode([
                "ok" => true,
                "medicacion_activa" => $medicacionActiva
            ]);
            exit;
        }

        // Por defecto: se devuelve el catalogo completo de medicamentos disponibles.
        $catalogo = obtenerCatalogoMedicamentos($conexion);

        echo json_encode([
            "ok" => true,
            "medicamentos" => $catalogo
        ]);
        exit;
    }

    // PETICIONES POST
    if ($metodo === "POST") {
        // Solo un medico puede validar o recetar medicacion
        if ($tipoUsuario !== "medico") {
            echo json_encode([
                "ok" => false,
                "mensaje" => "Solo los medicos pueden validar o recetar medicamentos"
            ]);
            exit;
        }

        // Leemos el JSON enviado en la peticion
        $json = file_get_contents("php://input");
        $datos = json_decode($json, true);

        if (!is_array($datos)) {
            echo json_encode([
                "ok" => false,
                "mensaje" => "No se han recibido datos JSON validos."
            ]);
            exit;
        }

        // Si el JSON trae un array bajo la clave recetas, validamos la lista entera, en cambio si trae una receta suelta, validamos unicamente esa receta
        if (isset($datos["recetas"])) {
            $resultado = validarListaRecetas($conexion, $datos["recetas"]);
        } else {
            $resultado = validarReceta($conexion, $datos);
        }

        if ($resultado["ok"] ==  false) {
            echo json_encode($resultado);
            exit;
        }

        // Si pasa todas las validaciones llegamos aqui y respondemos un true
        echo json_encode([
            "ok" => true,
            "mensaje" => "Datos de medicación validos.",
            "datos" => isset($resultado["recetas"]) ? $resultado["recetas"] : $resultado["receta"]
        ]);
        exit;
    }
} catch (PDOException $e) {
    // Si ocurre cualquier fallo, devolvemos el JSON
    echo json_encode([
        "ok" => false,
        "mensaje" => "Error interno al acceder a los medicamentos."
    ]);
}

