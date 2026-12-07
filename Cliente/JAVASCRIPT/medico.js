// Esperamos a que la página cargue completamente antes de acceder al DOM
window.onload = function () {
    // Cogemos los elementos de la página por su id
    let nombreMedicoCabecera = document.getElementById("nombreMedicoCabecera");
    let nombreMedico = document.getElementById("nombreMedico");
    let especialidadMedico = document.getElementById("especialidadMedico");
    let citasSemana = document.getElementById("citasSemana");
    let tablaConsultas = document.getElementById("tablaConsultas");
    let sinConsultas = document.getElementById("sinConsultas");
    let error = document.getElementById("error");
    let btnSalir = document.getElementById("btnSalir");

    // Pedimos los datos del médico y sus consultas por GET mediante fetch
    fetch("../../Servidor/PUBLIC/API/medico.php")
    .then(function (respuesta) {
        return respuesta.json();
    })
    .then(function (datos) {
        if (datos.ok == true) {
            // Rellenamos el nombre tanto en la cabecera como en la tarjeta de datos
            nombreMedicoCabecera.innerText = datos.medico.nombre_apellido;
            nombreMedico.innerText = datos.medico.nombre_apellido;
            especialidadMedico.innerText = datos.medico.especialidad;
            citasSemana.innerText = datos.citasSemana;

            // Si no tiene citas hoy, mostramos el mensaje informativo
            if (datos.consultasHoy.length == 0) {
                sinConsultas.innerText = "No tienes consultas programadas para hoy.";
            } else {
                // Ocultamos la cajita gris si sí hay consultas
                sinConsultas.style.display = "none";

                // Recorremos el array de consultas de hoy con un bucle for
                for (let i = 0; i < datos.consultasHoy.length; i++) {
                    let cita = datos.consultasHoy[i];

                    // Creamos la fila <tr> y las tres celdas <td>
                    let fila = document.createElement("tr");
                    let celdaId = document.createElement("td");
                    let celdaPaciente = document.createElement("td");
                    let celdaSintomas = document.createElement("td");

                    // Creamos el enlace <a> con target="_blank" para abrir en pestaña nueva
                    let enlaceConsulta = document.createElement("a");
                    enlaceConsulta.href = "consulta.html?id=" + cita.id;
                    enlaceConsulta.target = "_blank";
                    enlaceConsulta.appendChild(document.createTextNode(cita.id));
                    celdaId.appendChild(enlaceConsulta);

                    // Añadimos el nombre del paciente como nodo de texto
                    celdaPaciente.appendChild(document.createTextNode(cita.paciente));

                    // Comprobamos si hay sintomatología previa
                    let textoSintomas = cita.sintomatologia;
                    if (textoSintomas == null || textoSintomas == "") {
                        textoSintomas = "Sin sintomatología previa";
                    }
                    celdaSintomas.appendChild(document.createTextNode(textoSintomas));

                    // Metemos las celdas dentro de la fila y la fila dentro de la tabla
                    fila.appendChild(celdaId);
                    fila.appendChild(celdaPaciente);
                    fila.appendChild(celdaSintomas);
                    tablaConsultas.appendChild(fila);
                }
            }
        } else {
            sinConsultas.style.display = "none";
            error.innerText = datos.mensaje;
        }
    })
    .catch(function () {
        sinConsultas.style.display = "none";
        error.innerText = "Error al conectar con el servidor";
    });

    // Manejador semántico para cerrar sesión mediante POST
    btnSalir.onclick = function () {
        fetch("../../Servidor/PUBLIC/API/logout.php", {
            method: "POST"
        })
        .then(function (respuesta) {
            return respuesta.json();
        })
        .then(function (datos) {
            if (datos.ok == true) {
                location.href = "login.html";
            }
        })
        .catch(function () {
            error.innerText = "Error al cerrar sesión";
        });
    };
};