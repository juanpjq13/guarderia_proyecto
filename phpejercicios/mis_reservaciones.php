<?php
session_start();

// Verifica si el usuario está logueado
if (!isset($_SESSION['usuario'])) {
    header("location: iniciar_sesion.php"); 
    exit;
}

// ------------------------------------------------------------------
// [CREDENCIALES Y CONEXIÓN A DB]
// ------------------------------------------------------------------
require("lib_caso_practico3.php"); // Incluye tu librería
$server = "localhost";
$base   = "guarderia"; // Tu base de datos
$usr    = "root";      // Tu usuario
$pass   = "12345";     // Tu contraseña

$correo_usuario = $_SESSION['usuario']; 
$nombre_usuario = $correo_usuario;

// Variables para la conexión y datos
$usuario_id = 0;
$reservaciones = [];

// ------------------------------------------------------------------
// LÓGICA: Obtener ID de usuario y Reservaciones
// ------------------------------------------------------------------

// 1. Obtener el ID del usuario logueado
$cnx = @mysqli_connect($server, $usr, $pass, $base);

if ($cnx) {
    $correo_escapado = mysqli_real_escape_string($cnx, $correo_usuario);
    
    // Consulta para obtener el ID y el Nombre/Usuario del cliente
    $query_usuario = "SELECT idusuarios, usuario FROM usuarios WHERE correo = '$correo_escapado'";
    $res_usuario = seleccionar($query_usuario, $server, $base, $usr, $pass);
    
    if (!empty($res_usuario) && isset($res_usuario[0])) {
        $usuario_id = $res_usuario[0]['idusuarios'];
        $nombre_usuario = $res_usuario[0]['usuario']; 
    }
    
    // 2. Obtener las reservaciones del usuario si se encontró su ID
    if ($usuario_id > 0) {
        // Consulta que une reservaciones (r) con mascotas (m)
        $query_reservas = "
            SELECT 
                r.id, 
                m.nombre AS nombre_mascota, 
                r.servicio_tipo, 
                r.fecha_inicio, 
                r.fecha_fin, 
                r.costo_total, 
                r.estado, 
                r.fecha_creacion
            FROM reservaciones r
            JOIN mascotas m ON r.mascota_id = m.idmascotas
            WHERE r.usuario_id = $usuario_id
            ORDER BY r.fecha_inicio DESC;
        ";
        // Ejecutar la consulta SELECT usando la función de tu librería
        $reservaciones = seleccionar($query_reservas, $server, $base, $usr, $pass);
    }
    
    mysqli_close($cnx);
} else {
    // Si la conexión falló, se podría mostrar un mensaje de error si fuera necesario
    // Pero por ahora, simplemente la lista de reservaciones estará vacía.
}

// ------------------------------------------------------------------
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mis Reservaciones - HostPet</title>
    <link rel="stylesheet" href="inicio_guarderia.css"> 
    <link rel="stylesheet" href="mis_reservaciones.css"> 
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
                <a href="mis_reservaciones.php" class="active">Mis Reservaciones</a> <a href="servicios.php">Servicios</a>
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
            <h1>📅 Mis Reservaciones</h1>
            <p>Historial y estado de todos tus servicios contratados.</p>
        </div>

        <?php if (empty($reservaciones)): ?>
            <div class="no-reservations">
                <p>Aún no tienes reservaciones. ¡Haz una <a href="reservaciones.php">aquí</a>!</p>
            </div>
        <?php else: ?>
            <div class="reservations-table-container">
                <table>
                    <thead>
                        <tr>
                            <th># Reserva</th>
                            <th>Mascota</th>
                            <th>Servicio</th>
                            <th>Inicio (Entrega)</th>
                            <th>Fin (Recogida)</th>
                            <th>Costo Total</th>
                            <th>Estado</th>
                            <th>Fecha Creación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservaciones as $reserva): ?>
                            <tr class="status-<?php echo strtolower($reserva['estado']); ?>">
                                <td>#<?php echo htmlspecialchars($reserva['id']); ?></td>
                                <td><?php echo htmlspecialchars($reserva['nombre_mascota']); ?></td>
                                <td><?php echo htmlspecialchars($reserva['servicio_tipo']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($reserva['fecha_inicio'])); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($reserva['fecha_fin'])); ?></td>
                                <td>$<?php echo number_format($reserva['costo_total'], 2); ?></td>
                                <td><span class="status-badge"><?php echo htmlspecialchars($reserva['estado']); ?></span></td>
                                <td><?php echo date('d/m/Y', strtotime($reserva['fecha_creacion'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    </div>
</body>
</html>