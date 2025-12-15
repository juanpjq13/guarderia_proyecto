<?php
session_start();

// Redirigir si no está logueado
if (!isset($_SESSION['usuario'])) {
    header("location: iniciar_sesion.php"); 
    exit;
}

// Definir la página actual para marcar el enlace correcto como activo en el sidebar
$current_page = 'ayuda'; 

// --- CONEXIÓN A LA BASE DE DATOS Y OBTENCIÓN DEL NOMBRE REAL ---

// Incluir el archivo de funciones de la base de datos (asumo que se mantiene)
require("lib_caso_practico3.php");

// Credenciales de la base de datos
$server = "localhost";
$base   = "guarderia";
$usr    = "root";
$pass   = "12345";

// Obtener el correo del usuario de la sesión
$correo_usuario = $_SESSION['usuario']; 
$nombre_usuario = $correo_usuario; 

// Conectar y obtener el nombre
$cnx = mysqli_connect($server, $usr, $pass, $base);

if ($cnx) {
    $correo_escapado = mysqli_real_escape_string($cnx, $correo_usuario);
    // Nota: El campo de la tabla usuarios debería ser 'nombre' o similar, pero usamos 'usuario' basado en tu ejemplo.
    $query_nombre = "SELECT usuario FROM usuarios WHERE correo = '$correo_escapado'"; 
    $res = seleccionar($query_nombre, $server, $base, $usr, $pass);
    
    if (!empty($res) && isset($res[0]['usuario'])) {
        $nombre_usuario = $res[0]['usuario']; 
    }
    
    mysqli_close($cnx);
} 
// --- FIN OBTENCIÓN DEL NOMBRE ---

$titulo_pagina = "Ayuda y Preguntas Frecuentes (FAQ) - HostPet";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo_pagina; ?></title>
    <link rel="stylesheet" href="inicio_guarderia.css">
    <link rel="stylesheet" href="ayuda.css">
</head>
<body>
    
    <div class="sidebar">
        <div class="top-section">
            <div class="logo-section">
                <img src="pata_de_perro.jpg" alt="HostPet Logo">
                <span>HostPet</span>
            </div>

            <div class="nav-menu">
                <a href="inicio_guarderia.php" class="<?php echo ($current_page == 'inicio') ? 'active' : ''; ?>">Inicio</a>
                <a href="mascotas.php" class="<?php echo ($current_page == 'mascotas') ? 'active' : ''; ?>">Mascotas</a>
                <a href="reservaciones.php" class="<?php echo ($current_page == 'reservaciones') ? 'active' : ''; ?>">Reservaciones</a>
                <a href="mis_reservaciones.php" class="<?php echo ($current_page == 'mis_reservaciones') ? 'active' : ''; ?>">Mis Reservaciones</a>
                <a href="servicios.php" class="<?php echo ($current_page == 'servicios') ? 'active' : ''; ?>">Servicios</a>
                <a href="perfil.php" class="<?php echo ($current_page == 'perfil') ? 'active' : ''; ?>">Perfil</a>
                <a href="ayuda.php" class="<?php echo ($current_page == 'ayuda') ? 'active' : ''; ?>">Ayuda</a> 
            </div>
        </div>

        <div class="profile-logout">
            <div class="profile-info">
                <div class="avatar" style="width: 50px; height: 50px; overflow: hidden; border-radius: 50%;">
                    <img src="inicio de sesion.jpg" alt="Avatar del usuario" class="avatar-img-small" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <span><?php echo htmlspecialchars($nombre_usuario); ?></span>
            </div>
            <div class="sign-out">
                <a href="logout_caso_practico3.php">Cerrar sesión</a>
            </div>
        </div>
    </div>
    <div class="main-content">
        <a href="inicio_guarderia.php" class="back-link"> &lt; Volver al inicio</a>

        <div class="ayuda-container">
            <header class="ayuda-header">
                <h1>Centro de Ayuda de HostPet</h1>
                <p>Encuentra respuestas a tus dudas sobre reservaciones, servicios y precios.</p>
            </header>

            <section class="seccion-faq">
                <h2 class="seccion-titulo">I. Preguntas sobre Servicios y Costos</h2>

                <div class="faq-item">
                    <h3 class="faq-pregunta">¿Cuáles son los tipos de servicios y sus costos?</h3>
                    <div class="faq-respuesta">
                        <p>Ofrecemos tres tipos principales de servicios, los cuales puedes reservar por día:</p>
                        <ul>
                            <li>-Alojamiento Diurno: Cuidado durante el día (9 AM - 5 PM). Costo: $150 MXN / Día.</li>
                            <li>-Guardería (Noche): Estancia completa, incluye una noche. Costo: $350 MXN / Noche.</li>
                            <li>-Baños y Limpieza: Servicio de limpieza y aseo. Costo: $100 MXN / Servicio.</li>
                        </ul>
                    </div>
                </div>

                <div class="faq-item">
                    <h3 class="faq-pregunta">¿Qué incluyen los servicios de Guardería?</h3>
                    <div class="faq-respuesta">
                        <p>La Guardería incluye alimentación, paseos programados, juegos interactivos y supervisión constante por nuestro equipo certificado. La hora de recogida es a las 11:00 AM del día siguiente.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <h3 class="faq-pregunta">¿Necesito proporcionar la comida de mi mascota?</h3>
                    <div class="faq-respuesta">
                        <p>Sí, por la salud y seguridad de su mascota, solicitamos a todos los clientes traer la porción exacta de alimento para la duración de su estancia. Esto ayuda a prevenir malestares estomacales por cambios de dieta.</p>
                    </div>
                </div>
            </section>

            <section class="seccion-faq">
                <h2 class="seccion-titulo">II. Preguntas sobre Reservaciones</h2>

                <div class="faq-item">
                    <h3 class="faq-pregunta">¿Cómo sé si mi reserva fue confirmada?</h3>
                    <div class="faq-respuesta">
                        <p>Una vez que envías el formulario, tu reserva entra en estado "Pendiente" y recibirás un ID de reserva. Nuestro equipo la revisará. El estado final se actualizará en la sección "Mis Reservas" en un plazo de 2 horas laborables.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <h3 class="faq-pregunta">¿Puedo cancelar o modificar una reserva?</h3>
                    <div class="faq-respuesta">
                        <p>Las modificaciones o cancelaciones deben solicitarse con al menos 24 horas de anticipación. Por favor, contáctanos a través de nuestro correo electrónico o por teléfono para procesar tu solicitud.</p>
                    </div>
                </div>
            </section>

            <footer class="ayuda-footer">
                <p>¿No encontraste lo que buscabas? Contáctanos a nuestro correo: <a href="mailto:contacto@hostpet.com">contacto@hostpet.com</a></p>
            </footer>
        </div>
    </div>
</body>
</html>