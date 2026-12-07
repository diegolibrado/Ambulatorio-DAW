<?php
// API de consulta: recibe las peticiones del JS y responde en JSON.
// Las consultas a la base de datos y validaciones están en APP/.

// Cargamos los archivos necesarios
require_once "../../APP/conexion.php";
require_once "../../APP/respuestas.php";
require_once "../../APP/sesiones.php";
require_once "../../APP/consultas.php";
require_once "../../APP/medicamentos.php";

// Comprobamos que hay sesión iniciada y que es un médico
verificarSesion("medico");
$idMedico = (int) $_SESSION["id"];

try {
    // PETICIÓN GET: cargar datos de la consulta, recetas guardadas y especialistas
    if ($_SERVER["REQUEST_METHOD"] == "GET") {

        // Comprobamos que llega el id de la consulta por URL
        if (!isset($_GET["id"]) || trim($_GET["id"]) == "") {
            responderError("Falta el id de la consulta", 400);
        }

        $idConsulta = filter_var($_GET["id"], FILTER_VALIDATE_INT);
        if ($idConsulta === false || $idConsulta <= 0) {
            responderError("El id de la consulta no es válido", 400);
        }

        // Buscamos la consulta
        $consulta = obtenerConsultaPorId($conexion, $idConsulta);
        if (!$consulta) {
            responderError("La consulta no existe", 404);
        }

        // Comprobamos que la consulta pertenece al médico conectado
        if (!consultaPerteneceAMedico($conexion, $idConsulta, $idMedico)) {
            responderError("Esta consulta no es tuya", 403);
        }

        // Obtenemos los especialistas para el desplegable y las recetas ya guardadas
        $especialistas = obtenerEspecialistas($conexion, $idMedico);
        $recetas = obtenerRecetasDeConsulta($conexion, $idConsulta);

        // Devolvemos la respuesta en JSON
        responderExito([
            "consulta" => $consulta,
            "especialistas" => $especialistas,
            "recetas" => $recetas
        ]);
    }

    // PETICIÓN POST: registrar o actualizar síntomas, diagnóstico, recetas y derivación
    if ($_SERVER["REQUEST_METHOD"] == "POST") {

        // Leemos el JSON que envía consulta.js
        $datos = json_decode(file_get_contents("php://input"), true);
        if (!is_array($datos)) {
            responderError("Datos no válidos", 400);
        }

        // Sacamos los campos que llegan en el JSON
        $idConsulta = 0;
        if (isset($datos["id_consulta"])) {
            $idConsulta = (int) $datos["id_consulta"];
        }

        $sintomatologia = "";
        if (isset($datos["sintomatologia"])) {
            $sintomatologia = trim($datos["sintomatologia"]);
        }

        $diagnostico = "";
        if (isset($datos["diagnostico"])) {
            $diagnostico = trim($datos["diagnostico"]);
        }

        $recetasRecibidas = [];
        if (isset($datos["recetas"])) {
            $recetasRecibidas = $datos["recetas"];
        }

        $derivacionRecibida = null;
        if (isset($datos["derivacion"])) {
            $derivacionRecibida = $datos["derivacion"];
        }

        // Comprobamos id y diagnóstico obligatorio
        if ($idConsulta <= 0) {
            responderError("Falta el id de la consulta", 400);
        }

        if ($diagnostico == "") {
            responderError("El diagnóstico es obligatorio", 400);
        }

        // Buscamos la consulta en la base de datos
        $consulta = obtenerConsultaPorId($conexion, $idConsulta);
        if (!$consulta) {
            responderError("La consulta no existe", 404);
        }

        // Comprobamos que la consulta pertenece al médico conectado
        if (!consultaPerteneceAMedico($conexion, $idConsulta, $idMedico)) {
            responderError("No tienes permiso para registrar esta consulta", 403);
        }

        // Comprobamos que la consulta es de hoy (se puede editar mientras sea el día de hoy)
        $hoy = date("Y-m-d");
        if ($consulta["fecha"] != $hoy) {
            responderError("Solo se pueden registrar o modificar consultas de hoy", 400);
        }

        // Validamos la lista de medicamentos con la función de APP/medicamentos.php
        $validacionRecetas = validarListaRecetas($conexion, $recetasRecibidas);
        if ($validacionRecetas["ok"] == false) {
            responderError($validacionRecetas["mensaje"], 400);
        }

        // Validamos la derivación si viene rellena con la función de APP/consultas.php
        $validacionDerivacion = validarDerivacion($conexion, $derivacionRecibida, $idMedico);
        if ($validacionDerivacion["ok"] == false) {
            responderError($validacionDerivacion["mensaje"], 400);
        }

        // Iniciamos transacción para que todo se guarde completo o no se guarde nada
        $conexion->beginTransaction();

        // Guardamos el resultado de la consulta
        registrarResultadoConsulta($conexion, $idConsulta, $sintomatologia, $diagnostico);

        // Borramos las recetas anteriores de esta consulta y guardamos la lista actual
        eliminarRecetasConsulta($conexion, $idConsulta);
        if (count($validacionRecetas["recetas"]) > 0) {
            guardarRecetasConsulta($conexion, $idConsulta, $validacionRecetas["recetas"], $hoy);
        }

        // Si hay derivación, asignamos el especialista y creamos la cita
        if ($validacionDerivacion["derivacion"] !== null) {
            $derivacion = $validacionDerivacion["derivacion"];
            $idPaciente = (int) $consulta["id_paciente"];

            asignarEspecialistaAPaciente($conexion, $idPaciente, $derivacion["id_medico"]);
            crearCitaDerivacion(
                $conexion,
                $idPaciente,
                $derivacion["id_medico"],
                $derivacion["fecha"],
                $derivacion["motivo"]
            );
        }

        // Confirmamos todos los cambios en la base de datos
        $conexion->commit();

        // Adaptamos el mensaje según si era la primera vez o una actualización
        $mensaje = "Consulta registrada correctamente";
        if ($consulta["estado"] == "realizada") {
            $mensaje = "Consulta actualizada correctamente";
        }

        responderExito([
            "mensaje" => $mensaje
        ]);
    }

    // Si llega otro método HTTP distinto de GET o POST
    responderError("Método no permitido", 405);

} catch (PDOException $e) {
    // Si falló algo en mitad del guardado, deshacemos los cambios
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    responderError("Error en la base de datos", 500);
}