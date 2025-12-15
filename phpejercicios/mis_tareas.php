<?php
session_start();

// --- CONFIGURACIÓN DE LA BASE DE DATOS Y AUTENTICACIÓN ---
require("lib_caso_practico3.php"); 
$server = "localhost";
$base = "guarderia";
$usr = "root";
$pass = "12345";

// --- GUARDRAIL DE AUTENTICACIÓN ---
if (!isset($_SESSION['id_trabajador'])) {
    header("Location: login_admin.php"); 
    exit;
}

// --- DATOS DEL TRABAJADOR ---
$id_trabajador = $_SESSION['id_trabajador']; 
$current_page = 'mis_tareas'; 

// =========================================================================
// 1. OBTENER DATOS BÁSICOS DEL TRABAJADOR
// =========================================================================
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
    // Valores de fallback si la sesión es válida pero el registro no se encuentra
    $nombre_trabajador = "Trabajador HostPet"; 
    $rol_display = "Trabajador"; 
}


// =========================================================================
// 2. OBTENER TODAS LAS TAREAS ASIGNADAS AL TRABAJADOR
// =========================================================================
$query_tareas_db = "
    SELECT 
        r.id AS id_reservacion,
        m.nombre AS mascota,
        r.servicio_tipo AS servicio,
        r.fecha_inicio,
        r.estado AS estatus,
        m.notas_especiales
    FROM 
        reservaciones r 
    JOIN 
        mascotas m ON r.mascota_id = m.idmascotas
    WHERE 
        r.id_trabajador = $id_trabajador
    ORDER BY 
        r.fecha_inicio DESC
";
$tareas_db = seleccionar($query_tareas_db, $server, $base, $usr, $pass);

// =========================================================================
// 3. CÁLCULO DE MÉTRICAS (Basado en la BD)
// =========================================================================
$total_tareas = count($tareas_db);
$en_progreso = 0;
$pendientes = 0; 
$completados = 0; 

foreach ($tareas_db as $tarea) {
    if ($tarea['estatus'] == 'En Progreso') {
        $en_progreso++;
    } elseif ($tarea['estatus'] == 'Pendiente' || $tarea['estatus'] == 'Confirmado') {
        $pendientes++;
    } elseif ($tarea['estatus'] == 'Completado') {
        $completados++;
    }
}

// =========================================================================
// 4. FUNCIONES AUXILIARES (Lógica de presentación)
// =========================================================================

function get_status_class($status) {
    // Convierte el estado a una clase CSS válida (ej: 'En Progreso' -> 'en-progreso')
    return strtolower(str_replace(' ', '-', $status));
}



$titulo_pagina = "Mis Tareas - HostPet Trabajador";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo_pagina; ?></title>
        <link rel="stylesheet" href="admin_dashboard.css">
    <link rel="stylesheet" href="trabajador_dashboard.css">
    <link rel="stylesheet" href="mis_tareas.css">
    
    <style>
        /* Estilos generales para el layout de la tarjeta de tarea */
        .tareas-list {
            display: grid;
            gap: 20px;
            padding: 20px 0;
        }
        .tarea-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            padding: 20px;
            /* Cambiado para no necesitar la columna extra de notas */
            display: grid; 
            grid-template-columns: 3fr 1fr; 
            align-items: center;
        }
        
        .main-details {
            display: flex;
            align-items: center;
        }
        .service-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 24px;
            margin-right: 20px;
        }
        .text-details {
            display: flex;
            flex-direction: column;
        }
        .mascota-name {
            margin: 0;
            font-size: 1.2em;
            font-weight: bold;
        }
        .service-name, .date-time {
            margin: 2px 0;
            font-size: 0.9em;
            color: #666;
        }
        /* Clase 'mostrar-link' eliminada porque ya no hay notas que ocultar */
        
        /* Acciones y tags de estado (columna derecha) */
        .actions-buttons {
            display: flex;
            flex-direction: column;
            gap: 10px;
            align-items: flex-end;
            text-align: right;
        }
        .tag-estado {
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: bold;
            font-size: 0.8em;
        }
        .tag-pendiente, .actions-pendiente, .tag-confirmado, .actions-confirmado {
            background-color: #fff3cd;
            color: #856404;
        }
        .tag-en-progreso, .actions-en-progreso {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .tag-completado, .actions-completado {
            background-color: #d4edda;
            color: #155724;
        }
        
        /* Botones de acción */
        .btn-action {
            padding: 8px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9em;
            font-weight: bold;
            transition: background-color 0.2s;
            width: 100%; /* Para que tengan ancho fijo */
            max-width: 200px;
        }
        .btn-comenzar { background-color: #17a2b8; color: white; }
        .btn-comenzar:hover { background-color: #138496; }
        .btn-completar { background-color: #28a745; color: white; }
        .btn-completar:hover { background-color: #218838; }
        
        /* Panel de En Progreso (Diseño de columna 2) */
        .en-progreso-panel {
            display: flex;
            flex-direction: column;
            gap: 10px;
            align-items: flex-end;
            width: 100%;
        }
        /* Se eliminó el textarea para notas */
        
        .progress-actions {
            width: 100%;
            display: flex;
            justify-content: flex-end;
        }
        
        /* Estilos del filtro de pestañas */
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin: 20px 0;
            border-bottom: 2px solid #eee;
            padding-bottom: 5px;
        }
        .tab-button {
            background: none;
            border: none;
            padding: 10px 15px;
            cursor: pointer;
            font-size: 1em;
            font-weight: bold;
            color: #666;
            border-bottom: 3px solid transparent;
            transition: all 0.2s;
        }
        .tab-button.active {
            color: #007bff;
            border-bottom: 3px solid #007bff;
        }
        .tab-button:hover:not(.active) {
            color: #333;
        }
        /* Search bar */
        .search-and-filter {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .search-bar {
            display: flex;
            align-items: center;
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            width: 300px;
        }
        .search-icon {
            margin-right: 10px;
            color: #999;
        }
        .search-bar input {
            border: none;
            outline: none;
            width: 100%;
        }

        /* Estilos ACTUALIZADOS para el botón "Volver al inicio" */
        .btn-back {
            display: inline-block;
            padding: 8px 15px;
            margin-bottom: 20px;
            /* Color azul tenue para dar sensación de navegación */
            background-color: #ff9900ff; 
            color: white; 
            text-decoration: none;
            border: none;
            border-radius: 5px;
            font-weight: normal;
            font-size: 0.9em;
            transition: background-color 0.2s;
        }

        .btn-back:hover {
            background-color: #0056b3;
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
            <a href="inicio_trabajador.php">Inicio</a>
            <a href="mis_tareas.php" class="active">Mis tareas</a>
            <a href="mascotas_asignadas.php">Mascotas asignadas</a>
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
            <a href="inicio_trabajador.php" class="btn-back">
                 Volver al inicio
            </a>
            
            <h1>Mis tareas</h1>
            <p><?php echo $total_tareas; ?> tareas en total</p>
        </header>

        <section class="search-and-filter">
            <div class="search-bar">
                
                <input type="text" id="search-input" placeholder="Buscar por nombre de la mascota">
            </div>

            <div class="filter-tabs">
                <button class="tab-button active" data-filter="all">Todas (<?php echo $total_tareas; ?>)</button>
                <button class="tab-button" data-filter="en-progreso">En progreso (<?php echo $en_progreso; ?>)</button>
                <button class="tab-button tag-pendiente" data-filter="pendiente">Pendientes (<?php echo $pendientes; ?>)</button>
                <button class="tab-button" data-filter="completado">Completadas (<?php echo $completados; ?>)</button>
            </div>
        </section>

        <section class="tareas-list">
            
            <?php if (empty($tareas_db)): ?>
                <p>No tienes tareas asignadas en este momento.</p>
            <?php else: ?>
                <?php foreach ($tareas_db as $tarea): 
    $status_class = get_status_class($tarea['estatus']);

    $filter_category = ($status_class === 'pendiente' || $status_class === 'confirmado') ? 'pendiente' : $status_class;
?>

                <div class="tarea-card <?php echo $status_class; ?>" data-category="<?php echo $filter_category; ?>" data-mascota="<?php echo htmlspecialchars($tarea['mascota']); ?>">
                
                    <div class="main-details">
                        <div class="service-icon" style="background-color: <?php echo $icon_data['color']; ?>; color: white;">
                        </div>
                    
                        <div class="text-details">
                            <h3 class="mascota-name"><?php echo htmlspecialchars($tarea['mascota']); ?>.</h3>
                            <p class="service-name"><?php echo htmlspecialchars($tarea['servicio']); ?></p>
                            <span class="date-time"><?php echo date('d/m/Y H:i', strtotime($tarea['fecha_inicio'])); ?> hrs</span>
                            
                            </div>
                    </div>
                
                    <div class="actions-area"> 
                        <?php if ($filter_category === 'pendiente'): ?>
                            <div class="actions-buttons actions-pendiente">
                                <span class="tag-estado tag-pendiente"><?php echo htmlspecialchars($tarea['estatus']); ?></span> 
                                <button class="btn-action btn-comenzar" data-id="<?php echo $tarea['id_reservacion']; ?>">Comenzar</button>
                                <button class="btn-action btn-completar" data-id="<?php echo $tarea['id_reservacion']; ?>">Completado</button>
                            </div>
                        <?php endif; ?>
                
                        <?php if ($status_class === 'en-progreso'): ?>
                        <div class="en-progreso-panel">
                            <span class="tag-estado tag-en-progreso">En Progreso</span>
                            <div class="progress-actions">
                                <button class="btn-action btn-completar" data-id="<?php echo $tarea['id_reservacion']; ?>">Finalizar tarea</button>
                            </div>
                        </div>
                        <?php endif; ?>
                
                        <?php if ($status_class === 'completado'): ?>
                        <div class="actions-buttons actions-completado">
                            <span class="tag-estado tag-completado">Completado</span> 
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php endforeach; ?>
            <?php endif; ?>
            
        </section>

    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const filterButtons = document.querySelectorAll('.filter-tabs .tab-button');
            const tareaCards = document.querySelectorAll('.tareas-list .tarea-card');
            // const mostrarLinks = document.querySelectorAll('.mostrar-link'); // Eliminado
            const searchInput = document.getElementById('search-input');
            
            // 1. Lógica de Mostrar más/menos (ELIMINADA)

            // 2. Lógica de Filtrado por Estado (Pestañas)
            const applyFilter = (filter) => {
                tareaCards.forEach(card => {
                    const category = card.dataset.category;
                    const matchesFilter = filter === 'all' || category === filter;
                    
                    // Asegurar que la tarjeta se muestre si coincide con el filtro y la búsqueda
                    if (matchesFilter) {
                        card.style.display = card.style.searchMatch === 'false' ? 'none' : 'grid';
                    } else {
                        card.style.display = 'none'; 
                    }
                });
            };
            
            filterButtons.forEach(button => {
                button.addEventListener('click', () => {
                    // Desactivar todos los botones
                    filterButtons.forEach(btn => btn.classList.remove('active'));
                    // Activar el botón clicado
                    button.classList.add('active');

                    applyFilter(button.dataset.filter);
                });
            });
            
            // 3. Lógica de Búsqueda (Input)
            const applySearch = () => {
                const searchTerm = searchInput.value.toLowerCase();
                const activeFilterButton = document.querySelector('.filter-tabs .tab-button.active');
                const activeFilter = activeFilterButton ? activeFilterButton.dataset.filter : 'all';

                tareaCards.forEach(card => {
                    const mascotaName = card.dataset.mascota.toLowerCase();
                    const matchesSearch = mascotaName.includes(searchTerm);
                    card.style.searchMatch = matchesSearch ? 'true' : 'false';
                    
                    const category = card.dataset.category;
                    const matchesFilter = activeFilter === 'all' || category === activeFilter;

                    if (matchesSearch && matchesFilter) {
                        card.style.display = 'grid'; // Mostrar
                    } else {
                        card.style.display = 'none'; // Ocultar
                    }
                });
            };
            
            searchInput.addEventListener('keyup', applySearch);

            // 4. Implementación de acción real con Fetch (AJAX)
            const handleAction = async (id, newStatus) => {
                try {
                    const response = await fetch('update_tarea_status.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            id_reservacion: id,
                            new_status: newStatus 
                        })
                    });

                    const result = await response.json();

                    if (result.success) {
                        alert(`Tarea #${id} actualizada a: ${newStatus}. La página se recargará para actualizar los contadores.`);
                        // Recargar la página para reflejar el cambio en los contadores y las tarjetas filtradas
                        window.location.reload(); 
                    } else {
                        alert(`Error al actualizar la tarea: ${result.message || 'Error desconocido del servidor'}`);
                    }
                } catch (error) {
                    console.error('Error en la solicitud Fetch:', error);
                    alert('Hubo un error de conexión al actualizar la tarea. Revisa el archivo update_tarea_status.php');
                }
            };
            
            // Evento para el botón COMENZAR (Pendiente -> En Progreso)
            document.querySelectorAll('.btn-comenzar').forEach(button => {
                button.addEventListener('click', (e) => handleAction(e.target.dataset.id, 'En Progreso'));
            });

            // Evento para el botón COMPLETADO (Pendiente/En Progreso -> Completado)
            document.querySelectorAll('.btn-completar').forEach(button => {
                button.addEventListener('click', (e) => {
                    if (confirm('¿Estás seguro de que deseas marcar esta tarea como COMPLETADA?')) {
                        handleAction(e.target.dataset.id, 'Completado');
                    }
                });
            });

        });
    </script>
</body>
</html>