// Cogemos el formulario y el parrafo de errores por su id
let form = document.getElementById("formLogin");
let error = document.getElementById("error");

// Cuando se pulse "Entrar", se ejecuta esta función
form.addEventListener("submit", function (e) {
    // Evita que la página se recargue al enviar
    e.preventDefault();

    // Leemos lo que ha elegido y escrito el usuario
    let tipo = document.querySelector('input[name="tipo"]:checked').value;
    let usuario = document.getElementById("usuario").value;
    let password = document.getElementById("password").value;

    // Limpiamos cualquier error anterior
    error.textContent = "";

    // Enviamos los datos al servidor en formato JSON
    fetch("../../Servidor/PUBLIC/API/login.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({
            tipo: tipo,
            usuario: usuario,
            password: password
        })
    })
    .then(function(respuesta) {
        // Convertimos la respuesta de PHP a objeto JS
        return respuesta.json();
    })
    .then(function(datos) {
        // Si todo ha ido bien nos redirige; si no, escribe el error
        if (datos.ok == true) {
            location.href = datos.destino;
        } else {
            error.textContent = datos.mensaje;
        }
    })
    .catch(function() {
        error.textContent = "Error al conectar con el servidor";
    });
});