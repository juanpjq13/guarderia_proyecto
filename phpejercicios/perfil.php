<?php
session_start();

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
$datos_usuario = false; 
$id_usuario = null;

// --- 2. OBTENCIÓN DE DATOS DEL USUARIO ---
$cnx = mysqli_connect($server, $usr, $pass, $base);

if ($cnx) {
    $correo_escapado = mysqli_real_escape_string($cnx, $correo_usuario_session);
    $query_datos = "SELECT idusuarios, usuario, telefono, correo FROM usuarios WHERE correo = '$correo_escapado'";
    
    $res = seleccionar($query_datos, $server, $base, $usr, $pass);
    
    if (!empty($res) && is_array($res) && count($res) > 0) {
        $datos_usuario = $res[0];
        $id_usuario = $datos_usuario['idusuarios']; 
    }
    
    mysqli_close($cnx);
} 

// --- 3. ASIGNACIÓN DE VARIABLES DE DISPLAY ---
if (is_array($datos_usuario)) {
    $nombre_completo = isset($datos_usuario['usuario']) ? $datos_usuario['usuario'] : "Nombre no encontrado"; 
    $correo_display = isset($datos_usuario['correo']) ? $datos_usuario['correo'] : $correo_usuario_session; 
    $telefono_display = (isset($datos_usuario['telefono']) && !empty($datos_usuario['telefono'])) ? $datos_usuario['telefono'] : ""; 
} else {
    $nombre_completo = "Nombre no encontrado"; 
    $correo_display = $correo_usuario_session; 
    $telefono_display = "";
}

$nombre_usuario = $nombre_completo; 

// --- 4. LÓGICA DE MENSAJES DE ESTADO (Usada en el HTML) ---
$mensaje_alerta = "";
$clase_alerta = "";

if (isset($_GET['status'])) {
    if ($_GET['status'] == 'success') {
        $mensaje_alerta = "¡Información actualizada correctamente!";
        $clase_alerta = "alert-success";
    } elseif ($_GET['status'] == 'error') {
        $mensaje_alerta = "Error al guardar los cambios. Inténtalo de nuevo.";
        $clase_alerta = "alert-error";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mi Perfil - HostPet</title>
    <link rel="stylesheet" href="inicio_guarderia.css"> 
    <link rel="stylesheet" href="perfil.css">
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
                <a href="servicios.php">Servicios</a> 
                <a href="perfil.php" class="active">Perfil</a> 
                <a href="ayuda.php">Ayuda</a>
            </div>
        </div>

        <div class="profile-logout">
            <div class="profile-info">
                <div class="avatar">
                    <img src="inicio de sesion.jpg" alt="Avatar del usuario" class="avatar-img-small">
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
            <h1>Mi perfil</h1>
            <p>Administra la información de tu cuenta.</p>
        </div>

        <?php if (!empty($mensaje_alerta)): ?>
        <div class="status-alert <?php echo $clase_alerta; ?>">
            <?php echo $mensaje_alerta; ?>
        </div>
        <?php endif; ?>
        
        <div class="profile-card">
            <div class="profile-header">
                <div class="avatar-large">
                    <img src="inicio de sesion.jpg" alt="Avatar del usuario" class="avatar-img-large">
                </div>
                <h2><?php echo htmlspecialchars($nombre_completo); ?></h2>
                <p><?php echo htmlspecialchars($correo_display); ?></p>
            </div>
            
            <form action="actualizar_perfil.php" method="POST">
                
                <input type="hidden" name="idusuario" value="<?php echo htmlspecialchars($id_usuario); ?>">
                
                <div class="input-group-profile">
                    <label for="nombre">Nombre Completo:</label>
                    <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($nombre_completo); ?>" required readonly>
                </div>
                
                <div class="input-group-profile">
                    <label for="correo">Correo electrónico:</label>
                    <input type="email" id="correo" name="correo" value="<?php echo htmlspecialchars($correo_display); ?>" required readonly>
                </div>
                
                <div class="input-group-profile">
                    <label for="telefono">Teléfono:</label>
                    <input type="tel" id="telefono" name="telefono" value="<?php echo htmlspecialchars($telefono_display); ?>" required readonly>
                </div>

                <div class="button-group">
                    <button type="button" id="edit-button" class="btn-edit" onclick="toggleEditMode()">Editar información</button>
                    <button type="submit" id="save-button" class="btn-save" style="display: none;">Guardar cambios</button>
                    <a href="logout_caso_practico3.php" class="btn-logout">Cerrar Sesión</a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function toggleEditMode() {
            const nombreInput = document.getElementById('nombre');
            const telefonoInput = document.getElementById('telefono');
            
            const editButton = document.getElementById('edit-button');
            const saveButton = document.getElementById('save-button');
            
            const isEditing = nombreInput.readOnly; 
            
            nombreInput.readOnly = !isEditing;
            telefonoInput.readOnly = !isEditing;
            
            nombreInput.classList.toggle('editable', isEditing);
            telefonoInput.classList.toggle('editable', isEditing);

            if (isEditing) {
                editButton.style.display = 'none';
                saveButton.style.display = 'inline-block'; 
            } else {
                saveButton.style.display = 'none';
                editButton.style.display = 'inline-block';
            }
        }
    </script>
</body>
</html>