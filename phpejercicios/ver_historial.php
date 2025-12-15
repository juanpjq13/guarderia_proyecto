<?php
session_start();

$current_page = 'admin_historial'; 

require("lib_caso_practico3.php"); 
$server = "localhost";
$base 	= "guarderia";
$usr 	= "root";
$pass 	= "12345";

$nombre_usuario = "Administrador";

$id_mascota = $_GET['idmascota'] ?? null;

if (empty($id_mascota) || !is_numeric($id_mascota)) {
    die("Error: ID de mascota no proporcionado o inválido.");
}


$query_mascota_detalle = "
    SELECT 
        m.nombre, m.tipo_animal, m.edad, m.tamano, m.notas_especiales,
        u.correo AS correo_dueno, u.usuario AS nombre_dueno 
    FROM 
        mascotas m
    JOIN 
        usuarios u ON m.idusuario = u.idusuarios
    WHERE 
        m.idmascotas = {$id_mascota}
";
$data_mascota = seleccionar($query_mascota_detalle, $server, $base, $usr, $pass);

if (empty($data_mascota)) {
    die("Error: Mascota no encontrada.");
}

$mascota = $data_mascota[0];

$tipo_animal = strtolower($mascota['tipo_animal']);
$emoji = '🐾'; 
if ($tipo_animal === 'perro') {
    $emoji = '🐶';
} elseif ($tipo_animal === 'gato') {
    $emoji = '🐱';
} elseif ($tipo_animal === 'pajaro') {
    $emoji = '🐦';
} elseif ($tipo_animal === 'conejo') {
    $emoji = '🐇';
} elseif ($tipo_animal === 'hamster') {
    $emoji = '🐹';
}


$query_historial = "
    SELECT 
        r.fecha_inicio,
        r.fecha_fin,
        r.estado,
        r.servicio_tipo, 
        r.costo_total, 
        t.nombre AS cuidador_asignado
    FROM 
        reservaciones r
    LEFT JOIN 
        trabajadores t ON r.id_trabajador = t.id_trabajador /* CLAVE FK CORREGIDA */
    WHERE 
        r.mascota_id = {$id_mascota}
    ORDER BY 
        r.fecha_inicio DESC
";

$historial_list = seleccionar($query_historial, $server, $base, $usr, $pass);

$titulo_pagina = "Historial de " . htmlspecialchars($mascota['nombre']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo_pagina; ?></title>
    <link rel="stylesheet" href="admin_dashboard.css">
    <link rel="stylesheet" href="administrar_mascotas.css">
    <style>
        
        .historial-header {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .historial-header h2 {
            font-size: 1.8rem;
            margin-top: 0;
            color: #e65100;
        }
        .historial-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            font-size: 0.9rem;
        }
        .historial-grid strong {
            font-weight: 600;
        }
        .section-title {
            margin-top: 30px;
            margin-bottom: 15px;
            border-bottom: 2px solid #fd7e14; 
            padding-bottom: 5px;
            color: #343a40;
        }
        .reservations-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .reservations-table th, .reservations-table td {
            border: 1px solid #dee2e6;
            padding: 10px;
            text-align: left;
        }
        .reservations-table th {
            background-color: #fd7e14; 
            color: white;
            font-weight: 600;
        }
        .reservations-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .status-tag { 
            padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold;
        }
       
        .tag-Confirmada { background-color: #d4edda; color: #155724; } 
        .tag-Pendiente { background-color: #fff3cd; color: #856404; } 
        .tag-Completada { background-color: #fff3e0; color: #e65100; } 
        .tag-Cancelada { background-color: #f8d7da; color: #721c24; } 
    </style>
</head>
<body>
    
    <div class="sidebar">
        <div class="logo-section">
            <img src="pata_de_perro.jpg" alt="HostPet Logo">
            <span>HostPet</span>
        </div>

        <div class="nav-menu">
            <a href="inicio_administrador.php">Inicio</a>
            <a href="administrar_mascotas.php" class="active">Administrar mascotas</a>
            <a href="admin_reservaciones.php">Reservaciones</a>
            <a href="admin_reportes.php">Reportes</a>
        </div>
        
        <div class="profile-logout">
            <div class="profile-info">
                <i class="icon-avatar">👤</i>
                <span><?php echo htmlspecialchars($nombre_usuario); ?></span>
                <span class="role">Administrador</span>
            </div>
            <div class="sign-out">
                <a href="logout_caso_practico3.php">Cerrar sesión</a>
            </div>
        </div>
    </div>
    
    <div class="main-content">
        <header class="page-header">
            <a href="administrar_mascotas.php" class="back-link" style="color: #e65100;"> &lt; Volver a la lista de mascotas</a>
            <h1 style="border-bottom-color: #fd7e14;">Historial de Mascotas</h1>
        </header>

        <section class="historial-header">
            <h2><?php echo $emoji . " " . htmlspecialchars($mascota['nombre']); ?></h2>
            <div class="historial-grid">
                <div><strong>Tipo:</strong> <?php echo htmlspecialchars($mascota['tipo_animal']); ?></div>
                <div><strong>Edad:</strong> <?php echo htmlspecialchars($mascota['edad']); ?> años</div>
                <div><strong>Tamaño:</strong> <?php echo htmlspecialchars($mascota['tamano']); ?></div>
                <div><strong>Dueño:</strong> <?php echo htmlspecialchars($mascota['nombre_dueno']); ?> (<?php echo htmlspecialchars($mascota['correo_dueno']); ?>)</div>
            </div>
            <p style="margin-top: 15px;"><strong>Notas Especiales:</strong> <?php echo htmlspecialchars($mascota['notas_especiales'] ?: 'Ninguna.'); ?></p>
        </section>

        <h2 class="section-title">Servicios Solicitados (Reservaciones)</h2>

        <?php if (!empty($historial_list)): ?>
            <table class="reservations-table">
                <thead>
                    <tr>
                        <th>Servicio</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th>Estado</th>
                        <th>Cuidador</th>
                        <th>Costo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historial_list as $reserva): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($reserva['servicio_tipo'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($reserva['fecha_inicio']); ?></td>
                            <td><?php echo htmlspecialchars($reserva['fecha_fin']); ?></td>
                            <td>
                                <span class="status-tag tag-<?php echo htmlspecialchars($reserva['estado']); ?>">
                                    <?php echo htmlspecialchars($reserva['estado']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($reserva['cuidador_asignado'] ?: 'No Asignado'); ?></td>
                            <td>$<?php echo number_format((float)($reserva['costo_total'] ?? 0), 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Esta mascota no tiene servicios o reservaciones registradas hasta la fecha.</p>
        <?php endif; ?>

    </div>
</body>
</html>