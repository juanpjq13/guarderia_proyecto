<?php
session_start();

$current_page = 'admin_reservaciones'; 


require("lib_caso_practico3.php"); 
$server = "localhost";
$base = "guarderia";
$usr = "root";
$pass = "12345";



$id_admin_session = $_SESSION['id_trabajador'] ?? null; 
$nombre_usuario = "Administrador"; 
if ($id_admin_session) {
    
    $query_nombre = "
        SELECT nombre 
        FROM trabajadores 
        WHERE id_trabajador = '{$id_admin_session}'
    ";
    
    $data_nombre = seleccionar($query_nombre, $server, $base, $usr, $pass);
    
    
    if (!empty($data_nombre) && isset($data_nombre[0]['nombre'])) {
        $nombre_usuario = $data_nombre[0]['nombre'];
    } 
} 



$feedback_message = '';
$feedback_type = '';
if (isset($_GET['success'])) {
    $feedback_message = htmlspecialchars($_GET['success']);
    $feedback_type = 'success';
} elseif (isset($_GET['error'])) {
    $feedback_message = htmlspecialchars($_GET['error']);
    $feedback_type = 'error';
}


$search_term = $_GET['search'] ?? '';
$filter_status = $_GET['status'] ?? 'Todas'; 



$query_trabajadores = "SELECT id_trabajador, nombre, puesto FROM trabajadores ORDER BY nombre";
$trabajadores_list = seleccionar($query_trabajadores, $server, $base, $usr, $pass);



$query_counts = "
    SELECT 
        COUNT(CASE WHEN estado = 'Pendiente' THEN 1 END) AS count_pendiente,
        COUNT(CASE WHEN estado = 'En Progreso' THEN 1 END) AS count_en_progreso,
        COUNT(CASE WHEN estado = 'Confirmado' THEN 1 END) AS count_confirmado,
        COUNT(CASE WHEN estado = 'Completado' THEN 1 END) AS count_completado,
        COUNT(CASE WHEN estado = 'Cancelado' THEN 1 END) AS count_cancelado,
        COUNT(*) AS total
    FROM reservaciones
";
$counts = seleccionar($query_counts, $server, $base, $usr, $pass)[0];

$reservaciones_totales = $counts['total'];
$count_pendientes = $counts['count_pendiente'];
$count_en_progreso = $counts['count_en_progreso'];
$count_confirmado = $counts['count_confirmado'];
$count_completado = $counts['count_completado'];
$count_cancelado = $counts['count_cancelado'];



$where_clauses = [];
$conn = mysqli_connect($server, $usr, $pass, $base);


if ($filter_status !== 'Todas') {
    $status_safe = mysqli_real_escape_string($conn, $filter_status);
    $where_clauses[] = "r.estado = '{$status_safe}'";
}


if (!empty($search_term)) {
    $search_safe = mysqli_real_escape_string($conn, $search_term);
    $where_clauses[] = "(m.nombre LIKE '%{$search_safe}%' OR u.correo LIKE '%{$search_safe}%')";
}
mysqli_close($conn);


$where_sql = count($where_clauses) > 0 ? " WHERE " . implode(" AND ", $where_clauses) : "";


$query_reservaciones = "
    SELECT 
        r.id, 
        r.fecha_inicio, 
        r.fecha_fin, 
        r.estado, 
        r.servicio_tipo, 
        r.costo_total, 
        m.idmascotas AS mascota_id, 
        m.nombre AS mascota_nombre,
        m.tipo_animal,
        u.usuario AS dueno_usuario,
        u.correo AS dueno_correo,
        t.id_trabajador,
        t.nombre AS trabajador_asignado,
        t.puesto AS trabajador_puesto
    FROM 
        reservaciones r
    JOIN 
        mascotas m ON r.mascota_id = m.idmascotas
    JOIN 
        usuarios u ON r.usuario_id = u.idusuarios 
    LEFT JOIN 
        trabajadores t ON r.id_trabajador = t.id_trabajador
    {$where_sql} /* Se inserta la condición WHERE aquí */
    ORDER BY r.fecha_inicio DESC
";

$reservaciones_db = seleccionar($query_reservaciones, $server, $base, $usr, $pass);


// --- FUNCIONES AUXILIARES ---
function get_status_class($status) {
    switch (strtolower($status)) {
        case 'pendiente': return 'pendiente';
        case 'en progreso': return 'en-progreso';
        case 'confirmado': return 'confirmado';
        case 'completado': return 'completado';
        case 'cancelado': return 'cancelado';
        default: return 'desconocido';
    }
}

function get_animal_icon($animal_type) {
    $type = strtolower($animal_type);
    if (strpos($type, 'perro') !== false || strpos($type, 'canino') !== false) {
        return '🐶';
    } elseif (strpos($type, 'gato') !== false || strpos($type, 'felino') !== false) {
        return '🐱';
    } elseif (strpos($type, 'ave') !== false || strpos($type, 'pájaro') !== false) {
        return '🐦';
    } elseif (strpos($type, 'roedor') !== false || strpos($type, 'conejo') !== false || strpos($type, 'hamster') !== false) {
        return '🐰';
    }
    return '🐾'; 
}

$titulo_pagina = "Administrar Reservaciones - HostPet Admin";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo_pagina; ?></title>
    <link rel="stylesheet" href="admin_dashboard.css">
    <link rel="stylesheet" href="admin_reservaciones.css">
    <style>

        .feedback-message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-weight: bold;
        }
        .feedback-message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .feedback-message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
 
        .filter-tabs a { /* Cambiado de button a a */
            background-color: #f0f0f0;
            color: #333;
            border: none;
            padding: 10px 15px;
            margin-right: 5px;
            cursor: pointer;
            border-radius: 5px;
            transition: background-color 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .filter-tabs a.active { 
            background-color: #ff9900;
            color: white;
            font-weight: bold;
        }
    </style>
</head>
<body>
    
    <div class="sidebar">
        <div class="logo-section">
            <img src="pata_de_perro.jpg" alt="HostPet Logo">
            <span>HostPet</span>
        </div>

        <div class="nav-menu">
            <a href="inicio_administrador.php" class="<?php echo ($current_page == 'inicio_admin') ? 'active' : ''; ?>">Inicio</a>
            <a href="administrar_mascotas.php" class="<?php echo ($current_page == 'admin_mascotas') ? 'active' : ''; ?>">Administrar mascotas</a>
            <a href="admin_reservaciones.php" class="<?php echo ($current_page == 'admin_reservaciones') ? 'active' : ''; ?> active">Reservaciones</a>
            <a href="admin_reportes.php" class="<?php echo ($current_page == 'admin_reportes') ? 'active' : ''; ?>">Reportes</a>
        </div>

        <div class="profile-logout">
            <div class="profile-info">
                <span><?php echo htmlspecialchars($nombre_usuario); ?></span>
                <span class="role">Administrador</span>
            </div>
            <div class="sign-out">
                <a href="logout_admin.php">Cerrar sesión</a>
            </div>
        </div>
    </div>
    <div class="main-content">
        <header class="page-header">
            <a href="inicio_administrador.php" class="back-link"> &lt; Volver al inicio</a>
            <h1>Administrar reservaciones</h1>
            <p><?php echo $reservaciones_totales; ?> reservaciones en total</p>
        </header>
        
        <?php if ($feedback_message): ?>
            <div class="feedback-message <?php echo $feedback_type; ?>">
                <?php echo $feedback_message; ?>
            </div>
        <?php endif; ?>

        <section class="search-and-filter">
            <form method="GET" action="admin_reservaciones.php" class="search-bar-form">
                <input type="hidden" name="status" value="<?php echo htmlspecialchars($filter_status); ?>">
                <div class="search-bar">
                    <i class="search-icon">🔍</i>
                    <input type="text" name="search" placeholder="Buscar por nombre de la mascota o correo del cliente" value="<?php echo htmlspecialchars($search_term); ?>">
                    <button type="submit" style="display:none;">Buscar</button> 
                </div>
            </form>

            <div class="filter-tabs">
                <a href="admin_reservaciones.php?status=Todas&search=<?php echo htmlspecialchars($search_term); ?>" class="<?php echo ($filter_status === 'Todas' ? 'active' : ''); ?>">Todas (<?php echo $reservaciones_totales; ?>)</a>
                
                <a href="admin_reservaciones.php?status=En Progreso&search=<?php echo htmlspecialchars($search_term); ?>" class="<?php echo ($filter_status === 'En Progreso' ? 'active' : ''); ?>">En progreso (<?php echo $count_en_progreso; ?>)</a>
                
                <a href="admin_reservaciones.php?status=Pendiente&search=<?php echo htmlspecialchars($search_term); ?>" class="<?php echo ($filter_status === 'Pendiente' ? 'active' : ''); ?>">Pendientes (<?php echo $count_pendientes; ?>)</a>
                
                <a href="admin_reservaciones.php?status=Confirmado&search=<?php echo htmlspecialchars($search_term); ?>" class="<?php echo ($filter_status === 'Confirmado' ? 'active' : ''); ?>">Confirmado (<?php echo $count_confirmado; ?>)</a>
                
                <a href="admin_reservaciones.php?status=Completado&search=<?php echo htmlspecialchars($search_term); ?>" class="<?php echo ($filter_status === 'Completado' ? 'active' : ''); ?>">Completado (<?php echo $count_completado; ?>)</a>
            </div>
        </section>

        <section class="reservaciones-list">
            
            <?php 
            $first = true; 
          
            if (empty($reservaciones_db)): ?>
                <p style="text-align: center; padding: 30px;">No se encontraron reservaciones que coincidan con los filtros o la búsqueda.</p>
            <?php 
            else:
            foreach ($reservaciones_db as $reserva): 
                $status_class = get_status_class($reserva['estado']);
                $card_id = 'reserva-' . $reserva['id']; 
                $expanded_class = $first ? 'expanded' : '';
                $first = false; 

                $costo_display = $reserva['costo_total'] ? ' | $' . number_format((float)$reserva['costo_total'], 2) : '';
                $trabajador_info = $reserva['trabajador_asignado'] ? htmlspecialchars($reserva['trabajador_asignado'] . ' (' . $reserva['trabajador_puesto'] . ')') : null;
            ?>

            <div class="reservacion-card <?php echo $status_class . ' ' . $expanded_class; ?>" id="<?php echo $card_id; ?>">
                
                <div class="minimized-view">
                    <div class="service-icon"> 
                         <?php echo get_animal_icon($reserva['tipo_animal']); ?>
                    </div>
                    <div class="main-info">
                        <h3 class="name"><?php echo htmlspecialchars($reserva['mascota_nombre']); ?> (<?php echo htmlspecialchars($reserva['tipo_animal']); ?>)</h3>
                        <p class="service-name"><?php echo htmlspecialchars($reserva['servicio_tipo']); ?></p>
                        <span class="date-cost-min"><?php echo date('d/m/Y', strtotime($reserva['fecha_inicio'])) . $costo_display; ?></span>
                    </div>
                    
                    <div class="actions-min">
                        <span class="tag-estado tag-<?php echo $status_class; ?>"><?php echo htmlspecialchars($reserva['estado']); ?></span>
                        
                        <?php if ($trabajador_info): ?>
                            <span class="detail-worker-min">Trabajador: <?php echo $trabajador_info; ?></span>
                        <?php endif; ?>

                        <a href="#" class="toggle-details toggle-more" data-target="<?php echo $card_id; ?>">Mostrar más</a> 
                    </div>
                </div>

                <div class="expanded-details">
                    <div class="expanded-grid">
                        
                        <div class="column-notes">
                            <h4>Datos del Cliente y Reserva (ID: <?php echo $reserva['id']; ?>)</h4>
                            <p><strong>Mascota:</strong> <?php echo htmlspecialchars($reserva['mascota_nombre']); ?> (<?php echo htmlspecialchars($reserva['tipo_animal']); ?>)</p>
                            <p><strong>Dueño:</strong> <?php echo htmlspecialchars($reserva['dueno_usuario']); ?></p>
                            <p><strong>Correo:</strong> <?php echo htmlspecialchars($reserva['dueno_correo']); ?></p>
                            
                            <?php if ($trabajador_info): ?>
                                <span class="detail-worker-info">Trabajador asignado: <?php echo $trabajador_info; ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($reserva['estado'] == 'Pendiente'): ?>
                        <div class="column-worker">
                            <form action="actualizar_reserva_post.php" method="POST">
                                <input type="hidden" name="id" value="<?php echo $reserva['id']; ?>">
                                <input type="hidden" name="action" value="aceptar">

                                <label for="trabajador-<?php echo $reserva['id']; ?>">Asignar trabajador</label>
                                <select id="trabajador-<?php echo $reserva['id']; ?>" class="carer-select" name="trabajador_id" required> 
                                    <option value="">Seleccionar trabajador</option>
                                    <?php 
                                    foreach ($trabajadores_list as $trabajador): 
                                        $selected = ($reserva['id_trabajador'] == $trabajador['id_trabajador']) ? 'selected' : '';
                                        echo '<option value="' . $trabajador['id_trabajador'] . '" ' . $selected . '>' . htmlspecialchars($trabajador['nombre']) . ' (' . htmlspecialchars($trabajador['puesto']) . ')</option>';
                                    endforeach;
                                    ?>
                                </select>
                                <p class="help-text">Elige un trabajador y luego presiona **Aceptar**.</p>
                                <button type="submit" class="btn-action btn-aceptar">Aceptar</button>
                            </form>
                        </div>
                        <?php endif; ?>
                        
                        <div class="column-calendar">
                             <h4>Fechas: <?php echo date('d/m/Y', strtotime($reserva['fecha_inicio'])); ?> a <?php echo date('d/m/Y', strtotime($reserva['fecha_fin'])); ?></h4>
                             <div class="calendar-container">
                                 <div class="calendar">
                                     <span class="calendar-date">Fecha de inicio: <?php echo date('F d, Y', strtotime($reserva['fecha_inicio'])); ?></span>
                                     <p class="worker-availability">Disponibilidad del trabajador asignado: N/A</p>
                                 </div>
                             </div>
                        </div>

                        <div class="column-actions">
                            <?php if ($reserva['estado'] == 'Pendiente'): ?>
                                <form action="actualizar_reserva_post.php" method="POST">
                                    <input type="hidden" name="id" value="<?php echo $reserva['id']; ?>">
                                    <button type="submit" name="action" value="rechazar" class="btn-action btn-rechazar">Rechazar</button>
                                </form>
                                <form action="actualizar_reserva_post.php" method="POST">
                                    <input type="hidden" name="id" value="<?php echo $reserva['id']; ?>">
                                    <button type="submit" name="action" value="cancelar" class="btn-action btn-reagendar">Cancelar</button>
                                </form>

                            <?php elseif ($reserva['estado'] == 'Confirmado' || $reserva['estado'] == 'En Progreso'): ?>
                                <form action="actualizar_reserva_post.php" method="POST">
                                    <input type="hidden" name="id" value="<?php echo $reserva['id']; ?>">
                                    <button type="submit" name="action" value="completar" class="btn-action btn-completar">Marcar como Completado</button>
                                </form>
                                <form action="actualizar_reserva_post.php" method="POST">
                                    <input type="hidden" name="id" value="<?php echo $reserva['id']; ?>">
                                    <button type="submit" name="action" value="cancelar" class="btn-action btn-cancelar">Cancelar</button>
                                </form>

                            <?php elseif ($reserva['estado'] == 'Completado' || $reserva['estado'] == 'Cancelado'): ?>
                                <a href="ver_historial.php?idmascota=<?php echo htmlspecialchars($reserva['mascota_id']); ?>" class="btn-action btn-historial">Ver Historial</a>
                            <?php endif; ?>
                        </div>

                    </div>
                    <a href="#" class="toggle-details toggle-less" data-target="<?php echo $card_id; ?>">Mostrar menos</a>
                </div>
            </div>

            <?php endforeach; 
            endif;
            ?>
            
        </section>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
         
            const toggleLinks = document.querySelectorAll('.toggle-details');

            toggleLinks.forEach(link => {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    const targetId = link.getAttribute('data-target');
                    const card = document.getElementById(targetId);

                    if (card) {
                        card.classList.toggle('expanded');
                       
                        const isExpanded = card.classList.contains('expanded');
                        link.textContent = isExpanded ? 'Mostrar menos' : 'Mostrar más';
                    }
                });
            });
   
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) {
                searchInput.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault(); 
                        e.target.closest('form').submit();
                    }
                });
            }
        });
    </script>
</body>
</html>