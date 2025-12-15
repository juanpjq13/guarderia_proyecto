<?php
session_start();


require("lib_caso_practico3.php"); 
$server = "localhost";
$base = "guarderia";
$usr = "root";
$pass = "12345";


if (!isset($_SESSION['id_trabajador'])) {
 
    header("Location: login_admin.php"); 
    exit;
}


$id_trabajador = $_SESSION['id_trabajador']; 
$current_page = 'mascotas_asignadas'; 


$query_trabajador = "
    SELECT nombre, puesto 
    FROM trabajadores 
    WHERE id_trabajador = $id_trabajador
";
$data_trabajador = seleccionar($query_trabajador, $server, $base, $usr, $pass);

if (!empty($data_trabajador)) {
    $nombre_trabajador = $data_trabajador[0]['nombre'];
    $rol_display = $data_trabajador[0]['puesto']; 
} else {
    $nombre_trabajador = "Trabajador HostPet"; 
    $rol_display = "Trabajador"; 
}



$query_mascotas_db = "
    SELECT 
        m.idmascotas AS id_mascota,
        m.nombre AS nombre,
        -- Usamos tipo_animal de la tabla mascotas
        CONCAT(m.tipo_animal, ' | ', m.tamano, ' | ', m.edad, ' años') AS detalles_mascota,
        -- Usamos usuario y correo de la tabla usuarios
        CONCAT(u.usuario, ' (', u.correo, ')') AS dueno_info, 
        m.notas_especiales AS notas,
        r.servicio_tipo AS servicio_resumen,
        r.fecha_inicio AS fecha_resumen,
        r.estado AS estatus_servicio,
        -- Estado de la mascota basado en el estado del servicio
        CASE 
            WHEN r.estado = 'En Progreso' THEN 'en-cuidado'
            WHEN r.estado = 'Confirmado' THEN 'próxima-cita'
            WHEN r.estado = 'Pendiente' THEN 'próxima-cita'
            ELSE 'reciente'
        END AS estatus_mascota
    FROM 
        mascotas m
    JOIN 
        usuarios u ON m.idusuario = u.idusuarios
    JOIN 
        reservaciones r ON m.idmascotas = r.mascota_id
    JOIN
        -- Subconsulta para encontrar la fecha de reservación más reciente para cada mascota
        (
            SELECT 
                mascota_id, 
                MAX(fecha_inicio) AS max_fecha
            FROM 
                reservaciones
            WHERE 
                id_trabajador = $id_trabajador
            GROUP BY 
                mascota_id
        ) AS r_max 
        -- Nos unimos a la reservación principal (r) usando la mascota_id y la fecha_inicio máxima
        ON r.mascota_id = r_max.mascota_id AND r.fecha_inicio = r_max.max_fecha
    
    WHERE 
        r.id_trabajador = $id_trabajador
    
    ORDER BY r.fecha_inicio DESC
";

$mascotas_db = seleccionar($query_mascotas_db, $server, $base, $usr, $pass);


// =========================================================================
// 3. CÁLCULO DE MÉTRICAS (Basado en la BD)
// =========================================================================
$total_todas = count($mascotas_db);
$en_proceso = 0;
$pendientes = 0; 
$completado = 0; 

foreach ($mascotas_db as $mascota) {
    $status = strtolower($mascota['estatus_servicio']);
    if ($status == 'en progreso') {
        $en_proceso++;
    } elseif ($status == 'pendiente' || $status == 'confirmado') {
        $pendientes++;
    } elseif ($status == 'completado' || $status == 'cancelado') {
        $completado++;
    }
}



function get_status_class($status) {

    return strtolower(str_replace(' ', '-', $status));
}

function get_icon_html($nombre_mascota) {
    return '🐾'; 
}

$titulo_pagina = "Mascotas asignadas - HostPet Trabajador";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo_pagina; ?></title>
    <link rel="stylesheet" href="admin_dashboard.css">
    <link rel="stylesheet" href="trabajador_dashboard.css">
    <link rel="stylesheet" href="mascotas_asignadas.css"> 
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
            <a href="mascotas_asignadas.php" class="active">Mascotas asignadas</a>
            <a href="perfil_trabajador.php">Perfil</a>
        </div>

        <div class="profile-logout">
            <div class="profile-info">
                <span><?php echo htmlspecialchars($nombre_trabajador); ?></span>
                <span class="role"><?php echo htmlspecialchars($rol_display); ?></span>
            </div>
            <div class="sign-out">
                <a href="logout_admin.php">Cerrar sesión</a>
            </div>
        </div>
    </div>
    <div class="main-content">
        <header class="page-header tareas-header">
            <a href="inicio_trabajador.php" class="btn-back">Volver al inicio</a> 
            <h1>Mascotas asignadas</h1>
            <p><?php echo $total_todas; ?> mascotas asignadas</p>
        </header>

        <section class="search-and-filter">
            <div class="search-bar">
                <input type="text" id="search-input" placeholder="Buscar por nombre de la mascota">
            </div>

            <div class="filter-tabs">
                <button class="tab-button active" data-filter="all">Todas (<?php echo $total_todas; ?>)</button>
                <button class="tab-button" data-filter="en-progreso">En Proceso (<?php echo $en_proceso; ?>)</button>
                <button class="tab-button tag-pendiente" data-filter="pendiente">Pendientes (<?php echo $pendientes; ?>)</button>
                <button class="tab-button tag-completado" data-filter="completado">Completado (<?php echo $completado; ?>)</button>
            </div>
        </section>

        <section class="mascotas-list">
            
            <?php if (empty($mascotas_db)): ?>
                <p>No tienes mascotas asignadas en este momento.</p>
            <?php else: ?>
                <?php foreach ($mascotas_db as $mascota): 

                    $status_service_class = get_status_class($mascota['estatus_servicio']);

                    $status_mascota_class = $mascota['estatus_mascota'];
                ?>

                <div class="mascota-card" 
                     data-category="<?php echo $status_service_class; ?>"
                     data-search="<?php echo htmlspecialchars($mascota['nombre'] . ' ' . $mascota['dueno_info'] . ' ' . $mascota['notas']); ?>">
                    
                    <div class="mascota-info">
                        <div class="icon-mascota" style="color: white;">
                            <?php echo get_icon_html($mascota['nombre']); ?>
                        </div>
                        
                        <div class="details-mascota">
                            <h3 class="nombre-mascota">
                                <?php echo htmlspecialchars($mascota['nombre']); ?>
                                <span class="tag-mascota tag-<?php echo $status_mascota_class; ?>">
                                    <?php echo htmlspecialchars(ucfirst(str_replace('-', ' ', $mascota['estatus_mascota']))); ?>
                                </span>
                            </h3>
                            
                            <p class="caracteristicas"><?php echo htmlspecialchars($mascota['detalles_mascota']); ?></p>
                            <p class="dueno">Dueño: <?php echo htmlspecialchars($mascota['dueno_info']); ?></p>
                        </div>
                    </div>
                    
                    <div class="notes-mascota">
                        <p>Notas: <?php echo nl2br(htmlspecialchars($mascota['notas'] ?? 'Sin notas.')); ?></p>
                    </div>
                    
                    <div class="resumen-servicio">
                        <p>Último servicio: **<?php echo htmlspecialchars($mascota['servicio_resumen']); ?>**</p>
                        <p><?php echo date('d/m/Y H:i', strtotime($mascota['fecha_resumen'])); ?> hrs</p>
                    </div>
                    
                    <div class="status-tag-container">
                        <span class="tag-estado tag-<?php echo $status_service_class; ?>">
                            <?php echo htmlspecialchars($mascota['estatus_servicio']); ?>
                        </span>
                    </div>
                </div>

                <?php endforeach; ?>
            <?php endif; ?>
            
        </section>

    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const filterButtons = document.querySelectorAll('.filter-tabs .tab-button');
            const mascotaCards = document.querySelectorAll('.mascotas-list .mascota-card');
            const searchInput = document.getElementById('search-input');
            

            const applyFilter = (filter) => {
                const currentSearchText = searchInput.value.toLowerCase();

                mascotaCards.forEach(card => {
                    const category = card.dataset.category;
                    const matchesFilter = filter === 'all' || category === filter || (filter === 'pendiente' && (category === 'pendiente' || category === 'confirmado'));
                    const matchesSearch = card.dataset.search.toLowerCase().includes(currentSearchText);
                    
                    if (matchesFilter && matchesSearch) {
                        card.style.display = 'grid'; 
                    } else {
                        card.style.display = 'none'; 
                    }
                });
            };
            
            filterButtons.forEach(button => {
                button.addEventListener('click', () => {
          
                    filterButtons.forEach(btn => btn.classList.remove('active'));
            
                    button.classList.add('active');

                    applyFilter(button.dataset.filter);
                });
            });

       
            const applySearch = () => {
                const searchText = searchInput.value.toLowerCase();
                const activeFilter = document.querySelector('.filter-tabs .tab-button.active').dataset.filter;

                mascotaCards.forEach(card => {
                    const textContent = card.dataset.search.toLowerCase(); 
                    const matchesSearch = textContent.includes(searchText);
                    
                    const category = card.dataset.category;
                    const matchesFilter = activeFilter === 'all' || category === activeFilter || (activeFilter === 'pendiente' && (category === 'pendiente' || category === 'confirmado'));

                    if (matchesSearch && matchesFilter) {
                        card.style.display = 'grid';
                    } else {
                        card.style.display = 'none';
                    }
                });
            };
            
            searchInput.addEventListener('keyup', applySearch);

            applyFilter('all');
        });
    </script>
</body>
</html>