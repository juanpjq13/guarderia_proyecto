<?php
session_start();

$_SESSION = array(); 
session_destroy();

header("Location: iniciar_sesion_trabajadores.php"); 
exit;
?>