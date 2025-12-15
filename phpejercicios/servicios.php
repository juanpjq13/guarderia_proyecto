<?php
session_start();

// Redirigir si el usuario no ha iniciado sesión
if (!isset($_SESSION['usuario'])) {
    header("location: iniciar_sesion.php"); 
    exit;
}

require("lib_caso_practico3.php");

// --- 1. CONFIGURACIÓN DE CONEXIÓN ---
$server = "localhost";
$base   = "guarderia";
$usr    = "root";
$pass   = "12345";

$correo_usuario_session = $_SESSION['usuario']; 
$nombre_usuario = "Usuario Desconocido"; // Valor por defecto

// --- 2. OBTENCIÓN DEL NOMBRE DEL USUARIO DE LA BASE DE DATOS ---
$cnx = mysqli_connect($server, $usr, $pass, $base);

if ($cnx) {
    $correo_escapado = mysqli_real_escape_string($cnx, $correo_usuario_session);
    
    // Solo necesitamos el campo 'usuario' para mostrar el nombre
    $query_nombre = "SELECT usuario FROM usuarios WHERE correo = '$correo_escapado'";
    
    // Usamos la función seleccionar() de la librería
    $res = seleccionar($query_nombre, $server, $base, $usr, $pass);
    
    if (!empty($res) && is_array($res) && count($res) > 0) {
        // La columna en la BD se llama 'usuario', la usamos para obtener el nombre
        $nombre_usuario = $res[0]['usuario']; 
    }
    
    mysqli_close($cnx);
} 

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nuestros Servicios - HostPet</title>
    <link rel="stylesheet" href="inicio_guarderia.css"> 
    <link rel="stylesheet" href="servicios.css">
</head>
<body>

    <div class="sidebar">
        <div class="top-section">
            <div class="logo-section">
                <img src="pata_de_perro.jpg" alt="HostPet Logo">
                <span>HostPet</span>
            </div>

            <div class="nav-menu">
                <a href="inicio_guarderia.php">Inicio</a>
                <a href="mascotas.php">Mascotas</a>
                <a href="reservaciones.php">Reservaciones</a>
                <a href="mis_reservaciones.php">Mis Reservaciones</a>
                <a href="servicios.php" class="active">Servicios</a>
                <a href="perfil.php">Perfil</a> 
                <a href="ayuda.php">Ayuda</a>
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
        <div class="header">
            <h1>Nuestros Servicios</h1>
            <p>Descubre todo lo que ofrecemos para asegurar el bienestar, diversión y cuidado de tu mascota mientras no estás.</p>
        </div>

        <div class="services-container">
            
            <div class="service-card">
                <div class="service-icon">
                    <img src="diurna.jpg" alt="Icono Guardería Diurna">
                </div>
                <h2>Guardería Diurna</h2>
                <p>Cuidado profesional durante el día con amplios espacios de juego, socialización supervisada y atención individualizada. Ideal para mascotas con energía.</p>
                <ul class="features">
                    <li>Tiempo de juego en grupo</li>
                    <li>Paseos y ejercicios</li>
                    <li>Descansos supervisados</li>
                </ul>
            </div>

            <div class="service-card">
                <div class="service-icon">
                    <img src="alojamiento.jpg" alt="Icono Alojamiento Nocturno">
                </div>
                <h2>Alojamiento Nocturno</h2>
                <p>Estancia segura y confortable durante la noche. Incluye cena, comodidad y monitoreo constante. Tu mascota se sentirá como en casa.</p>
                <ul class="features">
                    <li>Habitaciones individuales</li>
                    <li>Monitoreo 24/7</li>
                    <li>Paseo antes de dormir</li>
                </ul>
            </div>

            <div class="service-card">
                <div class="service-icon">
                    <img src="baño.jpg" alt="Icono Baño y Estética">
                </div>
                <h2>Baño y Estética</h2>
                <p>Servicio completo de peluquería, baño con productos hipoalergénicos, corte de uñas y limpieza de oídos. ¡Regresa limpio y feliz!</p>
                <ul class="features">
                    <li>Champú premium</li>
                    <li>Corte de pelo (opcional)</li>
                    <li>Cepillado dental</li>
                </ul>
            </div>

        </div> 
    </div> 
</body>
</html>