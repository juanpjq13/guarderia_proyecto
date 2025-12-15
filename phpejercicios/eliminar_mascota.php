<?php
session_start();

// 1. Verificar si el usuario está logueado
if (!isset($_SESSION['usuario'])) {
    header("location: iniciar_sesion.php"); 
    exit;
}

// 2. Incluir la librería de la base de datos
require("lib_caso_practico3.php");

// 3. Credenciales de la base de datos
$server = "localhost";
$base   = "guarderia";
$usr    = "root";
$pass   = "12345";

// Verificar si se recibió el ID de la mascota a eliminar
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_mascota_a_eliminar = (int)$_GET['id'];
    $correo_usuario_session = $_SESSION['usuario'];
    $id_usuario = null;

    // --- PASO A: Obtener el ID del Usuario Logueado (para seguridad) ---

    $cnx = mysqli_connect($server, $usr, $pass, $base);

    if ($cnx) {
        $correo_escapado = mysqli_real_escape_string($cnx, $correo_usuario_session);

        // 1. Consulta para obtener el ID del usuario a partir del correo
        $query_id = "SELECT idusuarios FROM usuarios WHERE correo = '$correo_escapado'";
        
        // Usamos la función existente para ejecutar la consulta
        $res = seleccionar($query_id, $server, $base, $usr, $pass);
        
        if (!empty($res) && isset($res[0]['idusuarios'])) {
            $id_usuario = $res[0]['idusuarios']; 
        }
        
        // 2. Si tenemos el ID del usuario, procedemos a eliminar
        if ($id_usuario !== null) {
            
            // --- PASO B: Ejecutar la Eliminación ---
            
            // Consulta segura: SOLO eliminará la mascota si el idmascotas coincide
            // Y si pertenece al idusuario logueado. Esto previene que un usuario borre
            // las mascotas de otro modificando la URL.
            $query_delete = "DELETE FROM mascotas 
                             WHERE idmascotas = $id_mascota_a_eliminar 
                             AND idusuario = $id_usuario";
            
            // Para esta acción, usamos la función genérica de MySQLi
            $resultado = mysqli_query($cnx, $query_delete);
            
            if ($resultado) {
                // Éxito: Redirigir a la lista de mascotas
                header("location: mascotas.php?status=deleted");
                exit;
            } else {
                // Error en la base de datos
                header("location: mascotas.php?status=error_db");
                exit;
            }

        } else {
            // No se encontró el ID del usuario
            header("location: mascotas.php?status=error_user");
            exit;
        }

        mysqli_close($cnx);

    } else {
        // Error de conexión a la BD
        header("location: mascotas.php?status=error_conn");
        exit;
    }

} else {
    // Si no se proporcionó un ID válido
    header("location: mascotas.php?status=no_id");
    exit;
}
?>