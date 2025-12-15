<?php
session_start();


$dashboard_page = "inicio_guarderia.php"; 


if (isset($_SESSION['usuario'])) {
    header("location: " . $dashboard_page); 
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>HostPet - El cuidado necesario para tu mascota</title>
    <link rel="stylesheet" href="bienvenida.css">
</head>
<body>

    <div class="header">
        <div class="logo-section">
            <img src="pata_de_perro.jpg" alt="HostPet Logo" class="logo-img">
            <span class="logo-text">HostPet</span>
        </div>
        <div class="nav-buttons">
            <a href="iniciar_sesion.php" class="nav-iniciar_sesion">Iniciar sesión</a> 
            <a href="registrarse.php" class="nav-registrarse">Registrarse</a>
        </div>
    </div>
    
    <div class="container">
        
        <div class="content-left">
            <h1 class="main-title">HostPet</h1>
            <p class="tagline">El cuidado necesario para tu mascota</p>
            <div class="action-buttons">
                <a href="iniciar_sesion.php" class="btn-iniciar_sesion">Iniciar sesión</a>
                <a href="registrarse.php" class="btn-registrarse">Registrarse</a>
            </div>
        </div>

        <div class="image-right">
            <img src="golden_retriever.jpg" alt="Golden Retriever sonriendo">
        </div>
    </div>

</body>
</html>