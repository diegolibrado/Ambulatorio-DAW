<?php
// Arrancamos la sesión para saber quién está conectado
session_start();

// Decimos al navegador que siempre vamos a responder en formato JSON
header("Content-Type: application/json; charset=utf-8");

// Incluimos la conexión a la base de datos
require_once "../../APP/conexion.php";

// Comprobamos que haya alguien logueado y que sea un médico
if (!isset($_SESSION["id"]) || !isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "medico") {
    echo json_encode([
        "ok" => false,
        "mensaje" => "Tienes que iniciar sesión como médico."
    ]);
    exit;
}

$idMedico = (int) $_SESSION["id"];
$metodo = $_SERVER["REQUEST_METHOD"];

// ==========================================
// 1. PETICIÓN GET: CARGAR DATOS DE LA CONSULTA
// ==========================================
if ($metodo === "GET") {
    // Comprobamos que nos pasan un id numérico por la URL
    if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
        echo json_encode([
            "ok" => false,
            "mensaje" => "Falta el identificador de la consulta."
        ]);
        exit;
    }

    $idConsulta = (int) $_GET["id"];

    // Buscamos la consulta junto al nombre del médico y del paciente
    $sql = "SELECT
                c.id,
                c.id_medico,
                c.id_paciente,
                c.fecha,
                c.sintomatologia,
                c.estado,
                m.nombre_apellido AS medico,
                p.nombre_apellido AS paciente
            FROM consulta c
            INNER JOIN medico m ON c.id_medico = m.id
            INNER JOIN paciente p ON c.id_paciente = p.id
            WHERE c.id = :id_consulta";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([":id_consulta" => $idConsulta]);
    $consulta = $stmt->fetch(PDO::FETCH_ASSOC);

    // Si no existe esa consulta en la base de datos
    if (!$consulta) {
        echo json_encode([
            "ok" => false,
            "mensaje" => "La consulta no existe."
        ]);
        exit;
    }

    // Comprobamos que la consulta pertenezca al médico que está conectado
    if ((int) $consulta["id_medico"] !== $idMedico) {
        echo json_encode([
            "ok" => false,
            "mensaje" => "No tienes permiso para ver esta consulta."
        ]);
        exit;
    }

    // Buscamos los demás médicos para el desplegable de derivación
    $sqlMedicos = "SELECT id, nombre_apellido, especialidad
                   FROM medico
                   WHERE id != :id_medico
                   ORDER BY nombre_apellido";
    $stmtMedicos = $conexion->prepare($sqlMedicos);
    $stmtMedicos->execute([":id_medico" => $idMedico]);
    $especialistas = $stmtMedicos->fetchAll(PDO::FETCH_ASSOC);

    // Devolvemos los datos tal como los espera consulta.js
    echo json_encode([
        "ok" => true,
        "consulta" => [
            "id" => $consulta["id"],
            "medico" => $consulta["medico"],
            "paciente" => $consulta["paciente"],
            "fecha" => $consulta["fecha"],
            "sintomatologia" => $consulta["sintomatologia"],
            "estado" => $consulta["estado"]
        ],
        "especialistas" => $especialistas
    ]);
    exit;
}

// ==========================================
// 2. PETICIÓN POST: GUARDAR RESULTADO CONSULTA
// ==========================================
if ($metodo === "POST") {
    // Leemos el JSON que envía consulta.js
    $json = file_get_contents("php://input");
    $datos = json_decode($json, true);

    if (!is_array($datos)) {
        echo json_encode([
            "ok" => false,
            "mensaje" => "Los datos recibidos no son válidos."
        ]);
        exit;
    }

    $idConsulta = isset($datos["id_consulta"]) ? (int) $datos["id_consulta"] : 0;
    $sintomatologia = isset($datos["sintomatologia"]) ? trim($datos["sintomatologia"]) : "";
    $diagnostico = isset($datos["diagnostico"]) ? trim($datos["diagnostico"]) : "";
    $recetas = isset($datos["recetas"]) && is_array($datos["recetas"]) ? $datos["recetas"] : [];
    $derivacion = isset($datos["derivacion"]) && is_array($datos["derivacion"]) ? $datos["derivacion"] : null;

    if ($idConsulta <= 0) {
        echo json_encode([
            "ok" => false,
            "mensaje" => "Consulta no válida."
        ]);
        exit;
    }

    // El diagnóstico siempre es obligatorio
    if ($diagnostico === "") {
        echo json_encode([
            "ok" => false,
            "mensaje" => "El diagnóstico es obligatorio."
        ]);
        exit;
    }

    // Comprobamos que la consulta exista, sea de este médico y aún esté pendiente
    $sqlComprobar = "SELECT id, id_medico, id_paciente, estado
                     FROM consulta
                     WHERE id = :id_consulta";
    $stmtComprobar = $conexion->prepare($sqlComprobar);
    $stmtComprobar->execute([":id_consulta" => $idConsulta]);
    $consultaActual = $stmtComprobar->fetch(PDO::FETCH_ASSOC);

    if (!$consultaActual) {
        echo json_encode([
            "ok" => false,
            "mensaje" => "No se ha encontrado la consulta."
        ]);
        exit;
    }

    if ((int) $consultaActual["id_medico"] !== $idMedico) {
        echo json_encode([
            "ok" => false,
            "mensaje" => "No puedes registrar una consulta que no es tuya."
        ]);
        exit;
    }

    if ($consultaActual["estado"] === "realizada") {
        echo json_encode([
            "ok" => false,
            "mensaje" => "Esta consulta ya estaba registrada."
        ]);
        exit;
    }

    $idPaciente = (int) $consultaActual["id_paciente"];

    // Si hay derivación, comprobamos especialista y fecha máximo 3 meses desde hoy
    $idEspecialista = 0;
    $fechaDerivacion = "";
    $motivoDerivacion = "";

    if ($derivacion !== null) {
        $idEspecialista = isset($derivacion["id_medico"]) ? (int) $derivacion["id_medico"] : 0;
        $fechaDerivacion = isset($derivacion["fecha"]) ? trim($derivacion["fecha"]) : "";
        $motivoDerivacion = isset($derivacion["motivo"]) ? trim($derivacion["motivo"]) : "";

        if ($idEspecialista <= 0 || $fechaDerivacion === "") {
            echo json_encode([
                "ok" => false,
                "mensaje" => "Para derivar debes indicar el especialista y la fecha."
            ]);
            exit;
        }

        // Comprobamos que el médico especialista exista
        $sqlEsp = "SELECT id FROM medico WHERE id = :id_esp";
        $stmtEsp = $conexion->prepare($sqlEsp);
        $stmtEsp->execute([":id_esp" => $idEspecialista]);
        if (!$stmtEsp->fetch()) {
            echo json_encode([
                "ok" => false,
                "mensaje" => "El especialista elegido no existe."
            ]);
            exit;
        }

        // Validamos fecha: no pasada, no fin de semana y no más de 3 meses en el futuro
        $hoy = new DateTime("today");
        $fechaCita = DateTime::createFromFormat("Y-m-d", $fechaDerivacion);

        if (!$fechaCita || $fechaCita->format("Y-m-d") !== $fechaDerivacion) {
            echo json_encode([
                "ok" => false,
                "mensaje" => "La fecha de derivación no tiene un formato válido."
            ]);
            exit;
        }

        if ($fechaCita < $hoy) {
            echo json_encode([
                "ok" => false,
                "mensaje" => "La fecha de derivación no puede ser anterior a hoy."
            ]);
            exit;
        }

        $diaSemana = (int) $fechaCita->format("N"); // 6 = sábado, 7 = domingo
        if ($diaSemana === 6 || $diaSemana === 7) {
            echo json_encode([
                "ok" => false,
                "mensaje" => "Elige un día laborable para la derivación."
            ]);
            exit;
        }

        $limiteTresMeses = (clone $hoy)->modify("+3 months");
        if ($fechaCita > $limiteTresMeses) {
            echo json_encode([
                "ok" => false,
                "mensaje" => "No se puede derivar con más de 3 meses de antelación."
            ]);
            exit;
        }
    }

    // Validamos cada receta antes de guardar nada en la base de datos
    $recetasPreparadas = [];
    foreach ($recetas as $receta) {
        $nombreMed = isset($receta["nombre_medicamento"]) ? trim($receta["nombre_medicamento"]) : "";
        $cantidad = isset($receta["cantidad"]) ? trim($receta["cantidad"]) : "";
        $frecuencia = isset($receta["frecuencia"]) ? trim($receta["frecuencia"]) : "";
        $cronica = !empty($receta["cronica"]);
        $dias = $cronica ? 365 : (isset($receta["dias"]) ? (int) $receta["dias"] : 0);

        if ($nombreMed === "" || $cantidad === "" || $frecuencia === "") {
            echo json_encode([
                "ok" => false,
                "mensaje" => "Hay algún medicamento con datos incompletos."
            ]);
            exit;
        }

        if (mb_strlen($cantidad) >= 100 || mb_strlen($frecuencia) >= 100) {
            echo json_encode([
                "ok" => false,
                "mensaje" => "La cantidad y la frecuencia deben tener menos de 100 caracteres."
            ]);
            exit;
        }

        if ($dias <= 0) {
            echo json_encode([
                "ok" => false,
                "mensaje" => "El número de días debe ser un número positivo."
            ]);
            exit;
        }

        // Comprobamos que el medicamento exista en la tabla medicamento
        $sqlMed = "SELECT nombre FROM medicamento WHERE nombre = :nombre";
        $stmtMed = $conexion->prepare($sqlMed);
        $stmtMed->execute([":nombre" => $nombreMed]);
        if (!$stmtMed->fetch()) {
            echo json_encode([
                "ok" => false,
                "mensaje" => "El medicamento '$nombreMed' no existe en el catálogo."
            ]);
            exit;
        }

        // Calculamos fecha de inicio (hoy) y fecha de fin del tratamiento
        $fechaInicioObj = new DateTime("today");
        $fechaFinObj = (clone $fechaInicioObj)->modify("+" . ($dias - 1) . " days");

        $recetasPreparadas[] = [
            "nombre_medicamento" => $nombreMed,
            "cantidad" => $cantidad,
            "frecuencia" => $frecuencia,
            "dias" => $dias,
            "cronica" => $cronica ? 1 : 0,
            "fecha_inicio" => $fechaInicioObj->format("Y-m-d"),
            "fecha_fin" => $fechaFinObj->format("Y-m-d")
        ];
    }

    // Iniciamos una transacción: o se guarda todo bien o se revierte todo
    try {
        $conexion->beginTransaction();

        // 1. Actualizamos síntomas, diagnóstico y marcamos la consulta como realizada
        $sqlUpdate = "UPDATE consulta
                      SET sintomatologia = :sintomatologia,
                          diagnostico = :diagnostico,
                          estado = 'realizada'
                      WHERE id = :id_consulta";
        $stmtUpdate = $conexion->prepare($sqlUpdate);
        $stmtUpdate->execute([
            ":sintomatologia" => $sintomatologia,
            ":diagnostico" => $diagnostico,
            ":id_consulta" => $idConsulta
        ]);

        // 2. Guardamos las recetas si el médico añadió alguna
        if (count($recetasPreparadas) > 0) {
            $sqlReceta = "INSERT INTO receta
                          (id_consulta, nombre_medicamento, cantidad, frecuencia, dias, cronica, fecha_inicio, fecha_fin)
                          VALUES
                          (:id_consulta, :nombre_medicamento, :cantidad, :frecuencia, :dias, :cronica, :fecha_inicio, :fecha_fin)";
            $stmtReceta = $conexion->prepare($sqlReceta);

            foreach ($recetasPreparadas as $r) {
                $stmtReceta->execute([
                    ":id_consulta" => $idConsulta,
                    ":nombre_medicamento" => $r["nombre_medicamento"],
                    ":cantidad" => $r["cantidad"],
                    ":frecuencia" => $r["frecuencia"],
                    ":dias" => $r["dias"],
                    ":cronica" => $r["cronica"],
                    ":fecha_inicio" => $r["fecha_inicio"],
                    ":fecha_fin" => $r["fecha_fin"]
                ]);
            }
        }

        // 3. Si hay derivación, asignamos el médico al paciente si no lo tenía y creamos la cita pendiente
        if ($derivacion !== null) {
            $sqlRelacion = "INSERT IGNORE INTO paciente_medico (id_paciente, id_medico)
                            VALUES (:id_paciente, :id_medico)";
            $stmtRelacion = $conexion->prepare($sqlRelacion);
            $stmtRelacion->execute([
                ":id_paciente" => $idPaciente,
                ":id_medico" => $idEspecialista
            ]);

            $sqlNuevaCita = "INSERT INTO consulta
                             (id_medico, id_paciente, fecha, sintomatologia, diagnostico, estado)
                             VALUES
                             (:id_medico, :id_paciente, :fecha, :sintomatologia, NULL, 'pendiente')";
            $stmtNuevaCita = $conexion->prepare($sqlNuevaCita);
            $stmtNuevaCita->execute([
                ":id_medico" => $idEspecialista,
                ":id_paciente" => $idPaciente,
                ":fecha" => $fechaDerivacion,
                ":sintomatologia" => $motivoDerivacion
            ]);
        }

        $conexion->commit();

        echo json_encode([
            "ok" => true,
            "mensaje" => "Consulta registrada correctamente."
        ]);
    } catch (Exception $e) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }

        echo json_encode([
            "ok" => false,
            "mensaje" => "Error al guardar la consulta en la base de datos."
        ]);
    }
    exit;
}

// Cualquier otro método HTTP distinto de GET o POST
echo json_encode([
    "ok" => false,
    "mensaje" => "Método no permitido."
]);