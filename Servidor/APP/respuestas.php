<?php

function responderExito($datos = []) {
    header("Content-Type: application/json; charset=utf-8");
    $respuesta = ["ok" => true];

    foreach ($datos as $clave => $valor) {
        $respuesta[$clave] = $valor;
    }

    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}

function responderError($mensaje, $codigo = 400) {
    header("Content-Type: application/json; charset=utf-8");
    http_response_code($codigo);
    echo json_encode([
        "ok" => false,
        "mensaje" => $mensaje
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
?>