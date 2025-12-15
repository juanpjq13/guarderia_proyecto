<?php
session_start();

// Redirigir si no está logueado
if (!isset($_SESSION['usuario'])) {
    header("location: iniciar_sesion.php"); 
    exit;
}

// --- CONEXIÓN Y OBTENCIÓN DE DATOS DEL USUARIO ---

require("lib_caso_practico3.php");

$server = "localhost";
$base   = "guarderia";
$usr    = "root";
$pass   = "12345";

$correo_usuario = $_SESSION['usuario']; 
$nombre_usuario = $correo_usuario; 
$id_usuario = null;
$mascotas = []; // Array para almacenar las mascotas del usuario

// Conectar y obtener el nombre y el ID
$cnx = mysqli_connect($server, $usr, $pass, $base);

if ($cnx) {
    $correo_escapado = mysqli_real_escape_string($cnx, $correo_usuario);
    
    // Consulta combinada para eficiencia: obtener el ID y el nombre
    $query_usuario = "SELECT idusuarios, usuario FROM usuarios WHERE correo = '$correo_escapado'";
    $res_usuario = seleccionar($query_usuario, $server, $base, $usr, $pass);
    
    if (!empty($res_usuario) && isset($res_usuario[0]['idusuarios'])) {
        $id_usuario = $res_usuario[0]['idusuarios']; 
        $nombre_usuario = $res_usuario[0]['usuario']; 

        // --- CONSULTA DE MASCOTAS ---
        if ($id_usuario !== null) {
            $query_mascotas = "SELECT idmascotas, nombre, tipo_animal, edad, tamano, notas_especiales 
                               FROM mascotas 
                               WHERE idusuario = '$id_usuario'
                               ORDER BY nombre ASC";
                                
            $res_mascotas = seleccionar($query_mascotas, $server, $base, $usr, $pass);
            
            if (!empty($res_mascotas)) {
                $mascotas = $res_mascotas;
            }
        }
    }
    
    mysqli_close($cnx);
} 
// --- FIN OBTENCIÓN DE DATOS ---
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mis Mascotas - HostPet</title>
    <link rel="stylesheet" href="inicio_guarderia.css"> 
    <link rel="stylesheet" href="mascotas.css">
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
                <a href="mascotas.php" class="active">Mascotas</a>
                <a href="reservaciones.php">Reservaciones</a>
                <a href="mis_reservaciones.php">Mis Reservaciones</a>
                <a href="servicios.php">Servicios</a>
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
            <a href="inicio_guarderia.php" class="back-link"> &lt; Volver al inicio</a>
            <h1>Mis mascotas</h1>
            <p>Administra la información de tus amigos peludos.</p>
        </div>

        <div class="pet-list-actions">
            <a href="agregar_mascota.php" class="btn-primary">
            Agregar nueva mascota
            </a>
        </div>
        
        <div class="pet-list-container">
            <?php if (!empty($mascotas)): ?>
                
                <?php foreach ($mascotas as $pet): ?>
                    <div class="pet-card">
                        <div class="pet-icon-container">
                            <span class="pet-icon"><?php 
                                // Mapeo de iconos (puedes ajustar o usar imágenes)
                                $iconos = ['perro' => '🐶', 'gato' => '🐱', 'pajaro' => '🐦', 'conejo' => '🐰', 'hamster' => '🐹'];
                                echo isset($iconos[strtolower($pet['tipo_animal'])]) ? $iconos[strtolower($pet['tipo_animal'])] : '🐾';
                            ?></span>
                        </div>
                        <div class="pet-details">
                            <h3><?php echo htmlspecialchars($pet['nombre']); ?></h3>
                            <p>
                                Tipo: <?php echo htmlspecialchars($pet['tipo_animal']); ?> | 
                                Edad: <?php echo htmlspecialchars($pet['edad']); ?> años | 
                                Tamaño: <?php echo htmlspecialchars($pet['tamano']); ?>
                            </p>
                            <?php if (!empty($pet['notas_especiales'])): ?>
                                <p class="notes">Notas: <?php echo htmlspecialchars(substr($pet['notas_especiales'], 0, 50)) . '...'; ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="pet-actions">
                            <a href="editar_mascota.php?id=<?php echo $pet['idmascotas']; ?>" class="btn-secondary">Editar</a>
                            <a href="eliminar_mascota.php?id=<?php echo $pet['idmascotas']; ?>" class="btn-delete">Eliminar</a>
                        </div>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>
                <div class="empty-state">
                    <p>Aún no tienes mascotas registradas. ¡Agrega a tu primer amiguito!</p>
                </div>
            <?php endif; ?>
        </div>
        </div>
</body>
</html>