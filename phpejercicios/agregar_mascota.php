<?php
session_start();

// Redirigir si no está logueado
if (!isset($_SESSION['usuario'])) {
    header("location: iniciar_sesion.php"); 
    exit;
}

// --- CONEXIÓN A LA BASE DE DATOS Y OBTENCIÓN DEL NOMBRE REAL ---

// Incluir el archivo de funciones de la base de datos (asumo que se mantiene)
require("lib_caso_practico3.php");

// Credenciales de la base de datos
$server = "localhost";
$base   = "guarderia";
$usr    = "root";
$pass   = "12345";

// Obtener el correo del usuario de la sesión
$correo_usuario = $_SESSION['usuario']; 
$nombre_usuario = $correo_usuario; 

// Conectar y obtener el nombre
$cnx = mysqli_connect($server, $usr, $pass, $base);

if ($cnx) {
    $correo_escapado = mysqli_real_escape_string($cnx, $correo_usuario);
    $query_nombre = "SELECT usuario FROM usuarios WHERE correo = '$correo_escapado'";
    $res = seleccionar($query_nombre, $server, $base, $usr, $pass);
    
    if (!empty($res) && isset($res[0]['usuario'])) {
        $nombre_usuario = $res[0]['usuario']; 
    }
    
    mysqli_close($cnx);
} 
// --- FIN OBTENCIÓN DEL NOMBRE ---
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Agregar Mascota - HostPet</title>
    <link rel="stylesheet" href="inicio_guarderia.css"> 
    <link rel="stylesheet" href="agregar_mascota.css">
</head>
<body>

    <div class="sidebar">
        <div class="top-section">
            <div class="logo-section">
                <img src="pata_de_perro.jpg" alt="HostPet Logo">
                <span>HostPet</span>
            </div>

            <div class="nav-menu">
                <a href="inicio_guarderia.php">Inicio</a>
                <a href="mascotas.php" class="active">Mascotas</a>
                <a href="perfil.php">Perfil</a>
                <a href="ayuda.php">Ayuda</a>
            </div>
        </div>

        <div class="profile-logout">
            <div class="profile-info">
                <div class="avatar" style="width: 50px; height: 50px; overflow: hidden; border-radius: 50%;">
                    <img src="inicio de sesion.jpg" alt="Avatar del usuario" class="avatar-img-small" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <span><?php echo htmlspecialchars($nombre_usuario); ?></span>
            </div>
            <div class="sign-out">
                <a href="logout_caso_practico3.php">Cerrar sesión</a>
            </div>
        </div>
    </div>
    <div class="main-content">
        <a href="inicio_guarderia.php" class="back-link"> &lt; Volver al inicio</a>

        <div class="header">
            <h1>Agregar nueva mascota</h1>
            <p>Cuéntanos sobre tu amigo peludo</p>
        </div>

        <form action="procesar_mascota.php" method="POST" class="pet-form">
            
            <div class="form-section section-1">
                <label for="nombre_mascota">Nombre de la mascota *</label>
                <input type="text" id="nombre_mascota" name="nombre_mascota" placeholder="Ej: Luna, Miel, Solovino" required>

                <label>Tipo de animal *</label>
                <div class="animal-type-grid">
                    <label class="type-option">
                        <input type="radio" name="tipo_animal" value="perro" required>
                        <span>Perro</span>
                    </label>
                    <label class="type-option">
                        <input type="radio" name="tipo_animal" value="gato">
                        <span>Gato</span>
                    </label>
                    <label class="type-option">
                        <input type="radio" name="tipo_animal" value="pajaro">
                        <span>Pajaro</span>
                    </label>
                    <label class="type-option">
                        <input type="radio" name="tipo_animal" value="conejo">
                        <span>Conejo</span>
                    </label>
                    <label class="type-option">
                        <input type="radio" name="tipo_animal" value="hamster">
                        <span>Hamster</span>
                    </label>
                    <label class="type-option">
                        <input type="radio" name="tipo_animal" value="otro">
                        <span>Otro</span>
                    </label>
                </div>
            </div>

            <div class="form-section section-2">
                <div class="input-row">
                    <div class="input-group">
                        <label for="edad">Edad (años) *</label>
                        <input type="number" id="edad" name="edad" value="1" min="0" required>
                    </div>
                    
                    <div class="input-group">
                        <label for="tamano">Tamaño *</label>
                        <select id="tamano" name="tamano" required>
                            <option value="pequeño">Pequeño</option>
                            <option value="mediano" selected>Mediano</option>
                            <option value="grande">Grande</option>
                        </select>
                    </div>
                </div>

                <label for="notas_especiales">Notas especiales</label>
                <textarea id="notas_especiales" name="notas_especiales" placeholder="Alergias, medicamentos o tratamientos especiales..."></textarea>
                
                <div class="button-group">
                    <button type="submit" class="btn-guardar-mascota">
                     Guardar mascota
                    </button>
                </div>
            </div>
        </form>
        </div>
</body>
</html>