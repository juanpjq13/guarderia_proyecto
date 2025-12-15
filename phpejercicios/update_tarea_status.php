<?php
session_start();
header('Content-Type: application/json');

// --- CONFIGURACIÓN DE LA BASE DE DATOS Y LIBRERÍA ---
// Asegúrate de que este path sea correcto
require("lib_caso_practico3.php"); 
$server = "localhost";
$base = "guarderia";
$usr = "root";
$pass = "12345";

// --- GUARDRAIL DE AUTENTICACIÓN ---
if (!isset($_SESSION['id_trabajador'])) {
    echo json_encode(['success' => false, 'message' => 'Sesión no iniciada.']);
    exit;
}

// =========================================================================
// 1. OBTENER DATOS DE LA SOLICITUD
// =========================================================================

// Obtener el contenido JSON del body de la solicitud
$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);

$id_reservacion = isset($data['id_reservacion']) ? (int)$data['id_reservacion'] : 0;
$new_status = isset($data['new_status']) ? trim($data['new_status']) : '';

if ($id_reservacion <= 0 || empty($new_status)) {
    echo json_encode(['success' => false, 'message' => 'Datos de solicitud inválidos (ID o Estado faltante).']);
    exit;
}

// Lista blanca de estados permitidos para evitar inyección SQL simple
$allowed_statuses = ['En Progreso', 'Completado'];
if (!in_array($new_status, $allowed_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Estado no permitido para actualización.']);
    exit;
}

// =========================================================================
// 2. EJECUTAR LA ACTUALIZACIÓN EN LA BASE DE DATOS
// =========================================================================

$query_update = "
    UPDATE reservaciones 
    SET estado = '$new_status' 
    WHERE id = $id_reservacion 
    AND id_trabajador = {$_SESSION['id_trabajador']}
";

// CORRECCIÓN: Se cambia 'modificar' por 'actualizar', que es la función correcta en lib_caso_practico3.php.
$result = actualizar($query_update, $server, $base, $usr, $pass); 

if ($result !== false) {
    // Éxito: La consulta se ejecutó.
    echo json_encode(['success' => true, 'message' => 'Estado de reserva actualizado con éxito.']);
} else {
    // Fallo: La consulta falló (error de BD, no se encontró el registro, etc.)
    echo json_encode(['success' => false, 'message' => 'Error al ejecutar la actualización en la base de datos.']);
}

?>