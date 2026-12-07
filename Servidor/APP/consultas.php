<?php

// Contiene las consultas a la base de datos relacionadas con las consultas medicas

/**
 * Obtiene una consulta por su ID
 * @param mixed $conexion Conexion con la base de datos
 * @param mixed $idConsulta ID de la consulta que queremos obtener
 */
function obtenerConsultaPorId($conexion, $idConsulta) {
    $sql = "SELECT 
                c.id,
                c.id_medico,
                c.id_paciente,
                c.fecha,
                c.sintomatologia,
                c.diagnostico,
                c.estado,
                m.nombre_apellido AS medico,
                p.nombre_apellido AS paciente
            FROM consulta c
            INNER JOIN medico m ON c.id_medico = m.id
            INNER JOIN paciente p ON c.id_paciente = p.id
            WHEREc.id = :id_consulta";
    
    $consulta = $conexion->prepare($sql);
    $consulta->execute([":id_consulta" => $idConsulta]);

    return $consulta->fetch(PDO::FETCH_ASSOC);
}

/**
 * Comprueba si una consulta pertenece a un médico
 * @param mixed $conexion Conexion con la base de datos
 * @param mixed $idConsulta ID de la consulta que queremos comprobar
 * @param mixed $idMedico ID del médico que queremos comprobar
 */
function consultaPerteneceAMedico($conexion, $idConsulta, $idMedico) {
    $sql = "SELECT id
            FROM consulta
            WHERE id = :id_consulta
                AND id_medico = :id_medico";
    
    $consulta = $conexion->prepare($sql);
    $consulta->execute([
        ":id_consulta" => $idConsulta,
        ":id_medico" => $idMedico
    ]);

    return ($consulta->fetch(PDO::FETCH_ASSOC));
}


/**
 * Obtiene los especialistas distintos al médico actual
 * @param mixed $conexion Conexion con la base de datos
 * @param mixed $idMedicoActual ID del médico actual
 */
function obtenerEspecialistas($conexion, $idMedicoActual) {
    $sql = "SELECT id, nombre_apellido, especialidad
            FROM medico
            WHERE id != :id_medico
            ORDER BY nombre_apellido ASC";

    $consulta = $conexion->prepare($sql);
    $consulta->execute([":id_medico" => $idMedicoActual]);

    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}


/**
 * Comprueba si existe un médico
 * @param mixed $conexion Conexion con la base de datos
 * @param mixed $idMedico ID del médico que queremos comprobar
 */
function existeMedico($conexion, $idMedico) {
    $sql = "SELECT id
            FROM medico
            WHERE id = :id_medico";

    $consulta = $conexion->prepare($sql);
    $consulta->execute([":id_medico" => $idMedico]);

    return ($consulta->fetch(PDO::FETCH_ASSOC) !== false);
}


/**
 * Valida la fecha de una derivación
 * @param mixed $fechaTexto Fecha de la derivación
 */
function validarFechaDerivacion($fechaTexto) {
    // Si la fecha esta vacia
    if ($fechaTexto === "") {
        return "Debes elegir una fecha para la cita con el especialista.";
    }

    // Comprobamos que la fecha tenga formato YYYY-MM-DD (evita fechas erroneas)
    $fechaCita = DateTime::createFromFormat("Y-m-d", $fechaTexto);
    if (!$fechaCita || $fechaCita->format("Y-m-d") !== $fechaTexto) {
        return "La fecha de derivación no tiene un formato válido.";
    }
    $fechaCita->setTime(0, 0, 0);

    // No se puede pedir cita en días pasados
    $hoy = new DateTime("today");
    if ($fechaCita < $hoy) {
        return "La fecha de derivación no puede ser anterior a hoy.";
    }

    // format("N") devuelve 1 a 7 (los dias de la semana y 6 y 7 son el fin de semana)
    $diaSemana = (int)$fechaCita->format("N");
    if ($diaSemana === 6 || $diaSemana === 7) {
        return "Por favor, elija un día laborable para la derivación.";
    }

    // Límite máximo de 3 meses para una consulta de derivación (Con DateTime podemos usar tal cual 
    // "today +3 months" para calcular la fecha actual + 3 meses y saber el limite)
    $limiteTresMeses = new DateTime("today +3 months");
    if ($fechaCita > $limiteTresMeses) {
        return "No se puede derivar con más de 3 meses de antelación.";
    }

    // Si lsa las validaciones no devuelve nada
    return "";
}


/**
 * Valida los datos de una derivación
 * @param mixed $conexion Conexion con la base de datos
 * @param mixed $derivacion Datos de la derivación
 * @param mixed $idMedicoActual ID del médico actual
 */
function validarDerivacion($conexion, $derivacion, $idMedicoActual) {
    // Si el médico no ha rellenado derivación, es válido
    if ($derivacion === null) {
        return [
            "ok" => true,
            "derivacion" => null
        ];
    }

    if (!is_array($derivacion)) {
        return [
            "ok" => false,
            "mensaje" => "El formato de los datos de derivación no es válido."
        ];
    }

    // Extraemos y limpiamos los campos
    if (isset($derivacion["id_medico"])) {
        $idEspecialista = filter_var($derivacion["id_medico"], FILTER_VALIDATE_INT);
    } else {
        $idEspecialista = false;
    }

    if (isset($derivacion["fecha"])) {
        $fecha = trim($derivacion["fecha"]);
    } else {
        $fecha = "";
    }

    if (isset($derivacion["motivo"])) {
        $motivo = trim($derivacion["motivo"]);
    } else {
        $motivo = "";
    }

    // Comprobamos que se haya seleccionado un médico válido y distinto al actual (devolvemos un array aasociativo dependiendo del resultado del condicional)
    if ($idEspecialista === false || $idEspecialista <= 0) {
        return [
            "ok" => false,
            "mensaje" => "Debes seleccionar un especialista válido para derivar."
        ];
    }

    if ($idEspecialista === $idMedicoActual) {
        return [
            "ok" => false,
            "mensaje" => "No puedes derivar al paciente a ti mismo."
        ];
    }

    if (!existeMedico($conexion, $idEspecialista)) {
        return [
            "ok" => false,
            "mensaje" => "El especialista seleccionado no existe."
        ];
    }

    // Validamos la fecha de la cita derivada (laborable y máximo 3 meses)
    $errorFecha = validarFechaDerivacion($fecha);
    if ($errorFecha !== "") {
        return [
            "ok" => false,
            "mensaje" => $errorFecha
        ];
    }

    return [
        "ok" => true,
        "derivacion" => [
            "id_medico" => $idEspecialista,
            "fecha" => $fecha,
            "motivo" => $motivo
        ]
    ];
}


/**
 * Registra el resultado de una consulta
 * @param mixed $conexion Conexion con la base de datos
 * @param mixed $idConsulta ID de la consulta que queremos actualizar
 * @param mixed $sintomatologia Síntomas de la consulta
 * @param mixed $diagnostico Diagnóstico de la consulta
 */
function registrarResultadoConsulta($conexion, $idConsulta, $sintomatologia, $diagnostico) {
    $sql = "UPDATE consulta
            SET sintomatologia = :sintomatologia,
                diagnostico = :diagnostico,
                estado = 'realizada'
            WHERE id = :id_consulta";

    $consulta = $conexion->prepare($sql);
    return $consulta->execute([
        ":sintomatologia" => $sintomatologia,
        ":diagnostico" => $diagnostico,
        ":id_consulta" => $idConsulta
    ]);
}


/**
 * Asigna un especialista a un paciente
 * @param mixed $conexion Conexion con la base de datos
 * @param mixed $idPaciente ID del paciente
 * @param mixed $idEspecialista ID del especialista
 */
function asignarEspecialistaAPaciente($conexion, $idPaciente, $idEspecialista) {
    $sql = "INSERT IGNORE INTO paciente_medico (id_paciente, id_medico)
            VALUES (:id_paciente, :id_medico)";

    $consulta = $conexion->prepare($sql);
    return $consulta->execute([
        ":id_paciente" => $idPaciente,
        ":id_medico" => $idEspecialista
    ]);
}


/**
 * Crea una cita de derivación
 * @param mixed $conexion Conexion con la base de datos
 * @param mixed $idPaciente ID del paciente
 * @param mixed $idEspecialista ID del especialista
 * @param mixed $fecha Fecha de la cita
 * @param mixed $motivo Motivo de la derivación
 */
function crearCitaDerivacion($conexion, $idPaciente, $idEspecialista, $fecha, $motivo) {
    $sql = "INSERT INTO consulta (id_medico, id_paciente, fecha, sintomatologia, diagnostico, estado)
            VALUES (:id_medico, :id_paciente, :fecha, :sintomatologia, NULL, 'pendiente')";

    $consulta = $conexion->prepare($sql);
    $consulta->execute([
        ":id_medico" => $idEspecialista,
        ":id_paciente" => $idPaciente,
        ":fecha" => $fecha,
        ":sintomatologia" => $motivo
    ]);

    return (int) $conexion->lastInsertId();
}