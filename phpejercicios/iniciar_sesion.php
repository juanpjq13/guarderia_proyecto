<?php
session_start();
$dashboard_page = "inicio_guarderia.php"; 
$landing_page = "bienvenida.php"; 
$correo_recordado = ''; 
if (isset($_SESSION['usuario'])) {
   
    header("location: " . $dashboard_page); 
    exit;
}




if (isset($_COOKIE['usuario'])) {
    $correo_recordado = $_COOKIE['usuario'];
}


$error_message = '';
if (isset($_POST['enviar'])) {
    require("lib_caso_practico3.php");

    $server = "localhost";
    $base   = "guarderia";
    $usr    = "root";
    $pass   = "12345";

    
    $correo = trim($_POST['correo']);
    $contraseña = trim($_POST['contraseña']);


    $cnx = mysqli_connect($server, $usr, $pass, $base);
    
    
    if ($cnx) {
        
        
        $correo = mysqli_real_escape_string($cnx, $correo);
        $contraseña_escapada = mysqli_real_escape_string($cnx, $contraseña);
        
        
        $query = "SELECT * FROM usuarios 
                  WHERE BINARY correo='$correo' 
                  AND BINARY contraseña='$contraseña_escapada'"; 

        $res = seleccionar($query, $server, $base, $usr, $pass);

        
        if (count($res) > 0) {
            $_SESSION['usuario'] = $correo; 

      
            if (isset($_POST['recordar'])) {
         
                $expiracion = time() + (86400 * 30); 
           
                setcookie('usuario', $correo, $expiracion, '/'); 
            } else {
                
                if (isset($_COOKIE['usuario'])) {
                    setcookie('usuario', '', time() - 3600, '/'); 
                }
            }

           
            header("location: " . $dashboard_page);
            exit;
        } else {
            $error_message = "El usuario/correo o la contraseña no coinciden.";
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
    <title>Iniciar Sesión - HostPet</title>
    <link rel="stylesheet" href="iniciar_sesion.css"> 
</head>
<body>

    <div class="split-container">
        
        <a href="bienvenida.php" class="back-button">Volver al inicio</a>
        
        <div class="left-panel">
            <div class="form-card">
                <div class="form-header">
                    <img src="pata_de_perro.jpg" alt="HostPet Logo">
                    <span>HostPet</span>
                </div>

                <h2>Iniciar Sesión</h2>

                <?php if ($error_message): ?>
                    <p style="color:red; text-align:center; margin-bottom: 10px; font-weight: bold;"><?php echo $error_message; ?></p>
                <?php endif; ?>

                <form action="" method="POST" autocomplete="off">
                    
                    <div class="input-group">
                        <input type="email" name="correo" placeholder="Correo" required 
                            value="<?php echo htmlspecialchars($correo_recordado); ?>">
                    </div>
                    
                    <div class="input-group">
                        <input type="password" name="contraseña" placeholder="Contraseña" required>
                    </div>

                    <div class="remember-me-group">
                        <input type="checkbox" name="recordar" id="recordar_check" value="1" <?php echo ($correo_recordado ? 'checked' : ''); ?>>
                        <label for="recordar_check">Recuérdame</label>
                    </div>

                    <input type="submit" name="enviar" value="Iniciar Sesión">

                    <div class="forgot-password">
                        ¿Olvidaste tu contraseña? <a href="#">Click aquí</a>
                    </div>
                </form>

                <div class="register-prompt">
                    ¿No tienes una cuenta? <a href="registrarse.php">Regístrate aquí</a>
                </div>
                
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