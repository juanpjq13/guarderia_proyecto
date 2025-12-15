<?php
// CRÍTICO: Iniciar el buffer de salida para evitar errores de redirección (Headers already sent)
ob_start();
session_start();

// 1. Validación de Sesión y Método
if (!isset($_SESSION['usuario'])) {
    header("Location: iniciar_sesion.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    $_SESSION['mensaje_error'] = "Acceso no autorizado.";
    header("Location: reservaciones.php");
    exit;
}

// Incluir el archivo de funciones de la base de datos
require("lib_caso_practico3.php");

// Credenciales de la base de datos
$server = "localhost";
$base   = "guarderia";
$usr    = "root";
$pass   = "12345";

// --- PASO 2: RECOLECCIÓN Y VALIDACIÓN DE DATOS ---
$servicio_tipo = $_POST['servicio'] ?? '';
$mascota_id = (int)($_POST['mascota_id'] ?? 0);
$fecha_base = $_POST['fecha_inicio'] ?? ''; // YYYY-MM-DD
$hora_entrega = $_POST['hora_entrega'] ?? ''; // HH:MM
$hora_recogida = $_POST['hora_recogida'] ?? null; // HH:MM o null

// Validación de campos requeridos
if (empty($mascota_id) || empty($servicio_tipo) || empty($fecha_base) || empty($hora_entrega)) {
    $_SESSION['mensaje_error'] = "Faltan datos requeridos (Mascota, Servicio, Fecha u Hora de Entrega).";
    header("Location: reservaciones.php?error=missing_data");
    exit;
}

// Validación específica para servicios que requieren recogida el mismo día
if (($servicio_tipo === 'diurno' || $servicio_tipo === 'baños') && empty($hora_recogida)) {
    $_SESSION['mensaje_error'] = "Falta seleccionar el Horario de Recogida para este servicio.";
    header("Location: reservaciones.php?error=missing_data");
    exit;
}

// --- PASO 3: OBTENCIÓN DEL ID DEL USUARIO Y PRECIO ---
$correo_usuario = $_SESSION['usuario'];
$usuario_id = 0;
$costo_unitario = 0;

$query_user_id = "SELECT idusuarios FROM usuarios WHERE correo = '$correo_usuario'";
$res_user = seleccionar($query_user_id, $server, $base, $usr, $pass);

if (!empty($res_user) && isset($res_user[0]['idusuarios'])) {
    $usuario_id = $res_user[0]['idusuarios'];
} else {
    $_SESSION['mensaje_error'] = "Error interno: Usuario no encontrado o error de conexión inicial.";
    header("Location: reservaciones.php?error=user_not_found");
    exit;
}

// 4.1. Determinar precio unitario
switch ($servicio_tipo) {
    case 'diurno':
        $costo_unitario = 150.00;
        break;
    case 'guarderia':
        $costo_unitario = 350.00;
        break;
    case 'baños':
        $costo_unitario = 100.00;
        break;
    default:
        $_SESSION['mensaje_error'] = "Error: El tipo de servicio seleccionado no es válido.";
        header("Location: reservaciones.php?error=invalid_service");
        exit;
}

// --- PASO 4: CÁLCULO DE FECHAS FINALES (FORMATO DATETIME) ---
$fecha_hora_inicio = $fecha_base . " " . $hora_entrega . ":00"; // YYYY-MM-DD HH:MM:00

if ($servicio_tipo === 'guarderia') {
    // Guardería: Recogida al día siguiente a las 11:00 AM
    $fecha_hora_fin = date('Y-m-d 11:00:00', strtotime($fecha_base . ' +1 day'));
} else {
    // Diurno y Baños: Recogida el mismo día con la hora seleccionada
    $fecha_hora_fin = $fecha_base . " " . $hora_recogida . ":00"; 
}


// --- PASO 5: INSERCIÓN Y SANITIZACIÓN ---

// Conexión temporal para sanitizar
$cnx_temp = @mysqli_connect($server, $usr, $pass, $base);
if ($cnx_temp) {
    $mascota_id_esc = mysqli_real_escape_string($cnx_temp, $mascota_id);
    $servicio_esc = mysqli_real_escape_string($cnx_temp, $servicio_tipo);
    $fecha_inicio_esc = mysqli_real_escape_string($cnx_temp, $fecha_hora_inicio);
    $fecha_fin_esc = mysqli_real_escape_string($cnx_temp, $fecha_hora_fin);
    $estado_inicial = "Pendiente";
    mysqli_close($cnx_temp);
} else {
    // Si falla la conexión para escapar, se usan los valores sin escapar
    $mascota_id_esc = $mascota_id;
    $servicio_esc = $servicio_tipo;
    $fecha_inicio_esc = $fecha_hora_inicio;
    $fecha_fin_esc = $fecha_hora_fin;
    $estado_inicial = "Pendiente";
}

$query_insert = "INSERT INTO reservaciones 
                 (usuario_id, mascota_id, servicio_tipo, fecha_inicio, fecha_fin, costo_total, estado)
                 VALUES 
                 ('$usuario_id', '$mascota_id_esc', '$servicio_esc', '$fecha_inicio_esc', '$fecha_fin_esc', '$costo_unitario', '$estado_inicial')";

// Ejecutar la inserción
$reservacion_id = insertar($query_insert, $server, $base, $usr, $pass);

if ($reservacion_id > 0) {
    // 6. Redirección de Éxito
    
    // **CORRECCIÓN CRÍTICA:** Usar la variable de sesión 'mensaje' que espera confirmacion.php
    $_SESSION['mensaje'] = "¡Reserva N° **$reservacion_id** confirmada con éxito! Revisa tu correo electrónico para detalles.";
    
    // Guardamos el ID de reserva en otra variable para mostrarlo en confirmacion.php
    $_SESSION['id_reserva_temporal'] = $reservacion_id; 
    
    // Limpiar el buffer de salida (si lo hubiera) y forzar la redirección
    ob_end_clean(); 
    header("Location: confirmacion.php"); 
    exit;
    
} else {
    // Error al insertar
    $_SESSION['mensaje_error'] = "Error al procesar la reserva. Por favor, verifica los datos e intenta de nuevo.";
    header("Location: reservaciones.php?error=db_insert_failed");
    exit;
}
// Nota: Es mejor omitir la etiqueta de cierre PHP `?>` en archivos de solo lógica.