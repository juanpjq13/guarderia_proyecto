<?php
session_start();


require_once("lib_caso_practico3.php"); 
$server = "localhost";
$base = "guarderia";
$usr = "root";
$pass = "12345";

$id_trabajador_logueado = $_SESSION['id_trabajador'] ?? null;
$trabajador = null; 


if (!$id_trabajador_logueado) {

    header("Location: login.php");
    exit;
}


$query_trabajador = "
    SELECT 
        id_trabajador,
        nombre,
        correo,
        telefono,
        puesto 
    FROM 
        trabajadores 
    WHERE 
        id_trabajador = $id_trabajador_logueado 
    AND 
        activo = 1
";


$datos_db = seleccionar($query_trabajador, $server, $base, $usr, $pass);


if (!empty($datos_db)) {
    $registro_trabajador = $datos_db[0];
    
 
    $trabajador = [
        'nombre_completo' => $registro_trabajador['nombre'],
        'nombre_display' => explode(' ', $registro_trabajador['nombre'])[0], 
        'correo' => $registro_trabajador['correo'],
        'telefono' => $registro_trabajador['telefono'], 
        'rol_dashboard' => $registro_trabajador['puesto'],
        'rol_display' => $registro_trabajador['puesto'], 
        'avatar_img' => 'avatar_default.png' 
    ];
} else {

    session_destroy();
    header("Location: login.php?error=notfound");
    exit;
}

$nombre_trabajador = $trabajador['nombre_display'];
$rol_display = $trabajador['rol_dashboard'];

$titulo_pagina = "Mi Perfil - HostPet Trabajador";
$url_inicio = 'inicio_trabajador.php';
$alerta = null; 
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo_pagina; ?></title>
    <link rel="stylesheet" href="admin_dashboard.css">
    <link rel="stylesheet" href="trabajador_dashboard.css"> 
    <link rel="stylesheet" href="perfil_trabajador.css">
</head>
<body>
    
    <div class="sidebar">
        <div class="logo-section">
            <img src="pata_de_perro.jpg" alt="HostPet Logo">
            <span>HostPet</span>
        </div>

        <div class="nav-menu">
            <a href="inicio_trabajador.php">Inicio</a>
            <a href="mis_tareas.php">Mis tareas</a>
            <a href="mascotas_asignadas.php">Mascotas asignadas</a>
           
            <a href="perfil_trabajador.php" class="active">Perfil</a> </div>

        <div class="profile-logout">
            <div class="profile-info">
                <span><?php echo htmlspecialchars($nombre_trabajador); ?></span>
                <span class="role"><?php echo htmlspecialchars($rol_display); ?></span>
            </div>
            <div class="sign-out">
                <a href="logout_caso_practico3.php">Cerrar sesión</a>
            </div>
        </div>
    </div>
    <div class="main-content">
        
        <header class="page-header">
            <a href="<?php echo $url_inicio; ?>" class="back-link"> &lt; Volver al inicio</a>
            <h1>Mi Perfil</h1>
            <p class="subtitle">Administra la información de tu cuenta.</p>
        </header>

        <div class="profile-card-container">
            
            <div class="profile-card">
                
                
                <form id="profile-form" action="update_profile.php" method="POST"> 
                    
                    <div class="input-group-profile">
                        <label for="nombre_completo">Nombre Completo</label>
                        <input 
                            type="text" 
                            id="nombre_completo" 
                            name="nombre_completo" 
                            value="<?php echo htmlspecialchars($trabajador['nombre_completo']); ?>" 
                            readonly>
                    </div>

                    <div class="input-group-profile">
                        <label for="correo">Correo Electrónico</label>
                        <input type="email" id="correo" name="correo" value="<?php echo htmlspecialchars($trabajador['correo']); ?>" readonly>
                    </div>

                    <div class="input-group-profile">
                        <label for="telefono">Teléfono</label>
                        <input type="text" id="telefono" name="telefono" value="<?php echo htmlspecialchars($trabajador['telefono']); ?>" readonly>
                    </div>
                    
                    <div class="input-group-profile">
                        <label>Puesto/Especialidad</label>
                        <input type="text" value="<?php echo htmlspecialchars($trabajador['rol_display']); ?>" readonly>
                    </div>

                    <div class="button-group">
                        <button type="button" id="btn-edit" class="btn-primary btn-edit">Editar información</button>
                        <button type="submit" id="btn-save" class="btn-success" style="display:none;">Guardar Cambios</button>
                        <button type="button" id="btn-cancel" class="btn-secondary" style="display:none;">Cancelar</button>
                    </div>
                    
                    <a href="logout_caso_practico3.php" class="btn-logout-link">Cerrar Sesión</a>
                </form>
                
            </div>
            
        </div>
        
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('profile-form');
            const btnEdit = document.getElementById('btn-edit');
            const btnSave = document.getElementById('btn-save');
            const btnCancel = document.getElementById('btn-cancel');
            
  

            const inputsEditable = form.querySelectorAll('#nombre_completo, #telefono'); 
            const initialValues = {}; 

         
            const toggleEditMode = (editing) => {
                inputsEditable.forEach(input => {
                    input.readOnly = !editing;
                    input.classList.toggle('editable', editing); 
                });

                
                btnEdit.style.display = editing ? 'none' : 'block';
                btnSave.style.display = editing ? 'block' : 'none';
                btnCancel.style.display = editing ? 'block' : 'none';
            };

            
            inputsEditable.forEach(input => {
                initialValues[input.id] = input.value;
            });

           
            btnEdit.addEventListener('click', (e) => {
                e.preventDefault();
                toggleEditMode(true);
            });
            
            
            btnCancel.addEventListener('click', (e) => {
                e.preventDefault();
               
                inputsEditable.forEach(input => {
                    input.value = initialValues[input.id];
                });
                toggleEditMode(false);
            });


            form.addEventListener('submit', (e) => {

            });
            

            toggleEditMode(false);
        });
    </script>
</body>
</html>