<?php
session_start();

// Validar que se haya llegado desde un procesamiento exitoso (espera 'mensaje')
if (!isset($_SESSION['mensaje'])) {
    header("location: inicio_guarderia.php"); 
    exit;
}

// Variables que vienen del procesamiento exitoso
$mensaje_confirmacion = $_SESSION['mensaje'];
unset($_SESSION['mensaje']); 

// Obtener el ID de reserva para mostrarlo claramente
$reservacion_id = isset($_SESSION['id_reserva_temporal']) ? $_SESSION['id_reserva_temporal'] : 'N/A';
if (isset($_SESSION['id_reserva_temporal'])) {
    unset($_SESSION['id_reserva_temporal']); // Limpiar ID temporal
}

$nombre_usuario = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : 'Cliente';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reserva Confirmada - HostPet</title>
    <link rel="stylesheet" href="inicio_guarderia.css"> 
    <link rel="stylesheet" href="confirmacion.css"> 
</head>
<body>

    <div class="main-content">
        <div class="confirmation-box">
            
            <i class="icon-check">✔</i> 
            
            <h1>¡Reserva Recibida!</h1>
            
            <span class="id-reserva">Reserva N°: <?php echo htmlspecialchars($reservacion_id); ?></span>
            
            <p class="message-success"><?php echo htmlspecialchars($mensaje_confirmacion); ?></p>
            
            <div class="next-steps">
                <h2>¿Qué sigue?</h2>
                
                <p>Tu reserva ha sido registrada y está en estado **"Pendiente"** de revisión por nuestro equipo.</p>
                
                <ul>
                    <li>Te enviaremos un correo electrónico de confirmación con los detalles completos.</li>
                    <li>Revisa la sección **Mis Reservas** para ver el estado de tu cita.</li>
                </ul>
            </div>
            
            <div class="button-group-confirmation">
                <a href="mis_reservaciones.php" class="btn-primary">Ver Mis Reservas</a>
                
                <a href="inicio_guarderia.php" class="btn-primary">Volver al Inicio</a> 
            </div>
        </div>
    </div>
</body>
</html>