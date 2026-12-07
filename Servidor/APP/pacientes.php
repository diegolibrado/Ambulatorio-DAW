<?php
// Fichero con todas las consultas a la base de datos del paciente.
// Aquí solo hay funciones: no hay session_start, ni header, ni echo.
// La medicación del paciente está en APP/medicamentos.php (obtenerMedicacionActivaPaciente)

// Devuelve los datos personales del paciente
function obtenerDatosPaciente($conexion, $idPaciente) {
    $consulta = $conexion->prepare("SELECT nombre_apellido, dni, fecha_nacimiento, sexo FROM paciente WHERE id = ?");
    $consulta->execute([$idPaciente]);
    return $consulta->fetch(PDO::FETCH_ASSOC);
}

// Devuelve las citas pendientes del paciente desde hoy en adelante, con el nombre del médico
function obtenerProximasCitas($conexion, $idPaciente) {
    $consulta = $conexion->prepare("SELECT consulta.id, medico.nombre_apellido AS medico, consulta.fecha
        FROM consulta JOIN medico ON consulta.id_medico = medico.id
        WHERE consulta.id_paciente = ? AND consulta.estado = 'pendiente' AND consulta.fecha >= CURDATE()
        ORDER BY consulta.fecha");
    $consulta->execute([$idPaciente]);
    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}

// Devuelve las consultas ya realizadas del paciente
function obtenerConsultasPasadas($conexion, $idPaciente) {
    $consulta = $conexion->prepare("SELECT consulta.id, consulta.fecha, medico.nombre_apellido AS medico, consulta.sintomatologia, consulta.diagnostico
        FROM consulta JOIN medico ON consulta.id_medico = medico.id
        WHERE consulta.id_paciente = ? AND consulta.estado = 'realizada'
        ORDER BY consulta.fecha DESC");
    $consulta->execute([$idPaciente]);
    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}

// Devuelve los médicos asignados al paciente
function obtenerMedicos($conexion, $idPaciente) {
    $consulta = $conexion->prepare("SELECT medico.id, medico.nombre_apellido, medico.especialidad
        FROM medico JOIN paciente_medico ON medico.id = paciente_medico.id_medico
        WHERE paciente_medico.id_paciente = ?");
    $consulta->execute([$idPaciente]);
    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}

// Comprueba si el médico es del paciente. Devuelve la fila o false
function comprobarMedicoPaciente($conexion, $idPaciente, $idMedico) {
    $consulta = $conexion->prepare("SELECT * FROM paciente_medico WHERE id_paciente = ? AND id_medico = ?");
    $consulta->execute([$idPaciente, $idMedico]);
    return $consulta->fetch(PDO::FETCH_ASSOC);
}

// Guarda una cita nueva como pendiente y devuelve el id de la cita creada
function pedirCita($conexion, $idPaciente, $idMedico, $fecha, $sintomas) {
    $consulta = $conexion->prepare("INSERT INTO consulta (id_medico, id_paciente, fecha, sintomatologia, estado) VALUES (?, ?, ?, ?, 'pendiente')");
    $consulta->execute([$idMedico, $idPaciente, $fecha, $sintomas]);

    // Devolvemos el id que MySQL le ha dado a la cita nueva
    return (int) $conexion->lastInsertId();
}

// Comprueba la fecha de la cita en el servidor (mismas reglas que comprobarFecha() del JS).
// Devuelve "" si la fecha está bien, o el mensaje de error si está mal.
function validarFechaCita($fecha) {
    $hoy = date("Y-m-d");                              // hoy, p.ej. "2026-12-07"
    $maxima = date("Y-m-d", strtotime("+30 days"));    // hoy + 30 días
    $timestamp = strtotime($fecha);

    // Vacía, formato no válido (o fecha imposible como 2026-02-31) o anterior a hoy
    if ($fecha == "" || $timestamp === false || date("Y-m-d", $timestamp) !== $fecha || $fecha < $hoy) {
        return "Fecha no válida";
    }

    // Día de la semana: 6 = sábado, 7 = domingo
    $dia = date("N", $timestamp);
    if ($dia >= 6) {
        return "Por favor, elija un día laborable";
    }

    if ($fecha > $maxima) {
        return "Tan malo no estarás. Pide una fecha como máximo 30 días en el futuro";
    }

    // Si llega aquí, la fecha está bien
    return "";
}