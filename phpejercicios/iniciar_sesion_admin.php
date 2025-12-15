<?php
session_start();
// Dashboard para administradores (diferente al de clientes)
$dashboard_admin_page = "inicio_administrador.php"; 
$landing_page = "bienvenida.php"; 

// Si ya existe una sesión de administrador, redirigir al dashboard
if (isset($_SESSION['admin'])) {
    header("location: " . $dashboard_admin_page); 
    exit;
}

// Variables para recordar correo (si se usó antes)
$correo_recordado = ''; 
if (isset($_COOKIE['admin_correo'])) {
    $correo_recordado = $_COOKIE['admin_correo'];
}


$error_message = '';
if (isset($_POST['enviar'])) {
    require("lib_caso_practico3.php");

    // Credenciales de la base de datos
    $server = "localhost";
    $base   = "guarderia";
    $usr    = "root";
    $pass   = "12345";

    // Obtener datos del formulario
    $correo = trim($_POST['correo']);
    $contraseña = trim($_POST['contraseña']);


    $cnx = mysqli_connect($server, $usr, $pass, $base);
    
    
    if ($cnx) {
        
        // Escapar los datos
        $correo = mysqli_real_escape_string($cnx, $correo);
        $contraseña_escapada = mysqli_real_escape_string($cnx, $contraseña);
        
        
        // *** CAMBIO CLAVE: Usamos la tabla 'trabajadores' y la columna 'contrasena' ***
        $query = "SELECT * FROM trabajadores 
                  WHERE BINARY correo='$correo' 
                  AND BINARY contrasena='$contraseña_escapada' 
                  AND activo=1"; // Solo permite acceso si el trabajador está activo

        $res = seleccionar($query, $server, $base, $usr, $pass);

        
        if (count($res) > 0) {
            // LOGIN EXITOSO: Crear sesión para ADMINISTRADOR
            $_SESSION['admin'] = $correo; 
            $_SESSION['puesto'] = $res[0]['puesto']; // Guardar el puesto para permisos

            // Manejo de la cookie 'Recuérdame' (usando 'admin_correo' para diferenciar)
            if (isset($_POST['recordar'])) {
                $expiracion = time() + (86400 * 30); // 30 días
                setcookie('admin_correo', $correo, $expiracion, '/'); 
            } else {
                // Si no marcó recordar, eliminar la cookie si existe
                if (isset($_COOKIE['admin_correo'])) {
                    setcookie('admin_correo', '', time() - 3600, '/'); 
                }
            }

            // Redirigir al dashboard de administración
            header("location: " . $dashboard_admin_page);
            exit;
        } else {
            $error_message = "Credenciales incorrectas o el administrador no está activo.";
        }
        
        
        mysqli_close($cnx); 
        
    } else {
      
        $error_message = "Error de conexión a la base de datos.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acceso de Administración - HostPet</title>
    <link rel="stylesheet" href="iniciar_sesion.css"> 
</head>
<body>

    <div class="split-container">
        
        <a href="bienvenida.php" class="back-button">Volver al inicio</a>
        
        <div class="left-panel">
            <div class="form-card">
                <div class="form-header">
                    <img src="pata_de_perro.jpg" alt="HostPet Logo">
                    <span>HostPet - Panel Admin</span> </div>

                <h2>Acceso para Administradores</h2> <?php if ($error_message): ?>
                    <p style="color:red; text-align:center; margin-bottom: 10px; font-weight: bold;"><?php echo $error_message; ?></p>
                <?php endif; ?>

                <form action="" method="POST" autocomplete="off">
                    
                    <div class="input-group">
                        <input type="email" name="correo" placeholder="Correo de Administrador" required 
                            value="<?php echo htmlspecialchars($correo_recordado); ?>">
                    </div>
                    
                    <div class="input-group">
                        <input type="password" name="contraseña" placeholder="Contraseña" required>
                    </div>

                    <div class="remember-me-group">
                        <input type="checkbox" name="recordar" id="recordar_check" value="1" <?php echo ($correo_recordado ? 'checked' : ''); ?>>
                        <label for="recordar_check">Recuérdame en este dispositivo</label>
                    </div>

                    <input type="submit" name="enviar" value="Acceder al Panel"> </form>
                
            </div>
        </div>

        <div class="right-panel">
            <div class="image-collage-grid">
                <img src="perro.jpg" alt="Perro" class="collage-image collage-item-1">
                <img src="gato.jpg" alt="Gato" class="collage-image collage-item-2">
                <img src="conejo.jpg" alt="Conejo" class="collage-image collage-item-3">
                
                <img src="conejos.jpg" alt="Varios conejos" class="collage-image collage-item-4">
                <img src="conejo2.jpg" alt="Conejo 2" class="collage-image collage-item-5">
                <img src="perro_gato.jpg" alt="Perro y gato juntos" class="collage-image collage-item-6">
                <img src="mascotas.jpg" alt="Grupo de mascotas" class="collage-image collage-item-7">

                <img src="perro2.jpg" alt="Perro sonriendo" class="collage-image collage-item-8">
                <img src="guarderia.jpg" alt="Instalaciones de la guardería" class="collage-image collage-item-9">
                <img src="juguetones.jpg" alt="Mascotas jugando" class="collage-image collage-item-10">
            </div>
        </div>

    </div>
</body>
</html>