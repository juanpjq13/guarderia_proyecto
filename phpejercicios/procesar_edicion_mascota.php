<?php
session_start();

// 1. Verificar si el usuario está logueado
if (!isset($_SESSION['usuario'])) {
    header("location: iniciar_sesion.php"); 
    exit;
}

// 2. Verificar si el formulario fue enviado por POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Incluir el archivo de funciones de la base de datos
    require("lib_caso_practico3.php");

    // Credenciales de la base de datos
    $server = "localhost";
    $base   = "guarderia";
    $usr    = "root";
    $pass   = "12345";
    
    // Obtener el ID de la mascota y el correo del usuario logueado
    $id_mascota = isset($_POST['id_mascota']) ? (int)$_POST['id_mascota'] : 0;
    $correo_usuario_session = $_SESSION['usuario']; 
    $id_usuario = null;

    // Verificar que se recibió el ID de la mascota
    if ($id_mascota === 0) {
        header("location: mascotas.php?status=error_id");
        exit;
    }

    // --- PASO A: Obtener el ID del Usuario (FK) ---

    $cnx = mysqli_connect($server, $usr, $pass, $base);

    if ($cnx) {
        $correo_escapado = mysqli_real_escape_string($cnx, $correo_usuario_session);

        // 1. Consulta para obtener el ID del usuario
        $query_id = "SELECT idusuarios FROM usuarios WHERE correo = '$correo_escapado'";
        
        // Usamos la función existente para ejecutar la consulta
        $res = seleccionar($query_id, $server, $base, $usr, $pass);
        
        if (!empty($res) && isset($res[0]['idusuarios'])) {
            $id_usuario = $res[0]['idusuarios']; 
        }
        
        // 2. Procesar los datos del formulario solo si encontramos el ID del usuario
        if ($id_usuario !== null) {
            
            // --- PASO B: Recoger y sanitizar los datos del formulario ---
            
            $nombre_mascota = isset($_POST['nombre_mascota']) ? trim($_POST['nombre_mascota']) : '';
            $tipo_animal = isset($_POST['tipo_animal']) ? trim($_POST['tipo_animal']) : '';
            $edad = isset($_POST['edad']) ? (int)$_POST['edad'] : 0; // Convertir a entero
            $tamano = isset($_POST['tamano']) ? trim($_POST['tamano']) : '';
            $notas_especiales = isset($_POST['notas_especiales']) ? trim($_POST['notas_especiales']) : '';

            // Asegurarse de que los campos obligatorios no estén vacíos
            if (!empty($nombre_mascota) && !empty($tipo_animal) && $edad >= 0 && !empty($tamano)) {

                // --- PASO C: Actualizar la mascota en la base de datos ---
                
                // Escapar todas las variables
                $nombre_escapado = mysqli_real_escape_string($cnx, $nombre_mascota);
                $tipo_escapado = mysqli_real_escape_string($cnx, $tipo_animal);
                $tamano_escapado = mysqli_real_escape_string($cnx, $tamano);
                $notas_escapado = mysqli_real_escape_string($cnx, $notas_especiales);
                
                // Consulta UPDATE segura: Actualiza la mascota SOLAMENTE si el ID de la mascota
                // y el ID del usuario logueado coinciden.
                $query_update = "UPDATE mascotas SET 
                                 nombre = '$nombre_escapado', 
                                 tipo_animal = '$tipo_escapado', 
                                 edad = '$edad', 
                                 tamano = '$tamano_escapado', 
                                 notas_especiales = '$notas_escapado'
                                 WHERE idmascotas = $id_mascota 
                                 AND idusuario = $id_usuario";
                
                // Ejecutar la consulta 
                $resultado = mysqli_query($cnx, $query_update);
                
                if ($resultado) {
                    // Actualización exitosa: Redirigir a la página de mascotas
                    header("location: mascotas.php?status=updated"); 
                    exit;
                } else {
                    // Error de actualización: Redirigir con mensaje de error
                    header("location: editar_mascota.php?id=$id_mascota&error=db_fail"); 
                    exit;
                }

            } else {
                // Error: Campos obligatorios vacíos
                header("location: editar_mascota.php?id=$id_mascota&error=missing_fields");
                exit;
            }
            
        } else {
            // Error: No se encontró el ID del usuario
            header("location: mascotas.php?status=error_user_id");
            exit;
        }

        mysqli_close($cnx);

    } else {
        // Error de conexión a la BD
        header("location: mascotas.php?status=error_conn"); 
        exit;
    }

} else {
    // Si se accede a este archivo sin enviar el formulario por POST
    header("location: mascotas.php");
    exit;
}
?>