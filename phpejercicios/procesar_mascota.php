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
    
    // Obtener el correo del usuario logueado
    $correo_usuario_session = $_SESSION['usuario']; 
    $id_usuario = null;

    // --- PASO A: Obtener el ID del Usuario (FK) ---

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
        
        mysqli_close($cnx);
    } 

    // 3. Procesar los datos del formulario solo si encontramos el ID del usuario
    if ($id_usuario !== null) {
        
        // --- PASO B: Recoger y sanitizar los datos del formulario ---
        
        $nombre_mascota = isset($_POST['nombre_mascota']) ? trim($_POST['nombre_mascota']) : '';
        $tipo_animal = isset($_POST['tipo_animal']) ? trim($_POST['tipo_animal']) : '';
        $edad = isset($_POST['edad']) ? (int)$_POST['edad'] : 0; // Convertir a entero
        $tamano = isset($_POST['tamano']) ? trim($_POST['tamano']) : '';
        $notas_especiales = isset($_POST['notas_especiales']) ? trim($_POST['notas_especiales']) : '';

        // Asegurarse de que los campos obligatorios no estén vacíos
        if (!empty($nombre_mascota) && !empty($tipo_animal) && $edad > 0 && !empty($tamano)) {

            // --- PASO C: Insertar la mascota en la base de datos ---
            
            // Nota: Aquí se usa la función 'insertar' si existe en lib_caso_practico3.php
            // Si no existe, usamos la función genérica 'ejecutar_consulta' o creamos la conexión de nuevo.
            
            // Reabrimos la conexión para la inserción
            $cnx = mysqli_connect($server, $usr, $pass, $base);
            
            if ($cnx) {
                // Escapar todas las variables para prevenir inyección SQL
                $nombre_escapado = mysqli_real_escape_string($cnx, $nombre_mascota);
                $tipo_escapado = mysqli_real_escape_string($cnx, $tipo_animal);
                $tamano_escapado = mysqli_real_escape_string($cnx, $tamano);
                $notas_escapado = mysqli_real_escape_string($cnx, $notas_especiales);
                
                $query_insert = "INSERT INTO mascotas (idusuario, nombre, tipo_animal, edad, tamano, notas_especiales) 
                                 VALUES ('$id_usuario', '$nombre_escapado', '$tipo_escapado', '$edad', '$tamano_escapado', '$notas_escapado')";
                
                // Ejecutar la consulta (asumo que la librería tiene una función 'insertar' o 'ejecutar')
                $resultado = mysqli_query($cnx, $query_insert);
                
                mysqli_close($cnx);

                if ($resultado) {
                    // Inserción exitosa: Redirigir a la página de mascotas
                    header("location: mascotas.php?success=1"); 
                    exit;
                } else {
                    // Error de inserción: Redirigir con mensaje de error (opcional)
                    header("location: agregar_mascota.php?error=db_fail"); 
                    exit;
                }
            } else {
                // Error de conexión a la BD
                header("location: agregar_mascota.php?error=conn_fail"); 
                exit;
            }

        } else {
            // Error: Campos obligatorios vacíos
            header("location: agregar_mascota.php?error=missing_fields");
            exit;
        }
        
    } else {
        // Error: No se encontró el ID del usuario
        header("location: agregar_mascota.php?error=user_id_missing");
        exit;
    }

} else {
    // Si se accede a este archivo sin enviar el formulario por POST
    header("location: agregar_mascota.php");
    exit;
}
?>