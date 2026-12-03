<?php

session_start();
header("Content-Type: application/json");

require_once "../../APP/conexion.php";

// Si no ha hecho login como paciente, no le dejamos pasar
if (!isset($_SESSION["id"]) || $_SESSION["tipo"] != "paciente") {
    echo json_encode([
        "ok" => false,
        "mensaje" => "No has iniciado sesión"
    ]);
    exit;
}

// Cogemos el id del paciente que guardó el login
$id = $_SESSION["id"];

// ===== PEDIR CITA: si el JS nos manda datos (POST), guardamos la cita =====
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Recogemos los datos que manda paciente.js en formato JSON
    $json = file_get_contents("php://input");
    $datos = json_decode($json, true);

    $id_medico = $datos["medico"];
    $fecha = $datos["fecha"];
    $sintomas = trim($datos["sintomas"]);

    // Comprobamos que el médico es uno de los que le tratan
    $sql = "SELECT * FROM paciente_medico WHERE id_paciente = :paciente AND id_medico = :medico";
    $consulta = $conexion->prepare($sql);
    $consulta->execute([":paciente" => $id, ":medico" => $id_medico]);
    if (!$consulta->fetch()) {
        echo json_encode([
            "ok" => false,
            "mensaje" => "Ese médico no te trata"
        ]);
        exit;
    }

    // Guardamos la cita como una consulta pendiente
    $sql = "INSERT INTO consulta (id_medico, id_paciente, fecha, sintomatologia, estado)
            VALUES (:medico, :paciente, :fecha, :sintomas, 'pendiente')";
    $consulta = $conexion->prepare($sql);
    $consulta->execute([
        ":medico" => $id_medico,
        ":paciente" => $id,
        ":fecha" => $fecha,
        ":sintomas" => $sintomas
    ]);

    echo json_encode([
        "ok" => true,
        "mensaje" => "Cita pedida correctamente"
    ]);
    exit;
}

// ===== DATOS DE LA PÁGINA: si no es POST, devolvemos todo =====

// 1. Datos del paciente (sin la contraseña)
$sql = "SELECT id, dni, nombre_apellido, fecha_nacimiento, sexo FROM paciente WHERE id = :id";
$consulta = $conexion->prepare($sql);
$consulta->execute([":id" => $id]);
$paciente = $consulta->fetch(PDO::FETCH_ASSOC);

// 2. Próximas citas: consultas pendientes de hoy en adelante
$sql = "SELECT consulta.id, medico.nombre_apellido AS medico, consulta.fecha
        FROM consulta
        JOIN medico ON consulta.id_medico = medico.id
        WHERE consulta.id_paciente = :id
        AND consulta.estado = 'pendiente'
        AND consulta.fecha >= CURRENT_DATE
        ORDER BY consulta.fecha";
$consulta = $conexion->prepare($sql);
$consulta->execute([":id" => $id]);
$citas = $consulta->fetchAll(PDO::FETCH_ASSOC);

// 3. Medicación actual: recetas de sus consultas que aún no han terminado
$sql = "SELECT receta.nombre_medicamento, receta.cantidad, receta.frecuencia, receta.fecha_fin
        FROM receta
        JOIN consulta ON receta.id_consulta = consulta.id
        WHERE consulta.id_paciente = :id
        AND (receta.fecha_fin >= CURRENT_DATE OR receta.cronica = 1)";
$consulta = $conexion->prepare($sql);
$consulta->execute([":id" => $id]);
$medicacion = $consulta->fetchAll(PDO::FETCH_ASSOC);

// 4. Consultas pasadas: las que ya se han hecho, de la más nueva a la más vieja
$sql = "SELECT consulta.id, consulta.fecha, medico.nombre_apellido AS medico,
               consulta.sintomatologia, consulta.diagnostico
        FROM consulta
        JOIN medico ON consulta.id_medico = medico.id
        WHERE consulta.id_paciente = :id
        AND consulta.estado = 'realizada'
        ORDER BY consulta.fecha DESC";
$consulta = $conexion->prepare($sql);
$consulta->execute([":id" => $id]);
$consultas = $consulta->fetchAll(PDO::FETCH_ASSOC);

// 5. Médicos que tratan al paciente, para el desplegable de pedir cita
$sql = "SELECT medico.id, medico.nombre_apellido, medico.especialidad
        FROM paciente_medico
        JOIN medico ON paciente_medico.id_medico = medico.id
        WHERE paciente_medico.id_paciente = :id";
$consulta = $conexion->prepare($sql);
$consulta->execute([":id" => $id]);
$medicos = $consulta->fetchAll(PDO::FETCH_ASSOC);

// Mandamos todo al JS
echo json_encode([
    "ok" => true,
    "paciente" => $paciente,
    "citas" => $citas,
    "medicacion" => $medicacion,
    "consultas" => $consultas,
    "medicos" => $medicos
]);
?>