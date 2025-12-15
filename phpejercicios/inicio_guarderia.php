<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header("location: iniciar_sesion.php"); 
    exit;
}

require("lib_caso_practico3.php");

$server = "localhost";
$base = "guarderia";
$usr = "root";
$pass = "12345";

$correo_usuario = $_SESSION['usuario']; 
$nombre_usuario = $correo_usuario; 
$id_usuario = null;
$mascotas_recientes = []; // Array para almacenar las mascotas
$reservaciones_recientes = []; // NUEVO: Array para almacenar las reservaciones

$cnx = mysqli_connect($server, $usr, $pass, $base);

if ($cnx) {
    
    $correo_escapado = mysqli_real_escape_string($cnx, $correo_usuario);

    // 1. Consulta para obtener el ID y el nombre del usuario
    $query_usuario = "SELECT idusuarios, usuario FROM usuarios WHERE correo = '$correo_escapado'";
    $res_usuario = seleccionar($query_usuario, $server, $base, $usr, $pass);
    
    if (!empty($res_usuario) && isset($res_usuario[0]['idusuarios'])) {
        $id_usuario = $res_usuario[0]['idusuarios']; 
        $nombre_usuario = $res_usuario[0]['usuario']; 

        // 2. Consulta de mascotas para el dashboard
        if ($id_usuario !== null) {
            // Mascotas recientes
            $query_mascotas = "SELECT nombre, tipo_animal, edad 
                               FROM mascotas 
                               WHERE idusuario = '$id_usuario'
                               ORDER BY idmascotas DESC
                               LIMIT 3";
                                
            $res_mascotas = seleccionar($query_mascotas, $server, $base, $usr, $pass);
            
            if (!empty($res_mascotas)) {
                $mascotas_recientes = $res_mascotas;
            }

            // 3. NUEVA CONSULTA: Reservaciones recientes (MODIFICACIÓN 2)
            $query_reservaciones = "
                SELECT 
                    r.id, 
                    m.nombre AS nombre_mascota, 
                    r.servicio_tipo, 
                    r.fecha_inicio, 
                    r.estado
                FROM reservaciones r
                JOIN mascotas m ON r.mascota_id = m.idmascotas
                WHERE r.usuario_id = '$id_usuario'
                ORDER BY r.fecha_creacion DESC
                LIMIT 3
            ";

            $res_reservaciones = seleccionar($query_reservaciones, $server, $base, $usr, $pass);

            if (!empty($res_reservaciones)) {
                $reservaciones_recientes = $res_reservaciones;
            }
        }
    }
    
    mysqli_close($cnx);
} 

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inicio - HostPet </title>
    <link rel="stylesheet" href="inicio_guarderia.css">
    </head>
<body>

    <div class="sidebar">
        <div class="top-section">
            <div class="logo-section">
                <img src="pata_de_perro.jpg" alt="HostPet Logo">
                <span>HostPet</span>
            </div>

            <div class="nav-menu">
                <a href="inicio_guarderia.php" class="active">Inicio</a>
                <a href="mascotas.php">Mascotas</a>
                <a href="reservaciones.php">Reservaciones</a>
                <a href="mis_reservaciones.php">Mis Reservaciones</a> <a href="servicios.php">Servicios</a>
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
        <div class="welcome-header">
            <h1>Hola, <?php echo htmlspecialchars($nombre_usuario); ?></h1>
            <p>Administra tus mascotas y reservaciones</p>
        </div>

        <div class="quick-access-grid">
            <a href="agregar_mascota.php" class="access-card card-add">
                <div class="icon">
                    <img src="logo.jpg" alt="Agregar Mascota" class="access-img-large"> 
                </div>
                <span>Agregar mascota</span>
            </a>
            
            <a href="servicios.php" class="access-card card-services">
                <div class="icon">
                    <img src="logobaño.jpg" alt="Icono Servicios" class="access-img-large">
                </div>
                <span>Servicios</span>
            </a>
            
            <a href="reservaciones.php" class="access-card card-reservations">
                <div class="icon">
                    <img src="reservaciones.jpg" alt="Icono Reservaciones" class="access-img-large">
                </div>
                <span>Nueva Reservación</span> </a>
            
            <a href="perfil.php" class="access-card card-profile">
                <div class="icon">
                    <img src="inicio de sesion.jpg" alt="Ícono de perfil" class="access-icon-img" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <span>Mi perfil</span>
            </a>
        </div>

        <div class="list-section">
            <div class="list-header">
                <h2>Mis mascotas</h2>
                <a href="mascotas.php">Ver todas</a>
            </div>
            
            <?php if (!empty($mascotas_recientes)): ?>
                <div class="pet-list-dashboard"> 
                    <?php foreach ($mascotas_recientes as $pet): ?>
                    <div class="pet-card-dashboard">
                        <div class="pet-icon-dashboard">
                            <?php 
                                // Mapeo para mostrar un emoji
                                $iconos = ['perro' => '🐶', 'gato' => '🐱', 'pajaro' => '🐦', 'conejo' => '🐰', 'hamster' => '🐹'];
                                $tipo_lower = strtolower($pet['tipo_animal']);
                                echo isset($iconos[$tipo_lower]) ? $iconos[$tipo_lower] : '🐾';
                            ?>
                        </div>
                        <div class="pet-details-dashboard">
                            <h4><?php echo htmlspecialchars($pet['nombre']); ?></h4>
                            <p><?php echo htmlspecialchars($pet['tipo_animal']); ?>, <?php echo htmlspecialchars($pet['edad']); ?> años</p>
                        </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>No tienes mascotas agregadas aún. <a href="mascotas.php">Agrégalas aquí</a>.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="list-section" style="margin-top: 40px;">
            <div class="list-header">
                <h2>Reservaciones recientes</h2>
                <a href="mis_reservaciones.php">Ver todas</a>
            </div>
            
            <?php if (!empty($reservaciones_recientes)): ?>
                <div class="pet-list-dashboard"> 
                    <?php foreach ($reservaciones_recientes as $reserva): ?>
                    <div class="pet-card-dashboard status-<?php echo strtolower($reserva['estado']); ?>">
                        <div class="pet-details-dashboard">
                            <h4>
                                #<?php echo htmlspecialchars($reserva['id']); ?> - <?php echo htmlspecialchars($reserva['servicio_tipo']); ?>
                            </h4>
                            <p>
                                Mascota: <?php echo htmlspecialchars($reserva['nombre_mascota']); ?> | 
                                Fecha: <?php echo date('d/m/Y', strtotime($reserva['fecha_inicio'])); ?>
                            </p>
                        </div>
                        <span class="status-badge-dashboard status-<?php echo strtolower($reserva['estado']); ?>">
                            <?php echo htmlspecialchars($reserva['estado']); ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>No tienes reservaciones aún.</p>
                </div>
            <?php endif; ?>
        </div>
        </div>

</body>
</html>