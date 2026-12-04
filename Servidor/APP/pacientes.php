<?php
// Fichero con todas las consultas a la base de datos del paciente.
// Aquí solo hay funciones: no hay session_start, ni header, ni echo.

// Devuelve los datos personales del paciente
function obtenerDatosPaciente($conexion, $idPaciente) {
    $consulta = $conexion->prepare("SELECT nombre_apellido, dni, fecha_nacimiento, sexo FROM paciente WHERE id = ?");
    $consulta->execute([$idPaciente]);
    return $consulta->fetch(PDO::FETCH_ASSOC);
}

// Devuelve las citas pendientes del paciente con el nombre del médico
function obtenerProximasCitas($conexion, $idPaciente) {
    $consulta = $conexion->prepare("SELECT consulta.id, medico.nombre_apellido AS medico, consulta.fecha
        FROM consulta JOIN medico ON consulta.id_medico = medico.id
        WHERE consulta.id_paciente = ? AND consulta.estado = 'pendiente'
        ORDER BY consulta.fecha");
    $consulta->execute([$idPaciente]);
    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}

// Devuelve la medicación actual del paciente (crónica o que no ha terminado)
function obtenerMedicacion($conexion, $idPaciente) {
    $consulta = $conexion->prepare("SELECT receta.nombre_medicamento, receta.cantidad, receta.frecuencia, receta.fecha_fin
        FROM receta JOIN consulta ON receta.id_consulta = consulta.id
        WHERE consulta.id_paciente = ? AND (receta.cronica = 1 OR receta.fecha_fin >= CURDATE())");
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

// Guarda una cita nueva como pendiente
function pedirCita($conexion, $idPaciente, $idMedico, $fecha, $sintomas) {
    $consulta = $conexion->prepare("INSERT INTO consulta (id_medico, id_paciente, fecha, sintomatologia, estado) VALUES (?, ?, ?, ?, 'pendiente')");
    $consulta->execute([$idMedico, $idPaciente, $fecha, $sintomas]);
}