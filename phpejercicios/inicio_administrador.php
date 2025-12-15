<?php
session_start();

// Definir la página actual para marcar el enlace correcto como activo en el sidebar
$current_page = 'inicio_admin'; 

// --- CONFIGURACIÓN DE LA BASE DE DATOS ---
require("lib_caso_practico3.php"); // Asegúrate de que este archivo existe y funciona
$server = "localhost";
$base 	= "guarderia";
$usr 	= "root";
$pass 	= "12345";

// =========================================================================
// Lógica para obtener el nombre del administrador (Ajustado a tus columnas)
// =========================================================================

// Paso 1: Asumimos que el ID del trabajador está en la variable de sesión 'id_trabajador'
$id_admin_session = $_SESSION['id_trabajador'] ?? null; 
$nombre_usuario = "Administrador"; // Valor por defecto

if ($id_admin_session) {
    // Paso 2: Usamos la función seleccionar() para obtener el nombre
    // Columnas usadas: 'nombre' y 'id_trabajador' (de la tabla trabajadores)
    $query_nombre = "
        SELECT nombre 
        FROM trabajadores 
        WHERE id_trabajador = '{$id_admin_session}'
    ";
    
    $data_nombre = seleccionar($query_nombre, $server, $base, $usr, $pass);
    
    // Paso 3: Asignar el nombre si se encuentra
    if (!empty($data_nombre) && isset($data_nombre[0]['nombre'])) {
        $nombre_usuario = $data_nombre[0]['nombre'];
    } 
} 
// =========================================================================


// --- EXTRACCIÓN DE DATOS DE LA BASE DE DATOS (KPIs) ---

$fecha_hoy = date('Y-m-d');

// 1. MASCOTAS EN GUARDERÍA
$query_en_guarderia = "
    SELECT COUNT(DISTINCT r.mascota_id) AS count 
    FROM reservaciones r
    WHERE r.estado = 'Confirmada'
      AND r.fecha_inicio <= '$fecha_hoy'
      AND r.fecha_fin > '$fecha_hoy'
";
$data_en_guarderia = seleccionar($query_en_guarderia, $server, $base, $usr, $pass);
$mascotas_en_guarderia = $data_en_guarderia[0]['count'] ?? 0;
$mascotas_en_cuidado = $mascotas_en_guarderia;

// 2. RESERVAS DEL DÍA
$query_reservas_del_dia = "
    SELECT COUNT(id) AS count
    FROM reservaciones
    WHERE estado = 'Confirmada'
      AND (DATE(fecha_inicio) = '$fecha_hoy' OR DATE(fecha_fin) = '$fecha_hoy')
";
$data_reservas_del_dia = seleccionar($query_reservas_del_dia, $server, $base, $usr, $pass);
$reservas_del_dia = $data_reservas_del_dia[0]['count'] ?? 0;


// 3. RESERVAS PENDIENTES
$query_reservas_pendientes = "
    SELECT COUNT(id) AS count
    FROM reservaciones
    WHERE estado = 'Pendiente'
";
$data_pendientes = seleccionar($query_reservas_pendientes, $server, $base, $usr, $pass);
$reservas_pendientes = $data_pendientes[0]['count'] ?? 0;


// 4. MASCOTAS TOTALES REGISTRADAS
$query_mascotas_totales = "
    SELECT COUNT(idmascotas) AS count 
    FROM mascotas
";
$data_mascotas_totales = seleccionar($query_mascotas_totales, $server, $base, $usr, $pass);
$mascotas_totales = $data_mascotas_totales[0]['count'] ?? 0;

// 5. Mascotas en Casa (Total - En Cuidado)
$mascotas_en_casa = max(0, $mascotas_totales - $mascotas_en_cuidado); 


// --- LÓGICA PARA DATOS DE TABLAS (Reservaciones Recientes) ---
$query_reservas_recientes = "
    SELECT 
        m.nombre AS nombre_mascota,
        r.servicio_tipo AS servicio,
        r.fecha_inicio,
        r.estado
    FROM reservaciones r
    JOIN mascotas m ON r.mascota_id = m.idmascotas 
    ORDER BY r.fecha_creacion DESC
    LIMIT 2
";
$reservas_recientes = seleccionar($query_reservas_recientes, $server, $base, $usr, $pass);

// -----------------------------------------------------------

$titulo_pagina = "Vista de Administrador - HostPet";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo_pagina; ?></title>
    <link rel="stylesheet" href="admin_dashboard.css">
    <link rel="stylesheet" href="inicio_administrador.css">
    <style>
        /* Estilos CSS para la imagen de perfil y el contenedor (Si no están en admin_dashboard.css) */
        .profile-info img {
            width: 35px; /* Ajusta el tamaño de la imagen */
            height: 35px;
            border-radius: 50%; /* Si quieres que sea redonda */
            object-fit: cover;
            margin-right: 10px;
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
            <a href="admin_reservaciones.php" class="<?php echo ($current_page == 'admin_reservaciones') ? 'active' : ''; ?>">Reservaciones</a>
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
        <header class="admin-header">
            <h1>Vista de administrador</h1>
            <h2>Bienvenido <?php echo htmlspecialchars($nombre_usuario); ?>.</h2>
           
        </header>

        <section class="kpi-cards-grid">
            
            <div class="kpi-card guarderia">
                <div class="card-icon">🐾</div>
                <div class="card-content">
                    <p class="title">Mascotas en guardería</p>
                    <span class="value"><?php echo $mascotas_en_guarderia; ?></span>
                    <span class="detail">Actualmente en el sitio</span>
                </div>
            </div>

            <div class="kpi-card del-dia">
                <div class="card-icon">🗓️</div>
                <div class="card-content">
                    <p class="title">Reservaciones del día</p>
                    <span class="value"><?php echo $reservas_del_dia; ?></span>
                    <span class="detail">Llegadas y salidas hoy</span>
                </div>
            </div>

            <div class="kpi-card pendientes">
                <div class="card-icon">🕒</div>
                <div class="card-content">
                    <p class="title">Pendientes</p>
                    <span class="value"><?php echo $reservas_pendientes; ?></span>
                    <span class="detail">En espera de confirmación</span>
                </div>
            </div>

            <div class="kpi-card totales">
                <div class="card-icon">🐕</div>
                <div class="card-content">
                    <p class="title">Mascotas totales</p>
                    <span class="value"><?php echo $mascotas_totales; ?></span>
                    <span class="detail">Mascotas registradas</span>
                </div>
            </div>
        </section>

        <section class="tools-grid">
            <a href="administrar_mascotas.php" class="tool-card mascotas">
                <div class="tool-icon">🟠</div>
                <p class="tool-title">Administrar mascotas</p>
                <p class="tool-description">Ver y editar todas las mascotas.</p>
            </a>

            <a href="admin_reservaciones.php" class="tool-card reservaciones">
                <div class="tool-icon">🔵</div>
                <p class="tool-title">Reservaciones</p>
                <p class="tool-description">Administrar y confirmar reservas.</p>
            </a>
            
            <a href="admin_reportes.php" class="tool-card reportes">
                <div class="tool-icon">🟣</div>
                <p class="tool-title">Reportes</p>
                <p class="tool-description">Ver análisis y datos clave.</p>
            </a>
            
            <a href="admin_ajustes.php" class="tool-card ajustes">
                <div class="tool-icon">⚙️</div>
                <p class="tool-title">Ajustes</p>
                <p class="tool-description">Configuración del sistema.</p>
            </a>
        </section>
        
        <section class="details-row">
            
            <div class="recent-reservations">
                <div class="title-row">
                    <h3>Reservaciones recientes</h3>
                    <a href="admin_reservaciones.php" class="ver-todo">Ver todo →</a>
                </div>
                
                <div class="reservation-list">
                    <?php if (!empty($reservas_recientes)): ?>
                        <?php foreach ($reservas_recientes as $reserva): ?>
                            <?php
                                // Determinar la clase de la etiqueta y el indicador
                                $tag_class = strtolower(str_replace(' ', '-', $reserva['estado']));
                                $status_indicator_class = ($reserva['estado'] == 'Confirmada') ? 'confirmed' : (($reserva['estado'] == 'Completada' || $reserva['estado'] == 'Finalizada') ? 'completed' : 'pending');
                            ?>
                            <div class="reservation-item">
                                <div class="status-indicator <?php echo $status_indicator_class; ?>"></div>
                                <div class="res-info">
                                    <span class="name"><?php echo htmlspecialchars($reserva['nombre_mascota']); ?>.</span>
                                    <span class="service"><?php echo htmlspecialchars($reserva['servicio']); ?>.</span>
                                </div>
                                <span class="date"><?php echo date('d/m/Y', strtotime($reserva['fecha_inicio'])); ?></span>
                                <span class="tag tag-<?php echo $tag_class; ?>"><?php echo htmlspecialchars($reserva['estado']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="no-data">No hay reservas recientes para mostrar.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="status-summary">
                <div class="title-row">
                    <h3>Resumen de Mascotas</h3>
                    <a href="administrar_mascotas.php" class="ver-todo">Ver todo →</a>
                </div>
                
                <div class="summary-box">
                    <div class="summary-item cuidados">
                        <i class="icon">🐶</i>
                        <span>En cuidados.</span>
                        <span class="count"><?php echo $mascotas_en_cuidado; ?></span>
                    </div>
                    <div class="summary-item casa">
                        <i class="icon">🏡</i>
                        <span>En casa.</span>
                        <span class="count"><?php echo $mascotas_en_casa; ?></span>
                    </div>
                </div>
            </div>

        </section>

    </div>
</body>
</html>