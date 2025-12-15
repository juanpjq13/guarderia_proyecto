<?php
session_start();


$current_page = 'admin_mascotas'; 


require("lib_caso_practico3.php"); 
$server = "localhost";
$base   = "guarderia";
$usr = "root";
$pass= "12345";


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




$fecha_hoy = date('Y-m-d');


$busqueda = '';
$busqueda_sql = '';
if (isset($_GET['busqueda']) && !empty(trim($_GET['busqueda']))) {
    $busqueda = trim($_GET['busqueda']);
    $busqueda_sql = "%" . $busqueda . "%"; 
}


$estado_filtro = $_GET['estado'] ?? 'todos';



$query_mascotas_totales = "
    SELECT COUNT(idmascotas) AS total
    FROM mascotas
";
$data_totales = seleccionar($query_mascotas_totales, $server, $base, $usr, $pass);
$mascotas_totales = $data_totales[0]['total'] ?? 0;


$query_en_cuidados = "
    SELECT COUNT(DISTINCT r.mascota_id) AS count
    FROM reservaciones r
    WHERE r.estado = 'Confirmada' AND r.fecha_inicio <= '$fecha_hoy' AND r.fecha_fin > '$fecha_hoy'
";
$data_en_cuidados = seleccionar($query_en_cuidados, $server, $base, $usr, $pass);
$conteo_cuidados = $data_en_cuidados[0]['count'] ?? 0;

$query_pendientes = "
    SELECT COUNT(DISTINCT r.mascota_id) AS count
    FROM reservaciones r
    WHERE r.estado = 'Pendiente' AND r.fecha_fin > '$fecha_hoy'
";
$data_pendientes = seleccionar($query_pendientes, $server, $base, $usr, $pass);
$conteo_pendientes = $data_pendientes[0]['count'] ?? 0;

$conteo_casa = max(0, $mascotas_totales - $conteo_cuidados - $conteo_pendientes);



$where_search = ($busqueda) ? " AND m.nombre LIKE '$busqueda_sql' " : "";
$where_estado = '';

if ($estado_filtro !== 'todos') {
    
    $subquery_estado = "(
        SELECT r.estado
        FROM reservaciones r
        WHERE r.mascota_id = m.idmascotas
          AND r.fecha_fin > '$fecha_hoy' 
        ORDER BY r.fecha_inicio DESC
        LIMIT 1
    )";
    
    if ($estado_filtro === 'cuidados') {
        $where_estado = " AND {$subquery_estado} = 'Confirmada' ";
    } elseif ($estado_filtro === 'pendiente') {
        $where_estado = " AND {$subquery_estado} = 'Pendiente' ";
    } elseif ($estado_filtro === 'casa') {
        $where_estado = " AND ( {$subquery_estado} IS NULL OR {$subquery_estado} NOT IN ('Confirmada', 'Pendiente') ) ";
    }
}



$query_mascotas_list = "
    SELECT 
        m.idmascotas,
        m.nombre,
        m.tipo_animal,
        m.edad,
        m.tamano,
        m.notas_especiales,
        u.correo AS correo_dueno,
        
        -- Subconsulta para determinar el estado de presentación
        (
            SELECT r.estado
            FROM reservaciones r
            WHERE r.mascota_id = m.idmascotas
              AND r.fecha_fin > '$fecha_hoy' 
            ORDER BY r.fecha_inicio DESC
            LIMIT 1
        ) AS estado_reserva_reciente
    FROM 
        mascotas m
    JOIN 
        usuarios u ON m.idusuario = u.idusuarios
    WHERE 
        1=1 
        {$where_search} 
        {$where_estado} 
    ORDER BY 
        m.idmascotas DESC
";

$mascotas_list = seleccionar($query_mascotas_list, $server, $base, $usr, $pass);


$titulo_pagina = "Administrar Mascotas - HostPet Admin";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo_pagina; ?></title>
    <link rel="stylesheet" href="admin_dashboard.css">
    <link rel="stylesheet" href="administrar_mascotas.css">
    <style>
        
        .status-tag { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .tag-cuidados { background-color: #d4edda; color: #155724; }
        .tag-pendiente { background-color: #fff3cd; color: #856404; }
        .tag-casa, .tag-sin-reserva { background-color: #cfe2ff; color: #0747a6; }
        .no-mascotas { padding: 20px; text-align: center; border: 1px solid #ccc; border-radius: 8px; margin-top: 20px; }
        .filter-tabs a.active { background-color: #007bff; color: white; } 
     
        .btn-detalles { 
            display: block; 
            padding: 8px 12px; 
            text-align: center;
            background-color: #6c757d; 
            color: white; 
            border-radius: 4px; 
            text-decoration: none;
            font-size: 14px;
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
        <header class="page-header">
            <a href="inicio_administrador.php" class="back-link"> &lt; Volver al inicio</a>
            <h1>Administrar mascotas</h1>
            <p><?php echo $mascotas_totales; ?> mascotas registradas</p>
        </header>

        <section class="search-and-filter">
            <form method="GET" action="administrar_mascotas.php" class="search-form">
                <div class="search-bar">
                    <i class="search-icon">🔍</i>
                    <input type="hidden" name="estado" value="<?php echo htmlspecialchars($estado_filtro); ?>">
                    <input type="text" 
                            name="busqueda" 
                            placeholder="Buscar por nombre de la mascota"
                            value="<?php echo htmlspecialchars($busqueda); ?>">
                    <button type="submit" style="display: none;">Buscar</button> 
                </div>
            </form>

            <div class="filter-tabs">
                <a href="administrar_mascotas.php?busqueda=<?php echo htmlspecialchars($busqueda); ?>&estado=todos" class="tab-button <?php echo ($estado_filtro == 'todos') ? 'active' : ''; ?>">Todas (<?php echo $mascotas_totales; ?>)</a>
                
                <a href="administrar_mascotas.php?busqueda=<?php echo htmlspecialchars($busqueda); ?>&estado=cuidados" class="tab-button <?php echo ($estado_filtro == 'cuidados') ? 'active' : ''; ?>">En cuidados (<?php echo $conteo_cuidados; ?>)</a>
                
                <a href="administrar_mascotas.php?busqueda=<?php echo htmlspecialchars($busqueda); ?>&estado=pendiente" class="tab-button <?php echo ($estado_filtro == 'pendiente') ? 'active' : ''; ?>">Pendientes (<?php echo $conteo_pendientes; ?>)</a>
                
                <a href="administrar_mascotas.php?busqueda=<?php echo htmlspecialchars($busqueda); ?>&estado=casa" class="tab-button <?php echo ($estado_filtro == 'casa') ? 'active' : ''; ?>">En casa (<?php echo $conteo_casa; ?>)</a>
            </div>
        </section>

        <section class="mascotas-list">
            
            <?php if (!empty($mascotas_list)): ?>
                <?php foreach ($mascotas_list as $mascota): 
                    
                    $estado_actual = "En casa";
                    $tag_class = "tag-casa";
                    

                    if (!empty($mascota['estado_reserva_reciente'])) {
                        switch ($mascota['estado_reserva_reciente']) {
                            case 'Confirmada':
                                $estado_actual = "En cuidados";
                                $tag_class = "tag-cuidados";
                                break;
                            case 'Pendiente':
                                $estado_actual = "Pendiente";
                                $tag_class = "tag-pendiente";
                                break;
                            default:
                                $estado_actual = "En casa"; 
                                $tag_class = "tag-casa";
                                break;
                        }
                    } else {
                        $estado_actual = "En casa (Sin reservas)";
                        $tag_class = "tag-sin-reserva";
                    }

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
                  
                    $card_class = str_replace('tag-', '', $tag_class);
                ?>
                
                <div class="mascota-card <?php echo htmlspecialchars($card_class); ?>">
                    <div class="card-icon"><?php echo $emoji; ?></div>
                    <div class="card-details">
                        <div class="info-row">
                            <h3 class="name"><?php echo htmlspecialchars($mascota['nombre']); ?>.</h3>
                            <span class="status-tag <?php echo htmlspecialchars($tag_class); ?>"><?php echo htmlspecialchars($estado_actual); ?></span>
                        </div>
                        
                        <div class="metadata">
                            <span><?php echo htmlspecialchars($mascota['tipo_animal']); ?> | <?php echo htmlspecialchars($mascota['tamano']); ?> | <?php echo htmlspecialchars($mascota['edad']); ?> años</span>
                            <span class="owner">Dueño: <?php echo htmlspecialchars($mascota['correo_dueno']); ?></span>
                        </div>
                        
                        <div class="notes">
                            Notas: <?php echo htmlspecialchars($mascota['notas_especiales'] ?: 'Sin notas especiales.'); ?>
                        </div>
                    </div>

                    <div class="card-actions">
                        <a href="ver_historial.php?idmascota=<?php echo htmlspecialchars($mascota['idmascotas']); ?>" class="btn-detalles">
                            Ver Historial
                        </a>
                    </div>
                </div>

                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-mascotas">
                    <p>No hay mascotas registradas que coincidan con la búsqueda o el filtro de estado.</p>
                </div>
            <?php endif; ?>

        </section>

    </div>
</body>
</html>