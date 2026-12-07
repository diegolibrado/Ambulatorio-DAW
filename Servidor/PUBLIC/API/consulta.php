<?php

session_start();
header("Content-Type: application/json");

// Incluimos los archivos de APP
require_once "../../APP/conexion.php";
require_once "../../APP/respuestas.php";
require_once "../../APP/sesiones.php";
require_once "../../APP/consultas.php";
require_once "../../APP/medicamentos.php";
require_once "../../APP/medicos.php";

try {
    // Comprobamos sesión y que sea médico
    if (!isset($_SESSION["id"]) || $_SESSION["tipo"] != "medico") {
        echo json_encode(["ok" => false, "mensaje" => "Sin permiso"]);
        exit;
    }

    $idMedico = $_SESSION["id"];

    // GET: cargar datos de la consulta y lista de médicos para derivar
    if ($_SERVER["REQUEST_METHOD"] == "GET") {
        if (!isset($_GET["id"]) || $_GET["id"] == "") {
            echo json_encode(["ok" => false, "mensaje" => "Falta el id de consulta"]);
            exit;
        }

        $idConsulta = $_GET["id"];

        // Buscamos la consulta con nombres de médico y paciente
        $sql = "SELECT c.*, m.nombre_apellido AS nombre_medico, p.nombre_apellido AS nombre_paciente
                FROM consulta c
                JOIN medico m ON c.id_medico = m.id
                JOIN paciente p ON c.id_paciente = p.id
                WHERE c.id = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([":id" => $idConsulta]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            echo json_encode(["ok" => false, "mensaje" => "Consulta no encontrada"]);
            exit;
        }

        if ($fila["id_medico"] != $idMedico) {
            echo json_encode(["ok" => false, "mensaje" => "Esta consulta no es tuya"]);
            exit;
        }

        // Otros médicos para derivar
        $stmtMed = $conexion->prepare("SELECT id, nombre_apellido, especialidad FROM medico WHERE id != :id");
        $stmtMed->execute([":id" => $idMedico]);
        $especialistas = $stmtMed->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "ok" => true,
            "consulta" => [
                "id" => $fila["id"],
                "medico" => $fila["nombre_medico"],
                "paciente" => $fila["nombre_paciente"],
                "fecha" => $fila["fecha"],
                "sintomatologia" => $fila["sintomatologia"],
                "diagnostico" => $fila["diagnostico"],
                "estado" => $fila["estado"]
            ],
            "especialistas" => $especialistas
        ]);
        exit;
    }

    // POST: guardar síntomas, diagnóstico, recetas y derivación
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $datos = json_decode(file_get_contents("php://input"), true);

        $idConsulta = trim($datos["id_consulta"] ?? "");
        $sintomatologia = trim($datos["sintomatologia"] ?? "");
        $diagnostico = trim($datos["diagnostico"] ?? "");
        $recetas = $datos["recetas"] ?? [];
        $derivacion = $datos["derivacion"] ?? null;

        if ($idConsulta == "") {
            echo json_encode(["ok" => false, "mensaje" => "Falta el id de consulta"]);
            exit;
        }

        if ($diagnostico == "") {
            echo json_encode(["ok" => false, "mensaje" => "El diagnóstico es obligatorio"]);
            exit;
        }

        // Comprobamos la consulta
        $stmt = $conexion->prepare("SELECT * FROM consulta WHERE id = :id");
        $stmt->execute([":id" => $idConsulta]);
        $consulta = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$consulta) {
            echo json_encode(["ok" => false, "mensaje" => "La consulta no existe"]);
            exit;
        }

        if ($consulta["id_medico"] != $idMedico) {
            echo json_encode(["ok" => false, "mensaje" => "No puedes modificar esta consulta"]);
            exit;
        }

        if ($consulta["estado"] == "realizada") {
            echo json_encode(["ok" => false, "mensaje" => "La consulta ya está realizada"]);
            exit;
        }

        // Actualizamos consulta a realizada
        $sqlUp = "UPDATE consulta SET sintomatologia = :sint, diagnostico = :diag, estado = 'realizada' WHERE id = :id";
        $stmtUp = $conexion->prepare($sqlUp);
        $stmtUp->execute([
            ":sint" => $sintomatologia,
            ":diag" => $diagnostico,
            ":id" => $idConsulta
        ]);

        $hoy = date("Y-m-d");

        // Guardamos recetas si hay
        if (is_array($recetas)) {
            foreach ($recetas as $r) {
                $cronica = !empty($r["cronica"]) ? 1 : 0;
                $dias = ($cronica == 1) ? 365 : intval($r["dias"]);
                $fechaFin = date("Y-m-d", strtotime($hoy . " + " . $dias . " days"));

                $sqlRec = "INSERT INTO receta (id_consulta, nombre_medicamento, cantidad, frecuencia, dias, cronica, fecha_inicio, fecha_fin)
                           VALUES (:id_consulta, :med, :cant, :frec, :dias, :cronica, :inicio, :fin)";
                $stmtRec = $conexion->prepare($sqlRec);
                $stmtRec->execute([
                    ":id_consulta" => $idConsulta,
                    ":med" => trim($r["nombre_medicamento"]),
                    ":cant" => trim($r["cantidad"]),
                    ":frec" => trim($r["frecuencia"]),
                    ":dias" => $dias,
                    ":cronica" => $cronica,
                    ":inicio" => $hoy,
                    ":fin" => $fechaFin
                ]);
            }
        }

        // Guardamos derivación si hay
        if ($derivacion != null && !empty($derivacion["id_medico"]) && !empty($derivacion["fecha"])) {
            $idEsp = $derivacion["id_medico"];
            $fechaEsp = $derivacion["fecha"];
            $motivo = trim($derivacion["motivo"] ?? "");
            $idPaciente = $consulta["id_paciente"];

            // Asignamos especialista al paciente si no lo tenía
            $stmtRel = $conexion->prepare("SELECT * FROM paciente_medico WHERE id_paciente = :p AND id_medico = :m");
            $stmtRel->execute([":p" => $idPaciente, ":m" => $idEsp]);
            if (!$stmtRel->fetch()) {
                $stmtInsRel = $conexion->prepare("INSERT INTO paciente_medico (id_paciente, id_medico) VALUES (:p, :m)");
                $stmtInsRel->execute([":p" => $idPaciente, ":m" => $idEsp]);
            }

            // Creamos la nueva cita
            $sqlCita = "INSERT INTO consulta (id_medico, id_paciente, fecha, sintomatologia, diagnostico, estado)
                        VALUES (:m, :p, :fecha, :sint, NULL, 'pendiente')";
            $stmtCita = $conexion->prepare($sqlCita);
            $stmtCita->execute([
                ":m" => $idEsp,
                ":p" => $idPaciente,
                ":fecha" => $fechaEsp,
                ":sint" => $motivo
            ]);
        }

        echo json_encode(["ok" => true, "mensaje" => "Consulta registrada correctamente"]);
        exit;
    }

    echo json_encode(["ok" => false, "mensaje" => "Método no permitido"]);

} catch (Exception $e) {
    echo json_encode(["ok" => false, "mensaje" => "Error: " . $e->getMessage()]);
}