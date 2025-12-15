<?php
session_start();

// Dashboard para distintos puestos
$dashboard_admin_page = "inicio_administrador.php"; 
$dashboard_trabajador_page = "inicio_trabajador.php"; 
$landing_page = "bienvenida.php"; 

// 1. Verificar si ya hay una sesión activa de personal
if (isset($_SESSION['trabajador'])) {
    $puesto_activo = strtolower($_SESSION['puesto']);
    
    // Redirigir según el puesto almacenado en la sesión
    if ($puesto_activo === 'administrador') {
        header("location: " . $dashboard_admin_page); 
    } else {
        header("location: " . $dashboard_trabajador_page); 
    }
    exit;
}

// Variables para recordar correo (usaremos una cookie genérica para el personal)
$correo_recordado = isset($_COOKIE['personal_correo']) ? $_COOKIE['personal_correo'] : '';
$error_message = '';

if (isset($_POST['enviar'])) {
    require("lib_caso_practico3.php");

    // Credenciales de la base de datos
    $server = "localhost";
    $base = "guarderia";
    $usr = "root";
    $pass = "12345";

    // Obtener datos del formulario
    $correo = trim($_POST['correo']);
    $contraseña = trim($_POST['contraseña']);


    $cnx = mysqli_connect($server, $usr, $pass, $base);
    
    
    if ($cnx) {
        
        // Escapar los datos
        $correo = mysqli_real_escape_string($cnx, $correo);
        $contraseña_escapada = mysqli_real_escape_string($cnx, $contraseña);
        
        
        // CONSULTA CLAVE: Obtener todos los datos del trabajador para la sesión
        $query = "SELECT id_trabajador, nombre, puesto FROM trabajadores 
                  WHERE BINARY correo='$correo' 
                  AND BINARY contrasena='$contraseña_escapada' 
                  AND activo=1"; 

        $res = seleccionar($query, $server, $base, $usr, $pass);

        
        if (count($res) > 0) {
            $trabajador = $res[0];
            $puesto = strtolower($trabajador['puesto']); // Convertir a minúsculas para una comparación consistente
            
            // LOGIN EXITOSO: Crear sesión para el trabajador, independientemente del puesto
            $_SESSION['trabajador'] = $trabajador['correo']; 
            $_SESSION['puesto'] = $puesto; 
            $_SESSION['id_trabajador'] = $trabajador['id_trabajador']; 
            $_SESSION['nombre_personal'] = $trabajador['nombre'];

            // Manejo de la cookie 'Recuérdame'
            if (isset($_POST['recordar'])) {
                $expiracion = time() + (86400 * 30); // 30 días
                setcookie('personal_correo', $correo, $expiracion, '/'); 
            } else {
                if (isset($_COOKIE['personal_correo'])) {
                    setcookie('personal_correo', '', time() - 3600, '/'); 
                }
            }

            // 🛑 REDIRECCIÓN CLAVE: Distinción según el valor del campo 'puesto' 🛑
            if ($puesto === 'administrador') {
                // Redirigir a la página de Administrador
                header("location: " . $dashboard_admin_page);
            } else {
                // Redirigir a la página de Trabajador (cubre 'trabajador', 'cuidador', etc.)
                header("location: " . $dashboard_trabajador_page);
            }
            exit;

        } else {
            $error_message = "Credenciales incorrectas o el empleado no está activo.";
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
    <title>Acceso de Personal - HostPet</title>
    <link rel="stylesheet" href="iniciar_sesion.css"> 
</head>
<body>

    <div class="split-container">
        
        <a href="bienvenida.php" class="back-button">Volver al inicio</a>
        
        <div class="left-panel">
            <div class="form-card">
                <div class="form-header">
                    <img src="pata_de_perro.jpg" alt="HostPet Logo">
                    <span>HostPet - Panel Personal</span> </div>

                <h2>Acceso de Personal Autorizado</h2> 
                <?php if ($error_message): ?>
                    <p style="color:red; text-align:center; margin-bottom: 10px; font-weight: bold;"><?php echo $error_message; ?></p>
                <?php endif; ?>

                <form action="" method="POST" autocomplete="off">
                    
                    <div class="input-group">
                        <input type="email" name="correo" placeholder="Correo de Empleado" required 
                            value="<?php echo htmlspecialchars($correo_recordado); ?>">
                    </div>
                    
                    <div class="input-group">
                        <input type="password" name="contraseña" placeholder="Contraseña" required>
                    </div>

                    <div class="remember-me-group">
                        <input type="checkbox" name="recordar" id="recordar_check" value="1" <?php echo ($correo_recordado ? 'checked' : ''); ?>>
                        <label for="recordar_check">Recuérdame en este dispositivo</label>
                    </div>

                    <input type="submit" name="enviar" value="Ingresar"> </form>
                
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