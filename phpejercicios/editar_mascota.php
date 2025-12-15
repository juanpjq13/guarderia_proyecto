<?php
session_start();

// Redirigir si no está logueado
if (!isset($_SESSION['usuario'])) {
    header("location: iniciar_sesion.php"); 
    exit;
}

require("lib_caso_practico3.php");

$server = "localhost";
$base   = "guarderia";
$usr    = "root";
$pass   = "12345";

$id_mascota_a_editar = null;
$mascota_data = null;
$id_usuario = null;

// Obtener ID de la mascota de la URL
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_mascota_a_editar = (int)$_GET['id'];
} else {
    // Si no hay ID, redirigir
    header("location: mascotas.php?status=no_id");
    exit;
}

// --- CONEXIÓN Y OBTENCIÓN DE DATOS ---

$cnx = mysqli_connect($server, $usr, $pass, $base);

if ($cnx) {
    // 1. Obtener ID del usuario logueado
    $correo_escapado = mysqli_real_escape_string($cnx, $_SESSION['usuario']);
    $query_id = "SELECT idusuarios FROM usuarios WHERE correo = '$correo_escapado'";
    $res_id = seleccionar($query_id, $server, $base, $usr, $pass);
    
    if (!empty($res_id) && isset($res_id[0]['idusuarios'])) {
        $id_usuario = $res_id[0]['idusuarios'];
        
        // 2. Obtener datos de la mascota SOLAMENTE si pertenece al usuario logueado
        $query_mascota = "SELECT nombre, tipo_animal, edad, tamano, notas_especiales 
                          FROM mascotas 
                          WHERE idmascotas = $id_mascota_a_editar 
                          AND idusuario = $id_usuario";
                          
        $res_mascota = seleccionar($query_mascota, $server, $base, $usr, $pass);
        
        if (!empty($res_mascota)) {
            $mascota_data = $res_mascota[0];
        }
    }
    
    mysqli_close($cnx);
}

// Si la mascota no se encontró (o no pertenece al usuario), redirigir
if ($mascota_data === null) {
    header("location: mascotas.php?status=not_found");
    exit;
}

// Las variables para rellenar el formulario
$nombre = htmlspecialchars($mascota_data['nombre']);
$tipo_animal = htmlspecialchars($mascota_data['tipo_animal']);
$edad = htmlspecialchars($mascota_data['edad']);
$tamano = htmlspecialchars($mascota_data['tamano']);
$notas = htmlspecialchars($mascota_data['notas_especiales']);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Mascota - <?php echo $nombre; ?></title>
    <link rel="stylesheet" href="inicio_guarderia.css"> 
    <link rel="stylesheet" href="agregar_mascota.css"> </head>
<body>

    <div class="main-content">
        <a href="mascotas.php" class="back-link"> &lt; Volver a Mis Mascotas</a>

        <div class="header">
            <h1>Editar mascota: <?php echo $nombre; ?></h1>
            <p>Actualiza la información de tu amigo peludo.</p>
        </div>

        <form action="procesar_edicion_mascota.php" method="POST" class="pet-form">
            
            <input type="hidden" name="id_mascota" value="<?php echo $id_mascota_a_editar; ?>">
            
            <div class="form-section section-1">
                <label for="nombre_mascota">Nombre de la mascota *</label>
                <input type="text" id="nombre_mascota" name="nombre_mascota" value="<?php echo $nombre; ?>" required>

                <label>Tipo de animal *</label>
                <div class="animal-type-grid">
                    <?php 
                    $tipos = ['perro', 'gato', 'pajaro', 'conejo', 'hamster', 'otro'];
                    foreach ($tipos as $t) {
                        $checked = (strtolower($tipo_animal) == $t) ? 'checked' : '';
                        echo "<label class='type-option'>";
                        echo "<input type='radio' name='tipo_animal' value='$t' $checked required>";
                        echo "<span>" . ucfirst($t) . "</span>";
                        echo "</label>";
                    }
                    ?>
                </div>
            </div>

            <div class="form-section section-2">
                <div class="input-row">
                    <div class="input-group">
                        <label for="edad">Edad (años) *</label>
                        <input type="number" id="edad" name="edad" value="<?php echo $edad; ?>" min="0" required>
                    </div>
                    
                    <div class="input-group">
                        <label for="tamano">Tamaño *</label>
                        <select id="tamano" name="tamano" required>
                            <?php 
                            $tamanos = ['pequeño', 'mediano', 'grande'];
                            foreach ($tamanos as $t) {
                                $selected = (strtolower($tamano) == $t) ? 'selected' : '';
                                echo "<option value='$t' $selected>" . ucfirst($t) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <label for="notas_especiales">Notas especiales</label>
                <textarea id="notas_especiales" name="notas_especiales" placeholder="Alergias, medicamentos o tratamientos especiales..."><?php echo $notas; ?></textarea>
                
                <div class="button-group">
                    <button type="submit" class="btn-guardar-mascota">
                         Guardar Cambios
                    </button>
                </div>
            </div>
        </form>
        </div>
</body>
</html>