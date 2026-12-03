<?php

// Devuelve el nombre y la especialidad del médico conectado
function obtenerDatosMedico($conexion, $idMedico) {
    $sql = "SELECT nombre_apellido, especialidad FROM medico WHERE id = :id";
    $consulta = $conexion->prepare($sql);
    $consulta->execute([":id" => $idMedico]);
    return $consulta->fetch(PDO::FETCH_ASSOC);
}

// Cuenta cuántas consultas tiene en los próximos 7 días (incluido hoy)
function contarConsultasSemana($conexion, $idMedico) {
    $hoy = date("Y-m-d");
    // Calculamos en PHP la fecha de hoy y la de dentro de 6 días
    $dentroDe6Dias = date("Y-m-d", time() + (6 * 24 * 60 * 60));

    $sql = "SELECT COUNT(*) AS total 
            FROM consulta 
            WHERE id_medico = :id AND fecha >= :hoy AND fecha <= :limite";
    $consulta = $conexion->prepare($sql);
    $consulta->execute([
        ":id" => $idMedico,
        ":hoy" => $hoy,
        ":limite" => $dentroDe6Dias
    ]);
    $fila = $consulta->fetch(PDO::FETCH_ASSOC);
    return (int) $fila["total"];
}

// Saca las citas de hoy con el nombre del paciente y los primeros 100 caracteres de síntomas
function obtenerConsultasHoy($conexion, $idMedico) {
    $hoy = date("Y-m-d");

    $sql = "SELECT c.id, p.nombre_apellido AS paciente, c.sintomatologia
            FROM consulta c
            INNER JOIN paciente p ON c.id_paciente = p.id
            WHERE c.id_medico = :id AND c.fecha = :hoy
            ORDER BY c.id ASC";
    $consulta = $conexion->prepare($sql);
    $consulta->execute([
        ":id" => $idMedico,
        ":hoy" => $hoy
    ]);
    $consultas = $consulta->fetchAll(PDO::FETCH_ASSOC);

    // Recortamos la sintomatología a 100 caracteres en PHP si no es nula
    for ($i = 0; $i < count($consultas); $i++) {
        if ($consultas[$i]["sintomatologia"] != null) {
            $consultas[$i]["sintomatologia"] = substr($consultas[$i]["sintomatologia"], 0, 100);
        }
    }

    return $consultas;
}
?>