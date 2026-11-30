// Cogemos el formulario por su id
let form = document.getElementById("formLogin");

// Cuando se pulse "Iniciar sesión", se ejecuta esta función
form.addEventListener("submit", function (e) {
    // Evita que la página se recargue al enviar
    e.preventDefault();
});

    // Leemos lo que ha elegido y escrito el usuario
    let tipo = document.getElementById("tipo").value;
    let usuario = document.getElementById("usuario").value;
    let password = document.getElementById("password").value;