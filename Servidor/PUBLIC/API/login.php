<?php

session_start();
header("Content-Type: application/json");

require_once "../../APP/conexion.php";

// Recogemos los datos que manda login.js en formato JSON
$json = file_get_contents("php://input");
$datos = json_decode($json, true);

$tipo = $datos["tipo"];
$usuario = trim($datos["usuario"]);
$password = $datos["password"];

// Comprobamos que no haya campos vacios
if ($usuario == "" || $password == "") {
    echo json_encode([
        "ok" => false,
        "mensaje" => "Tienes que rellenar todos los campos"
    ]);
    exit;
}

// Elegimos la tabla segun si entra como paciente o como medico
if ($tipo == "paciente") {
    $sql = "SELECT * FROM paciente WHERE dni = :usuario";
} else {
    $sql = "SELECT * FROM medico WHERE id = :usuario";
}

$consulta = $conexion->prepare($sql);
$consulta->execute([":usuario" => $usuario]);
$fila = $consulta->fetch(PDO::FETCH_ASSOC);

// Comprobamos si existe y si la contraseña del formulario coincide con la de la base de datos
if ($fila && password_verify($password, $fila["contrasena"])) {
    $_SESSION["id"] = $fila["id"];
    $_SESSION["nombre"] = $fila["nombre_apellido"];
    $_SESSION["tipo"] = $tipo;

    if ($tipo == "paciente") {
        $destino = "paciente.html";
    } else {
        $destino = "medico.html";
    }

    echo json_encode([
        "ok" => true,
        "destino" => $destino
    ]);
} else {
    echo json_encode([
        "ok" => false,
        "mensaje" => "Usuario o contraseña incorrectos"
    ]);
}
?>