<?php
require_once "respuestas.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function iniciarSesionUsuario($id, $nombre, $tipo) {
    session_regenerate_id(true);
    $_SESSION["id"] = $id;
    $_SESSION["nombre"] = $nombre;
    $_SESSION["tipo"] = $tipo;
}

function verificarSesion($tipoRequerido = null) {
    if (!isset($_SESSION["id"]) || !isset($_SESSION["tipo"])) {
        responderError("No hay una sesión activa. Inicia sesión primero.", 401);
    }

    if ($tipoRequerido !== null && $_SESSION["tipo"] !== $tipoRequerido) {
        responderError("No tienes permisos para acceder a este apartado.", 403);
    }
}

function cerrarSesionUsuario() {
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            "",
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
}
?>