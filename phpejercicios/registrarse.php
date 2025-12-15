<?php

session_start();


$server = "localhost";
$base   = "guarderia";
$usr    = "root";
$pass   = "12345";


require("lib_caso_practico3.php"); 

$success_message = '';
$error_message = '';

if (isset($_POST['registrar'])) {
 
    $nombre = trim($_POST['nombre']); 
    $correo = trim($_POST['correo']);
    $telefono = trim($_POST['telefono']);
    $contraseña = trim($_POST['contraseña']);
    

    $cnx = mysqli_connect($server, $usr, $pass, $base);
    
    if (!$cnx) {
        $error_message = "Error de conexión a la base de datos.";
    } else {

        $nombre = mysqli_real_escape_string($cnx, $nombre);
        $correo = mysqli_real_escape_string($cnx, $correo);
        $telefono = mysqli_real_escape_string($cnx, $telefono); 
        $contraseña_escapada = mysqli_real_escape_string($cnx, $contraseña);
        

        $query_verificar = "SELECT correo FROM usuarios WHERE correo = '$correo'";

        mysqli_close($cnx); 

        $resultado_verificar = seleccionar($query_verificar, $server, $base, $usr, $pass);

        if ($resultado_verificar && count($resultado_verificar) > 0) {
            $error_message = "El correo electrónico '$correo' ya está registrado. Intenta iniciar sesión.";
        } else {

            $query_insertar = "INSERT INTO usuarios (usuario, contraseña, telefono, correo) 
                               VALUES ('$nombre', '$contraseña_escapada', '$telefono', '$correo')";
            
            $id_nuevo_usuario = insertar($query_insertar, $server, $base, $usr, $pass);
            if ($id_nuevo_usuario !== false) {
                $success_message = "¡Cuenta creada exitosamente! Ahora puedes iniciar sesión.";
            } else {
                $error_message = "Error al intentar registrar el usuario. Contacta al administrador.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear Cuenta - HostPet</title>
    <link rel="stylesheet" href="registrarse.css">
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
                <h2>Crear cuenta</h2>
                
                <?php if ($success_message): ?>
                    <p style="color:green; text-align:center; margin-bottom: 15px; font-weight: bold;"><?php echo $success_message; ?></p>
                <?php endif; ?>
                <?php if ($error_message): ?>
                    <p style="color:red; text-align:center; margin-bottom: 15px; font-weight: bold;"><?php echo $error_message; ?></p>
                <?php endif; ?>

                <form action="" method="POST" autocomplete="off">
                    <div class="input-group">
                        <input type="text" name="nombre" placeholder="Nombre:" required>
                    </div>
                    <div class="input-group">
                        <input type="email" name="correo" placeholder="Correo:" required>
                    </div>
                    <div class="input-group">
                        <input type="tel" name="telefono" placeholder="Teléfono:" required>
                    </div>
                    <div class="input-group">
                        <input type="password" name="contraseña" placeholder="Contraseña:" required>
                    </div>
                    
                    <input type="submit" name="registrar" value="Crear cuenta">
                    
                    <div class="login-link">
                        ¿Ya tienes una cuenta? <a href="iniciar_sesion.php">Inicia sesión</a>
                    </div>
                </form>
            </div>
        </div>
        <div class="right-panel">
            <h3>¿Por qué unirte a HostPet?</h3>
            
            <p>
                En nuestra guardería para mascotas ofrecemos un espacio seguro, cómodo y lleno de atención especializada para que tu compañero 
                peludo esté en las mejores manos mientras tú no puedes cuidarlo. Sabemos lo importante que es su bienestar, 
                por eso contamos con personal capacitado, áreas limpias y amplias, así como actividades diseñadas para mantenerlos
                felices, activos y relajados. Al dejarlos con nosotros, garantizas que recibirán cariño, supervisión constante
                y un cuidado responsable que les hará sentir como en casa.
            </p>

            <div class="image-gallery">
                <img src="perro.jpg" alt="Perro feliz en la guardería" class="pet-image">
                <img src="gato.jpg" alt="Gato descansando" class="pet-image">
                <img src="conejo.jpg" alt="Conejo jugando" class="pet-image">
            </div>
        </div>
    </div>
</body>
</html>