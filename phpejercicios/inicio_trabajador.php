<?php
session_start();


if (!isset($_SESSION['id_trabajador'])) {
    header("Location: login_admin.php"); 
    exit;
}


$current_page = 'inicio_trabajador'; 

require("lib_caso_practico3.php"); 
$server = "localhost";
$base = "guarderia";
$usr = "root";
$pass = "12345";


$id_trabajador = $_SESSION['id_trabajador']; 
$fecha_hoy = date('Y-m-d');
$fecha_inicio_semana = date('Y-m-d', strtotime('last sunday')); 

$query_trabajador = "
    SELECT nombre, puesto 
    FROM trabajadores 
    WHERE id_trabajador = $id_trabajador
";
$data_trabajador = seleccionar($query_trabajador, $server, $base, $usr, $pass);

if (!empty($data_trabajador)) {
    $nombre_trabajador = $data_trabajador[0]['nombre'];
    $rol_trabajador = $data_trabajador[0]['puesto']; 
} else {
    $nombre_trabajador = "Trabajador Desconocido"; 
    $rol_trabajador = "Error"; 
}

$query_mascotas_hoy = "
    SELECT COUNT(DISTINCT mascota_id) AS total
    FROM reservaciones 
    WHERE id_trabajador = $id_trabajador
    AND estado = 'Confirmado'
    AND fecha_inicio <= '{$fecha_hoy}' AND fecha_fin >= '{$fecha_hoy}'
";
$data_mascotas_hoy = seleccionar($query_mascotas_hoy, $server, $base, $usr, $pass);
$mascotas_asignadas_hoy = $data_mascotas_hoy[0]['total'] ?? 0;

$query_servicios_total = "
    SELECT COUNT(id) AS total
    FROM reservaciones 
    WHERE id_trabajador = $id_trabajador
    AND estado IN ('Confirmado', 'Pendiente')
";
$data_servicios_total = seleccionar($query_servicios_total, $server, $base, $usr, $pass);
$servicios_programados_total = $data_servicios_total[0]['total'] ?? 0;

$tareas_pendientes = $servicios_programados_total;

$query_completado_semana = "
    SELECT COUNT(id) AS total
    FROM reservaciones 
    WHERE id_trabajador = $id_trabajador
    AND estado = 'Completado' 
    AND fecha_fin >= '{$fecha_inicio_semana}'
";
$data_completado_semana = seleccionar($query_completado_semana, $server, $base, $usr, $pass);
$total_completado = $data_completado_semana[0]['total'] ?? 0;

$total_pendiente = $tareas_pendientes; 



$query_tareas_recientes = "
    SELECT 
        r.servicio_tipo, 
        r.estado, 
        m.nombre AS mascota,
        DATE_FORMAT(r.fecha_fin, '%d/%m/%Y') AS fecha_formateada
    FROM 
        reservaciones r 
    JOIN 
        mascotas m ON r.mascota_id = m.idmascotas
    WHERE 
        r.id_trabajador = $id_trabajador
    ORDER BY 
        r.id DESC 
    LIMIT 5
";
$data_tareas_recientes = seleccionar($query_tareas_recientes, $server, $base, $usr, $pass);

$tareas_recientes = [];
foreach ($data_tareas_recientes as $tarea) {
    $estado = htmlspecialchars($tarea['estado']);
    $icon = '';
    
    switch ($estado) {
        case 'Completado':
            $icon = '✅';
            break;
        case 'Confirmado':
            $icon = '🛁'; 
            break;
        case 'Pendiente':
            $icon = '🕒';
            break;
        default:
            $icon = '🐾';
    }
    
    $tareas_recientes[] = [
        'mascota' => $tarea['mascota'],
        'servicio' => $tarea['servicio_tipo'], 
        'fecha' => $tarea['fecha_formateada'],
        'estatus' => $estado, 
        'clase_estatus' => strtolower($estado),
        'icon' => $icon 
    ];
}

$titulo_pagina = "Inicio - HostPet Trabajador";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo_pagina; ?></title>
    <link rel="stylesheet" href="admin_dashboard.css">
    <link rel="stylesheet" href="trabajador_dashboard.css">
    <style>

        .task-status { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .status-completado { background-color: #d4edda; color: #155724; }
        .status-confirmado, .status-pendiente { background-color: #fff3cd; color: #856404; }
        .icon-avatar { font-size: 20px; line-height: 1; margin-right: 10px; }
        .profile-info { display: flex; align-items: center; }
        .btn-cerrar-sesion {
            display: inline-block;
            text-decoration: none;
            text-align: center;
            background-color: #ff5733; 
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }


        .quick-link {
            display: block; 
            text-decoration: none; 
            color: inherit; 
            transition: background-color 0.3s;
            cursor: pointer;
            
           
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            min-height: 120px; 
        }
        .quick-link:hover {
            background-color: #f8f8f8;
        }
        .quick-link h3 {
            margin: 0 0 5px 0;
            font-size: 1.2em;
        }
        .quick-link p {
            margin: 0;
            font-size: 0.9em;
            color: #666;
        }
        .quick-link .link-icon {
             font-size: 30px;
             padding: 10px;
             border-radius: 10px;
             margin-bottom: 10px;
             background-color: #eee;
        }


        .quick-link.mis-tareas .link-icon { background-color: #ffe0b2; color: #ff9800; } 
        .quick-link.mascotas-asignadas .link-icon { background-color: #bbdefb; color: #2196f3; } 
        .quick-link.horario-trabajo .link-icon { background-color: #e1bee7; color: #9c27b0; } 
        .quick-link.perfil .link-icon { background-color: #e0e0e0; color: #757575; } 

        .quick-access-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            width: 100%;
            max-width: 1000px;
            margin-bottom: 40px;
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btnCerrarSesion = document.querySelector('.btn-cerrar-sesion');
            if (btnCerrarSesion) {
                btnCerrarSesion.addEventListener('click', () => {
                    window.location.href = 'logout_admin.php';
                });
            }
        });
    </script>
</head>
<body>
    
    <div class="sidebar">
        <div class="logo-section">
            <img src="pata_de_perro.jpg" alt="HostPet Logo">
            <span>HostPet</span>
        </div>

        <div class="nav-menu">
            <a href="inicio_trabajador.php" class="<?php echo ($current_page == 'inicio_trabajador') ? 'active' : ''; ?>">Inicio</a>
            <a href="mis_tareas.php" class="<?php echo ($current_page == 'mis_tareas') ? 'active' : ''; ?>">Mis tareas</a>
            <a href="mascotas_asignadas.php" class="<?php echo ($current_page == 'mascotas_asignadas') ? 'active' : ''; ?>">Mascotas asignadas</a>
            <a href="perfil_trabajador.php" class="<?php echo ($current_page == 'perfil_trabajador') ? 'active' : ''; ?>">Perfil</a>
        </div>

        <div class="profile-logout">
            <div class="profile-info">
                <span><?php echo htmlspecialchars($nombre_trabajador); ?></span>
                <span class="role"><?php echo htmlspecialchars($rol_trabajador); ?></span>
            </div>
            <div class="sign-out">
                <a href="logout_admin.php">Cerrar sesión</a>
            </div>
        </div>
    </div>
    <div class="main-content">
        <header class="admin-header">
            <h1 class="page-title">Panel de Trabajo</h1>
            <h2 class="welcome-message">Bienvenid@, <?php echo htmlspecialchars($nombre_trabajador); ?>.</h2>
            <button class="btn-cerrar-sesion">Cerrar sesión</button>
        </header>

        <section class="kpi-cards-grid">
            
          

            <div class="kpi-card servicios-programados">
                <div class="card-icon icon-azul">🗓️</div>
                <div class="card-content">
                    <p class="title">Reservaciones activas</p>
                    <span class="value"><?php echo $servicios_programados_total; ?></span>
                    <span class="detail">Activas/Pendientes</span>
                </div>
            </div>

            <div class="kpi-card pendientes">
                <div class="card-icon icon-morado">🕒</div>
                <div class="card-content">
                    <p class="title">Pendientes</p>
                    <span class="value"><?php echo $tareas_pendientes; ?></span>
                    <span class="detail">Por finalizar</span>
                </div>
            </div>

            <div class="kpi-card tareas-resumen">
                <div class="card-icon icon-verde">📋</div>
                <div class="card-content">
                    <p class="title">Mi desempeño</p>
                    <span class="value"><?php echo $total_completado; ?></span>
                    <span class="detail">Finalizadas esta semana</span>
                </div>
            </div>
        </section>


        <section class="quick-access-grid">
            
            <a href="mis_tareas.php" class="quick-link mis-tareas">
                <div class="link-icon icon-naranja"></div>
                <div class="link-content">
                    <h3>Mis tareas</h3>
                    <p>Ver todas las tareas</p>
                </div>
            </a>

            <a href="mascotas_asignadas.php" class="quick-link mascotas-asignadas">
                <div class="link-icon icon-azul"></div>
                <div class="link-content">
                    <h3>Mascotas asignadas</h3>
                    <p>Ver las mascotas asignadas</p>
                </div>
            </a>
            
            <a href="perfil_trabajador.php" class="quick-link perfil">
                <div class="link-icon icon-gris"></div>
                <div class="link-content">
                    <h3>Perfil</h3>
                    <p>Ajustes del perfil.</p>
                </div>
            </a>
        </section>


        <section class="recent-and-summary-grid">
            
            <div class="panel tareas-recientes-panel">
                <div class="panel-header">
                    <h2>Mis reservaciones recientes</h2>
                    <a href="mis_tareas.php" class="ver-todo">Ver todo </a>
                </div>
                
                <ul class="task-list">
                    <?php if (!empty($tareas_recientes)): ?>
                        <?php foreach ($tareas_recientes as $tarea): ?>
                        <li class="task-item">
                            <div class="task-icon"><?php echo $tarea['icon']; ?></div>
                            <div class="task-details">
                                <span class="mascota-name"><?php echo htmlspecialchars($tarea['mascota']); ?>.</span>
                                <span class="service-name"><?php echo htmlspecialchars($tarea['servicio']); ?>.</span>
                            </div>
                            <span class="task-date"><?php echo $tarea['fecha']; ?></span>
                            <span class="task-status status-<?php echo $tarea['clase_estatus']; ?>"><?php echo htmlspecialchars($tarea['estatus']); ?></span>
                        </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="task-item">
                            <div class="task-icon"></div>
                            <div class="task-details">
                                <span class="mascota-name">No hay tareas o reservaciones recientes asignadas.</span>
                            </div>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="panel resumen-panel">
                <div class="panel-header">
                    <h2>Resumen de desempeño</h2>
                    <a href="mis_tareas.php" class="ver-todo">Ver todo </a>
                </div>
                
                <div class="summary-list">
                    <div class="summary-item item-completado">
                        <div class="icon"></div>
                        <span>Completado</span>
                        <span class="count"><?php echo $total_completado; ?></span>
                    </div>
                    <div class="summary-item item-pendiente">
                        <div class="icon"></div>
                        <span>Pendiente</span>
                        <span class="count"><?php echo $total_pendiente; ?></span>
                    </div>
                </div>
            </div>
        </section>
    </div>
</body>
</html>