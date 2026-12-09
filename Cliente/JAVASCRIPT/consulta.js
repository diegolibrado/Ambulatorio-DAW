// Variables sacadas del HTML

// Boton de cerrar sesion
let btnCerrarSesion = document.getElementById("btnCerrarSesion");

// Datos FIJOS
let spanMedico = document.getElementById("medico");
let spanPaciente = document.getElementById("paciente");
let spanFecha = document.getElementById("fecha");

// Datos EDITABLES
// Formulario y campos de valoracion
let formConsulta = document.getElementById("formConsulta");
let inputSintomatologia = document.getElementById("sintomatologia");
let inputDiagnostico = document.getElementById("diagnostico");
let errorDiagnostico = document.getElementById("errorDiagnostico");

// Elementos del bloque de medicacion
let selectMedicamento = document.getElementById("medicamento");
let errorMedicamento = document.getElementById("errorMedicamento");
let inputCantidad = document.getElementById("cantidad");
let errorCantidad = document.getElementById("errorCantidad");
let inputFrecuencia = document.getElementById("frecuencia");
let errorFrecuencia = document.getElementById("errorFrecuencia");
let inputDias = document.getElementById("dias");
let errorDias = document.getElementById("errorDias");
let checkCronica = document.getElementById("cronica");
let btnAnadirMedicacion = document.getElementById("btnAnadirMedicacion");
let listaMedicacion = document.getElementById("listaMedicacion");

// Elementos del bloque de derivacion
let selectEspecialista = document.getElementById("especialista");
let errorEspecialista = document.getElementById("errorEspecialista");
let inputFechaDerivacion = document.getElementById("fechaDerivacion");
let errorFechaDerivacion = document.getElementById("errorFechaDerivacion");
let inputMotivoDerivacion = document.getElementById("motivoDerivacion");

// Mensaje final, boton de registrar y boton de volver al panel del medico
let mensajeConsulta = document.getElementById("mensajeConsulta");
let btnRegistrar = document.getElementById("btnRegistrar");
let btnVolverMedico = document.getElementById("btnVolverMedico");

// Variables de estado de la pagina
let listaRecetas = [];
let idConsulta = "";


// CARGAR LA PAGINA COMPLETAMENTE (con window.onload)
window.onload = function () {
    // Leemos lo que se pasa mediante GET en la url
    let consutaURL = location.search;

    if (consutaURL != "") {
        let partesURL = consutaURL.split("=");
        idConsulta = partesURL[1];
    }

    // Controlamos que si se entra sin ?id=..., se le devuelve a medico.html
    if (idConsulta == null || idConsulta == "") {
        location.href = "medico.html";
        return;
    }

    // Pedimos al servidor los datos de la consulta y los medicamentos
    cargarDatosConsulta();
    cargarCatalogoMedicamentos();

    // Asignamos los manejadores de eventos
    checkCronica.onchange = gestionarCheckboxCronica;
    btnAnadirMedicacion.onclick = anadirMedicacionALista;
    inputFechaDerivacion.onchange = comprobarFechaDerivacionAlCambiar;
    formConsulta.addEventListener("submit", registrarConsulta);
    btnCerrarSesion.onclick = cerrarSesion;
    btnVolverMedico.onclick = function () {
        location.href = "medico.html";
    };

    // Limpiamos el error de cada campo en cuanto el medico empieza a corregirlo
    inputDiagnostico.oninput = function () {
        errorDiagnostico.textContent = "";
    };
    selectMedicamento.onchange = function () {
        errorMedicamento.textContent = "";
    };
    inputCantidad.oninput = function () {
        errorCantidad.textContent = "";
    };
    inputFrecuencia.oninput = function () {
        errorFrecuencia.textContent = "";
    };
    inputDias.oninput = function () {
        errorDias.textContent = "";
    };
    selectEspecialista.onchange = function () {
        errorEspecialista.textContent = "";
    };
};

/**
 * FUNCIONES PARA PETICIONES
 */

// Recupera los datos fijos, los sintomas previos, las recetas guardadas y los especialistas
function cargarDatosConsulta() {
    fetch("../../Servidor/PUBLIC/API/consulta.php?id=" + idConsulta)
        .then(function (respuesta) {
            return respuesta.json();
        })
        .then(function (datos) {
            // Si no hay sesion o la consulta no pertenece a este medico, volvemos al login
            if (datos.ok == false) {
                alert(datos.mensaje);
                location.href = "login.html";
                return;
            }

            // Rellenamos los datos NO EDITABLES
            spanMedico.textContent = datos.consulta.medico;
            spanPaciente.textContent = datos.consulta.paciente;
            spanFecha.textContent = datos.consulta.fecha;

            // Precargamos la sintomatologia y el diagnostico (si ya existia)
            if (datos.consulta.sintomatologia != null) {
                inputSintomatologia.value = datos.consulta.sintomatologia;
            }
            if (datos.consulta.diagnostico != null) {
                inputDiagnostico.value = datos.consulta.diagnostico;
            }

            // Si la consulta ya tenia recetas guardadas, las cargamos en la lista editable
            if (datos.recetas != null && datos.recetas.length > 0) {
                listaRecetas = [];
                for (let i = 0; i < datos.recetas.length; i++) {
                    let r = datos.recetas[i];
                    let esCronica = false;
                    if (r.cronica == 1 || r.cronica == true) {
                        esCronica = true;
                    }

                    listaRecetas.push({
                        nombre_medicamento: r.nombre_medicamento,
                        cantidad: r.cantidad,
                        frecuencia: r.frecuencia,
                        dias: parseInt(r.dias, 10),
                        cronica: esCronica
                    });
                }
                mostrarListaMedicacion();
            }

            // Si la consulta ya estaba registrada, avisamos pero dejamos editar durante el dia de hoy
            if (datos.consulta.estado == "realizada") {
                mensajeConsulta.style.color = "#0f6e8c";
                mensajeConsulta.textContent = "Esta consulta ya fue registrada. Puedes modificar los datos o la medicación y volver a guardar.";
                btnRegistrar.textContent = "Guardar cambios";
            }

            // Rellenamos el <select> de especialistas creando nodos DOM
            for (let i = 0; i < datos.especialistas.length; i++) {
                let esp = datos.especialistas[i];
                let opcion = document.createElement("option");
                opcion.value = esp.id;
                let textoOpcion = document.createTextNode(esp.nombre_apellido + " (" + esp.especialidad + ")");
                opcion.appendChild(textoOpcion);
                selectEspecialista.appendChild(opcion);
            }
        })
        .catch(function () {
            mensajeConsulta.style.color = "#b42318";
            mensajeConsulta.textContent = "Error al cargar los datos de la consulta";
        });
}

// Recupera el catalogo de medicamentos disponibles en la base de datos
function cargarCatalogoMedicamentos() {
    fetch("../../Servidor/PUBLIC/API/medicamentos.php")
        .then(function (respuesta) {
            return respuesta.json();
        })
        .then(function (datos) {
            if (datos.ok == true) {
                for (let i = 0; i < datos.medicamentos.length; i++) {
                    let med = datos.medicamentos[i];
                    let opcion = document.createElement("option");
                    opcion.value = med.nombre;
                    let textoOpcion = document.createTextNode(med.nombre);
                    opcion.appendChild(textoOpcion);
                    selectMedicamento.appendChild(opcion);
                }
            }
        })
        .catch(function () {
            errorMedicamento.textContent = "No se pudo cargar la lista de medicamentos.";
        });
}

/**
 * VALIDACION DEL APARTADO DE MEDICACION
 */
// Comprueba si un campo de texto esta vacio
function estaVacio(texto) {
    if (texto == null || texto.length == 0 || /^\s+$/.test(texto)) {
        return true;
    }
    return false;
}

// Si marca el checkbox de medicacion cronica, desactivamos el campo de dias
function gestionarCheckboxCronica() {
    if (checkCronica.checked == true) {
        inputDias.disabled = true;
        inputDias.value = "";
        errorDias.textContent = "";
    } else {
        inputDias.disabled = false;
    }
}

// Valida cada campo de medicacion, muestra el error debajo del campo que falle y añade el medicamento
function anadirMedicacionALista() {
    errorMedicamento.textContent = "";
    errorCantidad.textContent = "";
    errorFrecuencia.textContent = "";
    errorDias.textContent = "";

    let hayError = false;

    // 1. Comprobamos el medicamento seleccionado y que no este repetido
    let indiceSeleccionado = selectMedicamento.selectedIndex;
    let medicamento = "";
    if (indiceSeleccionado == null || indiceSeleccionado == 0) {
        errorMedicamento.textContent = "Debes seleccionar un medicamento.";
        hayError = true;
    } else {
        medicamento = selectMedicamento.options[indiceSeleccionado].value;
        for (let i = 0; i < listaRecetas.length; i++) {
            if (listaRecetas[i].nombre_medicamento == medicamento) {
                errorMedicamento.textContent = "Ese medicamento ya está añadido en la lista.";
                hayError = true;
            }
        }
    }

    let cantidad = inputCantidad.value;
    let frecuencia = inputFrecuencia.value;
    let diasTexto = inputDias.value;
    let esCronica = checkCronica.checked;

    // 2. Comprobamos la cantidad
    if (estaVacio(cantidad)) {
        errorCantidad.textContent = "La cantidad es obligatoria.";
        hayError = true;
    } else if (cantidad.length >= 100) {
        errorCantidad.textContent = "La cantidad debe tener menos de 100 caracteres.";
        hayError = true;
    }

    // 3. Comprobamos la frecuencia
    if (estaVacio(frecuencia)) {
        errorFrecuencia.textContent = "La frecuencia es obligatoria.";
        hayError = true;
    } else if (frecuencia.length >= 100) {
        errorFrecuencia.textContent = "La frecuencia debe tener menos de 100 caracteres.";
        hayError = true;
    }

    // 4. Comprobamos el numero de dias segun si es medicacion cronica o no
    let diasNumero;
    if (esCronica == true) {
        diasNumero = 365;
    } else {
        if (estaVacio(diasTexto)) {
            errorDias.textContent = "El número de días es obligatorio si no es medicación crónica.";
            hayError = true;
        } else if (diasTexto.length >= 100) {
            errorDias.textContent = "El campo de días debe tener menos de 100 caracteres.";
            hayError = true;
        } else {
            diasNumero = parseInt(diasTexto, 10);
            if (isNaN(diasNumero) || diasNumero <= 0) {
                errorDias.textContent = "Introduce un número de días válido (Ej: 3 dias, 14 dias...).";
                hayError = true;
            }
        }
    }

    // Si algun campo fallo, paramos aqui para que el medico vea cada aviso debajo de su campo
    if (hayError == true) {
        return;
    }

    // Guardamos el objeto receta en un array
    listaRecetas.push({
        nombre_medicamento: medicamento,
        cantidad: cantidad.trim(),
        frecuencia: frecuencia.trim(),
        dias: diasNumero,
        cronica: esCronica
    });

    // Mostramos de nuevo la lista en la pantalla
    mostrarListaMedicacion();

    // Vaciamos los campos y devolvemos el foco al desplegable
    selectMedicamento.selectedIndex = 0;
    inputCantidad.value = "";
    inputFrecuencia.value = "";
    inputDias.value = "";
    checkCronica.checked = false;
    inputDias.disabled = false;
    selectMedicamento.focus();
}

// Muestra la lista de medicacion en el <ul> creando nodos DOM
function mostrarListaMedicacion() {
    // Borramos todos los nodos hijos del <ul> con removeChild
    while (listaMedicacion.firstChild != null) {
        listaMedicacion.removeChild(listaMedicacion.firstChild);
    }

    // Si la lista esta vacia, volvemos a poner el mensaje inicial
    if (listaRecetas.length == 0) {
        let p = document.createElement("p");
        let textoVacio = document.createTextNode("No tiene ningun medicamento recetado aun");
        p.appendChild(textoVacio);
        listaMedicacion.appendChild(p);
        return;
    }

    // Recorremos el array y creamos un <li> por cada medicacion
    for (let i = 0; i < listaRecetas.length; i++) {
        let item = listaRecetas[i];
        let li = document.createElement("li");

        let textoDias;
        if (item.cronica == true) {
            textoDias = "Cronica (365 dias).";
        } else {
            textoDias = item.dias + " dias.";
        }

        let descripcion = item.nombre_medicamento
            + " | Cantidad: " + item.cantidad
            + " | Frecuencia: " + item.frecuencia
            + " | Duración: " + textoDias + " ";
        let nodoTexto = document.createTextNode(descripcion);
        li.appendChild(nodoTexto);

        // Boton para eliminar linea de la lista
        let btnQuitar = document.createElement("button");
        btnQuitar.type = "button";
        btnQuitar.className = "btn-quitar";
        btnQuitar.appendChild(document.createTextNode("Quitar"));
        btnQuitar.onclick = function () {
            quitarMedicacionDeLista(i);
        };

        li.appendChild(btnQuitar);
        listaMedicacion.appendChild(li);
    }
}

// Elimina la medicacion de la posicion indicada
function quitarMedicacionDeLista(indiceABorrar) {
    let nuevaLista = [];

    for (let i = 0; i < listaRecetas.length; i++) {
        if (i != indiceABorrar) {
            nuevaLista.push(listaRecetas[i]);
        }
    }

    listaRecetas = nuevaLista;
    mostrarListaMedicacion();
}

/**
 * VALIDACION DE APARTADO DE DERIVACION
 */
// Comprueba la fecha en cuanto el medico la selecciona en el calendario
function comprobarFechaDerivacionAlCambiar() {
    errorFechaDerivacion.textContent = "";

    if (inputFechaDerivacion.value != "") {
        let mensajeError = validarFechaDerivacion(inputFechaDerivacion.value);
        if (mensajeError != "") {
            errorFechaDerivacion.textContent = mensajeError;
        }
    }
}

// Devuelve "" (vacio) si la fecha es valida, o el mensaje de error
function validarFechaDerivacion(fechaTexto) {
    // Partimos "YYYY-MM-DD" y creamos el objeto de tipo Date
    let partes = fechaTexto.split("-");
    let anio = parseInt(partes[0], 10);
    let mes = parseInt(partes[1], 10) - 1;
    let dia = parseInt(partes[2], 10);
    let fechaElegida = new Date(anio, mes, dia);

    if (isNaN(fechaElegida)) {
        return "Fecha no válida";
    }

    let hoy = new Date();
    hoy.setHours(0, 0, 0, 0);

    // Si es anterior al dia de hoy
    if (fechaElegida < hoy) {
        return "Fecha no válida";
    }

    // Si cae en domingo o sabado (no validas)
    let diaSemana = fechaElegida.getDay();
    if (diaSemana == 0 || diaSemana == 6) {
        return "Por favor, elija un día laborable.";
    }

    // Si supera los 3 meses desde HOY
    let fechaLimite = new Date(hoy.getFullYear(), hoy.getMonth() + 3, hoy.getDate());
    if (fechaElegida > fechaLimite) {
        return "No puedes derivar con más de 3 meses de antelación.";
    }

    return "";
}

/**
 * ENVIO FINAL DE LA CONSULTA (POST DE JSON)
 */
function registrarConsulta(evento) {
    evento.preventDefault();

    mensajeConsulta.textContent = "";
    errorDiagnostico.textContent = "";
    errorEspecialista.textContent = "";
    errorFechaDerivacion.textContent = "";

    let sintomatologia = inputSintomatologia.value;
    let diagnostico = inputDiagnostico.value;
    let hayError = false;

    // El diagnostico es obligatorio
    if (estaVacio(diagnostico)) {
        errorDiagnostico.textContent = "El diagnóstico es obligatorio para registrar la consulta.";
        inputDiagnostico.focus();
        hayError = true;
    }

    // Comprobamos si el medico quiere derivar a un especialista
    let indiceEspecialista = selectEspecialista.selectedIndex;
    let fechaDerivacion = inputFechaDerivacion.value;
    let motivoDerivacion = inputMotivoDerivacion.value;
    let derivacion = null;

    if (indiceEspecialista > 0 || fechaDerivacion != "" || !estaVacio(motivoDerivacion)) {
        let errorEnDerivacion = false;

        if (indiceEspecialista == null || indiceEspecialista == 0) {
            errorEspecialista.textContent = "Selecciona un especialista para derivar al paciente.";
            errorEnDerivacion = true;
        }

        if (fechaDerivacion == "") {
            errorFechaDerivacion.textContent = "Debes elegir una fecha para la cita con el especialista.";
            errorEnDerivacion = true;
        } else {
            let mensajeErrorFecha = validarFechaDerivacion(fechaDerivacion);
            if (mensajeErrorFecha != "") {
                errorFechaDerivacion.textContent = mensajeErrorFecha;
                errorEnDerivacion = true;
            }
        }

        if (errorEnDerivacion == true) {
            hayError = true;
        } else {
            derivacion = {
                id_medico: selectEspecialista.options[indiceEspecialista].value,
                fecha: fechaDerivacion,
                motivo: motivoDerivacion.trim()
            };
        }
    }

    if (hayError == true) {
        return;
    }

    // Deshabilitamos el boton mientras se procesa la peticion
    btnRegistrar.disabled = true;

    // Enviamos todo el paquete en JSON mediante FETCH
    fetch("../../Servidor/PUBLIC/API/consulta.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({
            id_consulta: idConsulta,
            sintomatologia: sintomatologia.trim(),
            diagnostico: diagnostico.trim(),
            recetas: listaRecetas,
            derivacion: derivacion
        })
    })
    .then(function (respuesta) {
        return respuesta.json();
    })
    .then(function (datos) {
        if (datos.ok == true) {
            mensajeConsulta.style.color = "#0f6e8c";
            mensajeConsulta.textContent = datos.mensaje;
            btnRegistrar.textContent = "Guardar cambios";
            // Mostramos el boton para volver al panel inicial del medico
            btnVolverMedico.style.display = "block";
            // Limpiamos los campos de derivacion para no duplicar citas si vuelve a guardar cambios
            selectEspecialista.selectedIndex = 0;
            inputFechaDerivacion.value = "";
            inputMotivoDerivacion.value = "";
        } else {
            mensajeConsulta.style.color = "#b42318";
            mensajeConsulta.textContent = datos.mensaje;
        }
        btnRegistrar.disabled = false;
    })
    .catch(function () {
        mensajeConsulta.style.color = "#b42318";
        mensajeConsulta.textContent = "Error al conectar con el servidor.";
        btnRegistrar.disabled = false;
    });
}

/**
 * CERRAR SESION
 */
function cerrarSesion() {
    fetch("../../Servidor/PUBLIC/API/logout.php", {
        method: "POST"
    })
    .then(function () {
        location.href = "login.html";
    })
    .catch(function () {
        location.href = "login.html";
    });
}