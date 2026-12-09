# Ambulatorio de Quintanilla del Matojo — Práctica Cliente-Servidor (2.º DAW)

Portal web para la gestión de citas, consultas médicas, recetas y derivaciones a especialistas del ambulatorio de Quintanilla del Matojo. El proyecto coordina la parte de **Entorno Cliente** (HTML, CSS y JavaScript con Fetch) y **Entorno Servidor** (PHP, PDO, sesiones y respuestas en JSON).

## Estructura del proyecto

El código está dividido en cliente y servidor, separando en el backend las funciones internas de base de datos (`APP/`) de los puntos de entrada HTTP (`PUBLIC/API/`):

    Ambulatorio-DAW/
    ├── Cliente/
    │   ├── CSS/            
    │   ├── HTML/           
    │   ├── JAVASCRIPT/    
    │   └── img/            
    ├── Servidor/
    │   ├── APP/
    │   │   ├── conexion.php      
    │   │   ├── respuestas.php    
    │   │   ├── sesiones.php      
    │   │   ├── pacientes.php     
    │   │   ├── medicos.php       
    │   │   ├── consultas.php     
    │   │   └── medicamentos.php  
    │   ├── PUBLIC/API/
    │   │   ├── login.php
    │   │   ├── logout.php
    │   │   ├── paciente.php
    │   │   ├── medico.php
    │   │   ├── consulta.php
    │   │   └── medicamentos.php
    │   └── basedatos.sql
    └── README.md

## Instalación y puesta en marcha

1. Coloca la carpeta `Ambulatorio-DAW` dentro del directorio `htdocs` de XAMPP (por ejemplo, `C:\xampp\htdocs\Ambulatorio-DAW`).
2. Inicia **Apache** y **MySQL** desde el panel de control de XAMPP.
3. Entra en **phpMyAdmin** (`http://localhost/phpmyadmin`), ve a la pestaña **Importar** y carga el archivo `Servidor/basedatos.sql`. Esto crea la base de datos `ambulatorio_clase`, todas sus tablas y los datos de prueba.
4. Si tu servidor MySQL usa otro usuario o contraseña, ajústalo en `Servidor/APP/conexion.php` (por defecto está configurado con `localhost`, base de datos `ambulatorio_clase`, usuario `root` y contraseña vacía).
5. Abre el portal en el navegador desde:
   `http://localhost/Ambulatorio-DAW/Cliente/HTML/login.html`

## Usuarios de prueba

Todos los usuarios cargados en `basedatos.sql` tienen las contraseñas encriptadas con `password_hash` y comparten la misma clave de prueba: **`Demo1234`**.

### Pacientes (entran con DNI)
| Usuario (DNI) | Nombre | Contraseña |
| :--- | :--- | :--- |
| `DEMO001` | María Ejemplo | `Demo1234` |
| `DEMO002` | Luis Ejemplo | `Demo1234` |

### Médicos (entran con ID)
| Usuario (ID) | Nombre | Especialidad | Contraseña |
| :--- | :--- | :--- | :--- |
| `1` | Ana Martín | CABECERA | `Demo1234` |
| `2` | Pablo Ruiz | CARDIOLOGÍA | `Demo1234` |
| `3` | Laura López | DERMATOLOGÍA | `Demo1234` |

## Peticiones HTTP (API)

Todas las rutas se encuentran dentro de `Servidor/PUBLIC/API/` y responden en JSON con la clave `ok` (`true` si ha ido bien, `false` si hay error).

### Login y cierre de sesión
* **`POST /Servidor/PUBLIC/API/login.php`**
  Recibe en JSON `tipo` (`"paciente"` o `"medico"`), `usuario` y `password`. Comprueba las credenciales con `password_verify()`, guarda `id`, `nombre` y `tipo` en `$_SESSION` y devuelve la página de destino (`paciente.html` o `medico.html`).
* **`POST /Servidor/PUBLIC/API/logout.php`**
  Vacía la sesión, borra la cookie y destruye la sesión activa.

### Paciente (requiere sesión de paciente)
* **`GET /Servidor/PUBLIC/API/paciente.php`**
  Devuelve los datos personales del paciente, sus próximas citas pendientes, la medicación activa (hasta la fecha actual o posterior), las consultas pasadas con sus recetas asociadas y los médicos que le tratan.
* **`POST /Servidor/PUBLIC/API/paciente.php`**
  Recibe en JSON `medico`, `fecha` (`YYYY-MM-DD`) y `sintomas` (opcional). Valida que el médico esté asignado al paciente y que la fecha sea laborable entre hoy y un máximo de 30 días. Registra la cita como `pendiente` y devuelve su `id`.

### Médico (requiere sesión de médico)
* **`GET /Servidor/PUBLIC/API/medico.php`**
  Devuelve el nombre y especialidad del médico, el número de citas de los próximos 7 días (incluido hoy) y las consultas programadas para hoy con el extracto de los primeros 100 caracteres de sintomatología.

### Consulta médica (requiere sesión de médico propietario de la consulta)
* **`GET /Servidor/PUBLIC/API/consulta.php?id={id}`**
  Devuelve los datos de la consulta, la lista de especialistas disponibles para derivar y las recetas ya guardadas en esa consulta.
* **`POST /Servidor/PUBLIC/API/consulta.php`**
  Recibe en JSON `id_consulta`, `sintomatologia`, `diagnostico` (obligatorio), `recetas` (array de medicamentos con cantidad, frecuencia, días y si es crónica) y `derivacion` (opcional, con `id_medico`, `fecha` laborable a máximo 3 meses y `motivo`). Valida todo en servidor y guarda los cambios dentro de una transacción PDO para que no quede nada a medias si ocurre algún fallo.

### Medicamentos y recetas (requiere sesión iniciada)
* **`GET /Servidor/PUBLIC/API/medicamentos.php`**
  * Sin parámetros: devuelve el catálogo completo de medicamentos ordenados alfabéticamente.
  * Con `?id_consulta={id}`: devuelve las recetas de esa consulta comprobando antes que el usuario tiene permiso para verla.
  * Con `?activos=1` (solo pacientes): devuelve la medicación activa del paciente conectado.
* **`POST /Servidor/PUBLIC/API/medicamentos.php`** (solo médicos)
  Recibe una receta o una lista bajo la clave `recetas` y valida que los medicamentos existan en el catálogo, que cantidad y frecuencia tengan menos de 100 caracteres y que los días sean un entero positivo (o 365 si es crónica).
