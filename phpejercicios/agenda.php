<?php
session_start();

// --- SIMULACIÓN DE VARIABLES DE SESIÓN Y NAVEGACIÓN ---
$nombre_trabajador = "Maite";
$rol_display = "Trabajador";
$current_page = 'agenda'; 

// --- SIMULACIÓN DE DATOS DE LA AGENDA Y TAREAS ---
date_default_timezone_set('America/Mexico_City'); // Ajustar la zona horaria si es necesario

// 1. Fecha actual para la agenda
$today_date = date('Y-m-d');
$today_display = date('l, d F Y'); // Sábado, 13 Diciembre 2025

// 2. Horario asignado del Trabajador (Simulado, basado en la tabla Horarios)
$turno_inicio = '14:00';
$turno_fin = '20:00';
$turno_display = "Vespertino $turno_inicio - $turno_fin hrs";

// 3. Tareas (Reservaciones) para el día (Simuladas)
// Nota: La hora de inicio y fin determinará dónde se coloca en la línea de tiempo.
$tareas_del_dia = [
    [
        'id_reservacion' => 201,
        'hora_inicio' => '14:30',
        'hora_fin' => '15:30',
        'mascota' => 'Lucas',
        'servicio' => 'Baño completo (Pelo largo)',
        'estatus' => 'Pendiente'
    ],
    [
        'id_reservacion' => 202,
        'hora_inicio' => '16:00',
        'hora_fin' => '18:00',
        'mascota' => 'Max',
        'servicio' => 'Alojamiento Diurno',
        'estatus' => 'En Progreso'
    ],
    [
        'id_reservacion' => 203,
        'hora_inicio' => '18:30',
        'hora_fin' => '19:00',
        'mascota' => 'Nala',
        'servicio' => 'Corte de uñas',
        'estatus' => 'Completado'
    ]
];

// Función para generar la línea de tiempo
function get_timeline_hours($start, $end) {
    $hours = [];
    $start_ts = strtotime($start);
    $end_ts = strtotime($end);

    while ($start_ts < $end_ts) {
        $hours[] = date('H:i', $start_ts);
        $start_ts = strtotime('+60 minutes', $start_ts); // Intervalo de 1 hora
    }
    return $hours;
}

// Función para obtener el CSS class del estado
function get_status_class($status) {
    return strtolower(str_replace(' ', '-', $status));
}

$horas_timeline = get_timeline_hours($turno_inicio, date('H:i', strtotime($turno_fin . ' + 1 hour')));

$titulo_pagina = "Agenda - HostPet Trabajador";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo_pagina; ?></title>
    <link rel="stylesheet" href="admin_dashboard.css">
    <link rel="stylesheet" href="trabajador_dashboard.css">
    <link rel="stylesheet" href="agenda.css"> 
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
            <a href="agenda.php" class="active">Agenda</a>
            <a href="perfil_trabajador.php">Perfil</a>
        </div>

        <div class="profile-logout">
            <div class="profile-info">
                <i class="icon-avatar">👤</i>
                <span><?php echo htmlspecialchars($nombre_trabajador); ?></span>
                <span class="role"><?php echo htmlspecialchars($rol_display); ?></span>
            </div>
            <div class="sign-out">
                <a href="logout_caso_practico3.php">Sign out</a>
            </div>
        </div>
    </div>
    <div class="main-content agenda-content">
        <header class="page-header agenda-header">
            <a href="inicio_trabajador.php" class="back-link"> &lt; Volver al inicio</a>
            <h1>Agenda</h1>
            <div class="date-selector">
                <button class="btn-date">&lt;</button>
                <span><?php echo htmlspecialchars($today_display); ?></span>
                <button class="btn-date">&gt;</button>
            </div>
        </header>

        <div class="turno-info">
            Turno asignado: **<?php echo htmlspecialchars($turno_display); ?>**
        </div>

        <div class="timeline-container">
            <h3>Timeline del Día</h3>
            <div class="timeline-grid">

                <div class="timeline-hours">
                    <?php foreach ($horas_timeline as $hour): ?>
                        <div class="hour-marker">
                            <span class="hour-label"><?php echo $hour; ?></span>
                            <div class="timeline-line"></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="timeline-events">
                    
                    <?php foreach ($tareas_del_dia as $tarea): 
                        // Calculamos la posición y duración para el estilo CSS
                        // Conversión a minutos desde el inicio del turno (14:00)
                        $start_time = strtotime($tarea['hora_inicio']);
                        $end_time = strtotime($tarea['hora_fin']);
                        $turn_start_time = strtotime($turno_inicio);

                        $minutes_from_start = ($start_time - $turn_start_time) / 60;
                        $duration_minutes = ($end_time - $start_time) / 60;

                        // Cada hora es de 60px de altura (definido en CSS)
                        $top_position = ($minutes_from_start / 60) * 60;
                        $height = ($duration_minutes / 60) * 60;

                        $status_class = get_status_class($tarea['estatus']);
                    ?>
                    
                    <div 
                        class="task-event event-<?php echo $status_class; ?>"
                        style="top: <?php echo $top_position; ?>px; height: <?php echo $height; ?>px;"
                    >
                        <div class="task-time">
                            <?php echo date('H:i', $start_time) . ' - ' . date('H:i', $end_time); ?>
                        </div>
                        <div class="task-details">
                            <span class="task-name"><?php echo htmlspecialchars($tarea['mascota']); ?></span>
                            <span class="task-service"><?php echo htmlspecialchars($tarea['servicio']); ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <div class="timeline-filler" style="height: <?php echo (count($horas_timeline) - 1) * 60; ?>px;"></div>
                </div>

            </div>
        </div>

    </div>
</body>
</html>