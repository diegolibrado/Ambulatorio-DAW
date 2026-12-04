<?php
session_start();

header("Content-Type: application/json; charset=utf-8");

require_once "../../APP/conexion.php";

// Comprobamos que haya sesión iniciada y un tipo de usuario válido
if (!isset($_SESSION["id"]) || !isset($_SESSION["tipo"])) {
    echo json_encode([
        "ok" => false,
        "mensaje" => "Tienes que iniciar sesión."
    ]);
    exit;
}

$idUsuario = (int) $_SESSION["id"];
$tipoUsuario = $_SESSION["tipo"];

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    echo json_encode([
        "ok" => false,
        "mensaje" => "Método no permitido."
    ]);
    exit;
}

// Filtros opcionales por query string
$fecha = isset($_GET["fecha"]) ? trim($_GET["fecha"]) : "";
$estado = isset($_GET["estado"]) ? trim($_GET["estado"]) : "";
$idPacienteFiltro = isset($_GET["id_paciente"]) && is_numeric($_GET["id_paciente"]) ? (int) $_GET["id_paciente"] : 0;

try {
    if ($tipoUsuario === "medico") {
        $sql = "SELECT
                    c.id,
                    c.id_medico,
                    c.id_paciente,
                    c.fecha,
                    c.sintomatologia,
                    c.diagnostico,
                    c.estado,
                    p.nombre_apellido AS paciente,
                    m.nombre_apellido AS medico,
                    m.especialidad
                FROM consulta c
                INNER JOIN paciente p ON c.id_paciente = p.id
                INNER JOIN medico m ON c.id_medico = m.id
                WHERE c.id_medico = :id_medico";

        $params = [":id_medico" => $idUsuario];

        if ($fecha !== "") {
            $sql .= " AND c.fecha = :fecha";
            $params[":fecha"] = $fecha;
        }

        if ($estado === "pendiente" || $estado === "realizada") {
            $sql .= " AND c.estado = :estado";
            $params[":estado"] = $estado;
        }

        if ($idPacienteFiltro > 0) {
            $sql .= " AND c.id_paciente = :id_paciente";
            $params[":id_paciente"] = $idPacienteFiltro;
        }

        $sql .= " ORDER BY c.fecha DESC, c.id DESC";

        $stmt = $conexion->prepare($sql);
        $stmt->execute($params);
        $consultas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "ok" => true,
            "consultas" => $consultas
        ]);
        exit;
    }

    if ($tipoUsuario === "paciente") {
        $sql = "SELECT
                    c.id,
                    c.id_medico,
                    c.id_paciente,
                    c.fecha,
                    c.sintomatologia,
                    c.diagnostico,
                    c.estado,
                    m.nombre_apellido AS medico,
                    m.especialidad,
                    p.nombre_apellido AS paciente
                FROM consulta c
                INNER JOIN medico m ON c.id_medico = m.id
                INNER JOIN paciente p ON c.id_paciente = p.id
                WHERE c.id_paciente = :id_paciente";

        $params = [":id_paciente" => $idUsuario];

        if ($fecha !== "") {
            $sql .= " AND c.fecha = :fecha";
            $params[":fecha"] = $fecha;
        }

        if ($estado === "pendiente" || $estado === "realizada") {
            $sql .= " AND c.estado = :estado";
            $params[":estado"] = $estado;
        }

        $sql .= " ORDER BY c.fecha DESC, c.id DESC";

        $stmt = $conexion->prepare($sql);
        $stmt->execute($params);
        $consultas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "ok" => true,
            "consultas" => $consultas
        ]);
        exit;
    }

    echo json_encode([
        "ok" => false,
        "mensaje" => "Tipo de usuario no válido."
    ]);
} catch (Exception $e) {
    echo json_encode([
        "ok" => false,
        "mensaje" => "Error al obtener las consultas."
    ]);
}