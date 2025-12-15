<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header("location: iniciar_sesion.php"); 
    exit;
}

require("lib_caso_practico3.php");


$server = "localhost";
$base   = "guarderia";
$usr    = "root";
$pass   = "12345";


if ($_SERVER['REQUEST_METHOD'] === 'POST' && 
    isset($_POST['idusuario'], $_POST['nombre'], $_POST['telefono'])) {
    

    $id_usuario = (int)$_POST['idusuario'];
    $nuevo_nombre = $_POST['nombre']; 
    $nuevo_telefono = $_POST['telefono'];

    $cnx = mysqli_connect($server, $usr, $pass, $base);
    if ($cnx) {
        $nombre_escapado = mysqli_real_escape_string($cnx, $nuevo_nombre);
        $telefono_escapado = mysqli_real_escape_string($cnx, $nuevo_telefono);
        mysqli_close($cnx);
    } else {
        header("location: perfil.php?status=error&msg=conn_error");
        exit;
    }


    $query_update = "UPDATE usuarios 
                     SET usuario = '$nombre_escapado', 
                         telefono = '$telefono_escapado' 
                     WHERE idusuarios = $id_usuario";
                         

    $resultado = actualizar($query_update, $server, $base, $usr, $pass); 

    if ($resultado === true) {
   
        header("location: perfil.php?status=success");
        exit;
    } else {
   
        header("location: perfil.php?status=error&msg=db_error");
        exit;
    }
} else {
  
    header("location: perfil.php");
    exit;
}
?>