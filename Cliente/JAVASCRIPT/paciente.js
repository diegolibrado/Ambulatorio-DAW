// Aquí guardamos las consultas pasadas para usarlas al hacer clic
let consultasPasadas = [];

// Pedimos al servidor los datos del paciente que ha hecho login
fetch("../../Servidor/PUBLIC/API/paciente.php")
    .then(function (respuesta) {
        return respuesta.json();
    })
    .then(function (datos) {
        // Si no ha hecho login, lo mandamos a la página de login
        if (datos.ok == false) {
            window.location.href = "login.html";
            return;
        }

        // Nombre en la cabecera
        document.getElementById("nombrePaciente").textContent = datos.paciente.nombre_apellido;

        // 1. Mis datos
        document.getElementById("datoNombre").textContent = datos.paciente.nombre_apellido;
        document.getElementById("datoDni").textContent = datos.paciente.dni;
        document.getElementById("datoFecha").textContent = datos.paciente.fecha_nacimiento;
        document.getElementById("datoSexo").textContent = datos.paciente.sexo;

        // 2. Próximas citas: una fila por cada cita
        let tablaCitas = document.getElementById("tablaCitas");
        for (let i = 0; i < datos.citas.length; i++) {
            let cita = datos.citas[i];
            tablaCitas.innerHTML += "<tr><td>" + cita.id + "</td><td>" + cita.medico + "</td><td>" + cita.fecha + "</td></tr>";
        }

        // 3. Medicación actual: una fila por cada medicamento
        let tablaMedicacion = document.getElementById("tablaMedicacion");
        for (let i = 0; i < datos.medicacion.length; i++) {
            let medicamento = datos.medicacion[i];
            tablaMedicacion.innerHTML += "<tr><td>" + medicamento.nombre_medicamento + "</td><td>" + medicamento.cantidad + "</td><td>" + medicamento.frecuencia + "</td><td>" + medicamento.fecha_fin + "</td></tr>";
        }

        // 4. Consultas pasadas: una fila por cada consulta, que se puede pinchar
        consultasPasadas = datos.consultas;
        let tablaConsultas = document.getElementById("tablaConsultas");
        for (let i = 0; i < consultasPasadas.length; i++) {
            let c = consultasPasadas[i];
            tablaConsultas.innerHTML += "<tr onclick='verDetalle(" + i + ")'><td>" + c.id + "</td><td>" + c.fecha + "</td></tr>";
        }


                // 5. Desplegable de médicos: el de cabecera o familia sale elegido
        let selectMedico = document.getElementById("selectMedico");
        for (let i = 0; i < datos.medicos.length; i++) {
            let m = datos.medicos[i];
            if (m.especialidad == "CABECERA" || m.especialidad == "FAMILIA") {
                selectMedico.innerHTML += "<option value='" + m.id + "' selected>" + m.nombre_apellido + " (" + m.especialidad + ")</option>";
            } else {
                selectMedico.innerHTML += "<option value='" + m.id + "'>" + m.nombre_apellido + " (" + m.especialidad + ")</option>";
            }
        }

    });

// Enseña la información de la consulta que se ha pinchado
function verDetalle(i) {
    let c = consultasPasadas[i];
    document.getElementById("detalleConsulta").innerHTML =
        "<p><b>Fecha:</b> " + c.fecha + "</p>" +
        "<p><b>Médico:</b> " + c.medico + "</p>" +
        "<p><b>Síntomas:</b> " + c.sintomatologia + "</p>" +
        "<p><b>Diagnóstico:</b> " + c.diagnostico + "</p>";
}

// Comprueba la fecha elegida y saca el mensaje que toque
function comprobarFecha() {
    let mensaje = document.getElementById("mensajeFecha");
    let valor = document.getElementById("fechaCita").value;

    // Fecha elegida y fecha de hoy, las dos a las 00:00
    let elegida = new Date(valor + "T00:00:00");
    let hoy = new Date();
    hoy.setHours(0, 0, 0, 0);

    // Fecha máxima: hoy + 30 días
    let maxima = new Date(hoy);
    maxima.setDate(maxima.getDate() + 30);

    if (valor == "" || elegida < hoy) {
        mensaje.textContent = "Fecha no válida";
        return false;
    }
    if (elegida.getDay() == 0 || elegida.getDay() == 6) {
        mensaje.textContent = "Por favor, elija un día laborable";
        return false;
    }
    if (elegida > maxima) {
        mensaje.textContent = "Tan malo no estarás. Pide una fecha como máximo 30 días en el futuro";
        return false;
    }

    // Si llega aquí, la fecha está bien y borramos el mensaje
    mensaje.textContent = "";
    return true;
}

// Cada vez que cambie la fecha, la comprobamos
document.getElementById("fechaCita").addEventListener("change", comprobarFecha);

// Al pulsar PEDIR CITA, mandamos la cita al servidor
document.getElementById("btnPedirCita").addEventListener("click", function () {
    // Si la fecha no es válida, no seguimos
    if (comprobarFecha() == false) {
        return;
    }

    // Juntamos los datos del formulario
    let cita = {
        medico: document.getElementById("selectMedico").value,
        fecha: document.getElementById("fechaCita").value,
        sintomas: document.getElementById("sintomas").value
    };

    // Se los mandamos a paciente.php por POST
    fetch("../../Servidor/PUBLIC/API/paciente.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(cita)
    })
        .then(function (respuesta) {
            return respuesta.json();
        })
        .then(function (datos) {
            alert(datos.mensaje);
            // Si se ha guardado, recargamos para que salga en Próximas citas
            if (datos.ok == true) {
                window.location.reload();
            }
        });
});

// Al pulsar el boton "Cerrar Sesión", llamamos al logout.php por metodo POST, y se cierra la sesion y nos manda al login.html
document.getElementById("btnSalir").addEventListener("click", function () {
    fetch("../../Servidor/PUBLIC/API/logout.php", {
        method: "POST"
    })
        .then(function (respuesta) {
            return respuesta.json();
        })
        .then(function (datos) {
            window.location.href = "login.html";
        })
        .catch(function (){
            window.location.href = "login.html";
        });
});