<?php

require("lib_caso_practico3.php"); 
$server = "localhost";
$base 	= "guarderia";
$usr 	= "root";
$pass 	= "12345";

$mensaje_exito = "";
$mensaje_error = "";


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $reservaId = $_POST['id'] ?? null;
    $accion = $_POST['action'] ?? null;
    $trabajadorId = $_POST['trabajador_id'] ?? null; 
  
    $conn = mysqli_connect($server, $usr, $pass, $base);
    if (!$conn) {
        $mensaje_error = "Error de conexión a la base de datos.";
        goto finalizacion;
    }
    
    $reservaId_safe = intval($reservaId);
    $accion_safe = mysqli_real_escape_string($conn, $accion);
   
    $trabajadorId_safe = (empty($trabajadorId) || $trabajadorId === 'NULL') ? 'NULL' : intval($trabajadorId);
    
    if (empty($reservaId_safe) || empty($accion_safe)) {
        $mensaje_error = 'Datos de solicitud incompletos.';
        goto finalizacion;
    }

  
    $nuevoEstado = '';
    $updateWorker = false;
    
    switch ($accion_safe) {
        case 'aceptar':
            
            if ($trabajadorId_safe === 'NULL') {
                 $mensaje_error = "Por favor, selecciona un trabajador antes de ACEPTAR la reserva.";
                 goto finalizacion;
            }
            $nuevoEstado = 'Confirmado'; 
            $updateWorker = true;
            break;
        case 'rechazar':
        case 'cancelar':
            $nuevoEstado = 'Cancelado';
            break;
        case 'completar':
            $nuevoEstado = 'Completado';
            break;
        case 'reagendar':
            $nuevoEstado = 'Pendiente'; 
            break;
        default:
            $mensaje_error = 'Acción desconocida.';
            goto finalizacion;
    }

 
    $query = "UPDATE reservaciones SET estado = '{$nuevoEstado}'";
 
    if ($updateWorker) {
        $query .= ", id_trabajador = {$trabajadorId_safe}";
    }
    
    $query .= " WHERE id = {$reservaId_safe}";

   
    $resultado = ejecutar($query, $server, $base, $usr, $pass);
    
    if ($resultado === true) {
        $mensaje_exito = "Reservación #{$reservaId_safe} actualizada a '{$nuevoEstado}' exitosamente.";
    } else {
        $mensaje_error = "Error al actualizar la reservación: " . ($resultado !== false ? $resultado : "Error de conexión/SQL.");
    }
}


finalizacion:

$redirect_url = "admin_reservaciones.php";

if ($mensaje_exito) {
   
    $redirect_url .= "?success=" . urlencode($mensaje_exito);
} elseif ($mensaje_error) {
    $redirect_url .= "?error=" . urlencode($mensaje_error);
}

header("Location: " . $redirect_url);
exit();
?>