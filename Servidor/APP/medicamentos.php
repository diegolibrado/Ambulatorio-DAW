<?php
// AQUI SE ENCUENTRAN TODAS LAS CONSULTAS A LA BASE DE DATOS
// RELACIONADAS CON LOS MEDICAMENTOS


/**
 * Obtiene todos los medicamentos disponibles en el catalogo ordenados alfabeticamente.
 * Devuelve un array asociativo
 * @param mixed $conexion
 * @return
 */
function obtenerCatalogoMedicamentos($conexion) {
    $sql = "SELECT nombre 
            FROM medicamento
            ORDER BY nombre ASC";
    $consulta = $conexion->prepare($sql);
    $consulta->execute();

    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Comprueba si un medicamento concreto existe en la tabla medicamento
 * @param mixed $conexion
 * @param mixed $nombreMedicamento
 * @return 
 */
function existeMedicamento($conexion, $nombreMedicamento) {
    $sql = "SELECT nombre
            FROM medicamento
            WHERE nombre = :nombre";
    $consulta = $conexion->prepare($sql);
    $consulta->execute([":nombre" => $nombreMedicamento]);

    // Si fetch() devuelve una fila, significa que el medicamento existe
    $fila = $consulta->fetch(PDO::FETCH_ASSOC);
    return ($fila !== false);
}

/**
 * Valida los datos de una sola receta
 * @param mixed $conexion
 * @param mixed $receta
 * @return
 */
function validarReceta($conexion, $receta) {
    // Comprobamos que el array pasado por parametro sea valido
    if (!is_array($receta)) {
        return [
            "ok" => false,
            "mensaje" => "El formato de la receta no es valido"
        ];
    }

    // Recogemos los campos del formulario
    $nombre = "";
    if (isset($receta["nombre_medicamento"])) {
        $nombre = trim($receta["nombre_medicamento"]);
    }

    $cantidad = "";
    if (isset($receta["cantidad"])) {
        $cantidad = trim($receta["cantidad"]);
    }

    $frecuencia = "";
    if (isset($receta["frecuencia"])) {
        $frecuencia = trim($receta["frecuencia"]);
    }

    // Convertimos $cronica a un booleano
    $cronica = false;
    if (isset($receta["cronica"])) {
        $cronica = filter_var($receta["cronica"], FILTER_VALIDATE_BOOLEAN);
    }

    // Medicamento obligatorio y debe existir en la BBDD
    if ($nombre == "") {
        return [
            "ok" => false,
            "mensaje" => "Debes indicar el nombre del medicamento"
        ];
    }
    if (!existeMedicamento($conexion, $nombre)) {
        return [
            "ok" => false,
            "mensaje" => "El medicamento '$nombre' no existe en el catalogo."
        ];
    }

    // Cantidad obligatoria y menos de 100 caracteres
    if ($cantidad == "") {
        return [
            "ok" => false,
            "mensaje" => "La cantidad del medicamento '$nombre' es obligatoria."
        ];
    }
    if (mb_strlen($cantidad, "UTF-8") >= 100) {
        return [
            "ok" => false,
            "mensaje" => "La cantidad del medicamento '$nombre' debe tener menos de 100 caracteres"
        ];
    }

    // Frecuencia obligatoria y menor de 100 caracteres
    if ($frecuencia == "") {
        return [
            "ok" => false,
            "mensaje" => "La frecuencia del medicamento '$nombre' es obligatoria"
        ];
    }

    if (mb_strlen($frecuencia, "UTF-8") >= 100) {
        return [
            "ok" => false,
            "mensaje" => "La frecuencia del medicamento '$nombre' debe tener menos de 100 caracteres."
        ];
    }

    // dias debe ser entero y positivo
    if ($cronica == true) {
        $dias = 365;
    } else {
        if (!isset($receta["dias"])) {
            return [
                "ok" => false,
                "mensaje" => "Debes indicar el numero de dias para '$nombre'."
            ];
        }

        // filter_var comprueba que sea un entero
        $diasValidado = filter_var($receta["dias"], FILTER_VALIDATE_INT);
        if ($diasValidado === false || $diasValidado <= 0) {
            return [
                "ok" => false,
                "mensaje" => "Los dias de '$nombre' deben ser un numero entero positivo."
            ];
        }

        $dias = $diasValidado;
    }

    // Si llegamos aqui todo esta correcto y devolvemos la receta.
    return [
        "ok" => true,
        "receta" => [
            "nombre_medicamento" => $nombre,
            "cantidad" => $cantidad,
            "frecuencia" => $frecuencia,
            "dias" => $dias,
            "cronica" => $cronica
        ]
    ];
}

/**
 * Valida una LISTA completa de recetas, que llega cuando se registra una consulta
 * @param mixed $conexion
 * @param mixed $listaRecetas
 * @return
 */
function validarListaRecetas($conexion, $listaRecetas) {
    // Si esta vacio, es valido ya que una consulta puede no tener recetas
    if (empty($listaRecetas)) {
        return [
            "ok" => true,
            "recetas" => []
        ];
    }
    if (!is_array($listaRecetas)) {
        return [
            "ok" => false,
            "mensaje" => "La lista de medicamentos no tiene un formato valido."
        ];
    }
    $recetasLimpias = [];
    $nombresUsados = [];

    // Recorremos y validamos receta a receta
    foreach ($listaRecetas as $receta) {
        $resultado = validarReceta($conexion, $receta);

        if ($resultado["ok"] == false) {
            // Cuando una receta falle, paramos y devolvemos el error
            return $resultado;
        }

        $recetaValida = $resultado["receta"];
        $nombre = $recetaValida["nombre_medicamento"];

        // Comprobamos que no este repetido en esta misma consulta
        if (in_array($nombre, $nombresUsados)) {
            return [
                "ok" => false,
                "mensaje" => "El medicamento '$nombre' esta repetido en la consulta."
            ];
        }

        $nombresUsados[] = $nombre;
        $recetasLimpias[] = $recetaValida;
    }

    return [
        "ok" => true,
        "recetas" => $recetasLimpias
    ];
}

/**
 * Elimina todas las recetas asociadas a una consulta (sirve para actualizar la lista al editar)
 * @param mixed $conexion
 * @param mixed $idConsulta
 * @return
 */
function eliminarRecetasConsulta($conexion, $idConsulta) {
    $sql = "DELETE FROM receta
            WHERE id_consulta = :id_consulta";
    $consulta = $conexion->prepare($sql);

    return $consulta->execute([":id_consulta" => $idConsulta]);
}

/**
 * Guarda en la tabla receta todas las recetas ya validadas de una consulta
 * @param mixed $conexion
 * @param mixed $idConsulta
 * @param mixed $recetasValidadas
 * @param mixed $fechaInicio
 * @return 
 */
function guardarRecetasConsulta($conexion, $idConsulta, $recetasValidadas, $fechaInicio = null) {
    // Si la consulta no lleva recetas, no insertamos nada y salimos
    if (empty($recetasValidadas)) {
        return true;
    }

    // Si no se indica fecha de inicio, usamos la fecha de hoy
    if ($fechaInicio == null) {
        $fechaInicio = date("Y-m-d");
    }

    $sql = "INSERT INTO receta
            (id_consulta, nombre_medicamento, cantidad, frecuencia, dias, cronica, fecha_inicio, fecha_fin)
            VALUES
            (:id_consulta, :nombre_medicamento, :cantidad, :frecuencia, :dias, :cronica, :fecha_inicio, :fecha_fin)";

    $consulta = $conexion->prepare($sql);

    foreach ($recetasValidadas as $receta) {
        // Calculamos la fecha de fin sumando los dias de tratamiento a la fecha de inicio
        $objetoFecha = new DateTime($fechaInicio);
        $objetoFecha->modify("+" . $receta["dias"] . " days");
        $fechaFin = $objetoFecha->format("Y-m-d");

        // En MySQL el campo boolean se guarda como 1 o 0
        $esCronicaInt = 0;
        if ($receta["cronica"]) {
            $esCronicaInt = 1;
        }

        $consulta->execute([
            ":id_consulta" => $idConsulta,
            ":nombre_medicamento" => $receta["nombre_medicamento"],
            ":cantidad" => $receta["cantidad"],
            ":frecuencia" => $receta["frecuencia"],
            ":dias" => $receta["dias"],
            ":cronica" => $esCronicaInt,
            ":fecha_inicio" => $fechaInicio,
            ":fecha_fin" => $fechaFin
        ]);
    }
    return true;
}

/**
 * Recupera todas las recetas de una consulta
 * @param mixed $conexion
 * @param mixed $idConsulta
 * @return 
 */
function obtenerRecetasDeConsulta($conexion, $idConsulta) {
    $sql = "SELECT nombre_medicamento, cantidad, frecuencia, dias, cronica, fecha_inicio, fecha_fin
            FROM receta
            WHERE id_consulta = :id_consulta
            ORDER BY nombre_medicamento ASC";
    $consulta = $conexion->prepare($sql);
    $consulta->execute([":id_consulta" => $idConsulta]);

    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Recupera la medicacion unicamente de un paciente en concreto
 * @param mixed $conexion Conexion a la base de datos
 * @param mixed $idPaciente ID del paciente del que se quiere recuperar la medicacion
 * @return 
 */
function obtenerMedicacionActivaPaciente($conexion, $idPaciente) {
    $sql = "SELECT r.id_consulta, r.nombre_medicamento, r.cantidad, r.frecuencia, r.dias, r.cronica, r.fecha_inicio, r.fecha_fin
            FROM receta r
            INNER JOIN consulta c ON r.id_consulta = c.id
            WHERE c.id_paciente = :id_paciente
            AND r.fecha_fin >= CURDATE()
            ORDER BY r.fecha_fin ASC";
    $consulta = $conexion->prepare($sql);
    $consulta->execute([":id_paciente" => $idPaciente]);

    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Comprueba si el usuario conectado tiene permiso para ver las recetas o no
 * @param mixed $conexion Conexion a la base de datos
 * @param mixed $idConsulta ID de la consulta actual
 * @param mixed $idUsuario ID del usuario conectado
 * @param mixed $tipoUsuario Rango del usuario conectado
 * @return 
 */
function puedeVerRecetasConsulta($conexion, $idConsulta, $idUsuario, $tipoUsuario) {
    if ($tipoUsuario == "medico") {
        $sql = "SELECT id
                FROM consulta
                WHERE id = :id_consulta
                AND id_medico = :id_usuario";
    } else if ($tipoUsuario == "paciente") {
        $sql = "SELECT id
                FROM consulta
                WHERE id = :id_consulta
                AND id_paciente = :id_usuario";
    } else {
        return false;
    }

    $consulta = $conexion->prepare($sql);
    $consulta->execute([
        ":id_consulta" => $idConsulta,
        ":id_usuario" => $idUsuario
    ]);

    return ($consulta->fetch(PDO::FETCH_ASSOC) !== false);
}