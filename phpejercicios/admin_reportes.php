<?php
session_start();


$current_page = 'admin_reportes'; 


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
-
$periodo_select = $_GET['periodo'] ?? 'Ultimos 30 dias';

$date_condition = "";
$periodo_display = "";

switch ($periodo_select) {
    case 'Este Mes':
        $start_date = date('Y-m-01 00:00:00');
        $date_condition = "AND r.fecha_creacion >= '{$start_date}'";
        $periodo_display = "Este Mes";
        break;
    case 'Ultimos 6 meses':
        $start_date = date('Y-m-d H:i:s', strtotime('-6 months'));
        $date_condition = "AND r.fecha_creacion >= '{$start_date}'";
        $periodo_display = "Últimos 6 meses";
        break;
    case 'Todo el historial':
        $date_condition = "";
        $periodo_display = "Todo el historial";
        break;
    case 'Ultimos 30 dias':
    default:
        $start_date = date('Y-m-d H:i:s', strtotime('-30 days'));
        $date_condition = "AND r.fecha_creacion >= '{$start_date}'";
        $periodo_select = 'Ultimos 30 dias'; 
        $periodo_display = "Últimos 30 días";
        break;
}



$query_metrics = "
    SELECT 
        -- Ganancias Totales (Suma de costo_total de reservaciones completadas en el período)
        SUM(CASE WHEN r.estado = 'Completado' THEN r.costo_total ELSE 0 END) AS ganancias_totales,
        
        -- Reservaciones en el Período (Total de reservas creadas en el período)
        COUNT(r.id) AS reservaciones_en_periodo,

        -- Servicios Completados (Total de reservas con estado 'Completado' en el período)
        COUNT(CASE WHEN r.estado = 'Completado' THEN 1 END) AS servicios_completados
    FROM 
        reservaciones r
    WHERE 
        1=1
        {$date_condition}
";

$metrics = seleccionar($query_metrics, $server, $base, $usr, $pass)[0];

$ganancias_totales = $metrics['ganancias_totales'] ?? 0;
$reservaciones_en_periodo = $metrics['reservaciones_en_periodo'] ?? 0;
$servicios_completados = $metrics['servicios_completados'] ?? 0;


$query_mascotas = "SELECT COUNT(idmascotas) AS total_mascotas FROM mascotas";
$mascotas_db = seleccionar($query_mascotas, $server, $base, $usr, $pass)[0];
$mascotas_registradas = $mascotas_db['total_mascotas'] ?? 0;


$titulo_pagina = "Reportes y Análisis - HostPet Admin";


$export_params = http_build_query([
    'periodo' => $periodo_display,
    'ganancias' => number_format($ganancias_totales, 2),
    'reservaciones' => $reservaciones_en_periodo,
    'completados' => $servicios_completados,
    'mascotas' => $mascotas_registradas
]);

$export_url = "exportar_pdf.php?" . $export_params;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo_pagina; ?></title>
    <link rel="stylesheet" href="admin_dashboard.css">
    <link rel="stylesheet" href="admin_reportes.css">
    <style>
       
        .main-content {
            display: flex;
            flex-direction: column;
            align-items: center; 
            padding: 20px;
        }

        .reportes-header {
            width: 100%;
            max-width: 1000px; 
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .header-actions {
            display: flex;
            gap: 10px;
        }
        
        .periodo-info {
            width: 100%;
            max-width: 1000px;
            text-align: left; 
            margin-bottom: 20px;
            font-size: 0.9em;
            color: #666;
        }

        .reportes-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr); 
            gap: 20px;
            width: 100%;
            max-width: 1000px; 
            margin-bottom: 40px;
        }
        
      
        .kpi-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            min-height: 120px;
        }

        .kpi-card .card-icon {
            font-size: 30px;
            padding: 10px;
            border-radius: 50%;
     
            background-color: #fce4ec; 
        }
        .kpi-card.reservaciones .card-icon { background-color: #e3f2fd; } 
        .kpi-card.completados .card-icon { background-color: #e8f5e9; } 
        .kpi-card.mascotas-total .card-icon { background-color: #fff3e0; } 

        .kpi-card .card-content {
            display: flex;
            flex-direction: column;
        }
        .kpi-card .title {
            margin: 0;
            font-size: 0.9em;
            color: #666;
        }
        .kpi-card .value {
            font-size: 1.8em;
            font-weight: bold;
            color: #333;
            margin: 5px 0;
        }
        .kpi-card .detail {
            font-size: 0.8em;
            color: #999;
        }

   
        .btn-exportar {
            display: inline-block;
            text-decoration: none;
            text-align: center;
            background-color: #ff9900;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        
    </style>
    <script>
     
        document.addEventListener('DOMContentLoaded', () => {
            const selectPeriodo = document.getElementById('periodo-filtro');
            
           
            const currentPeriodo = "<?php echo $periodo_select; ?>";
            selectPeriodo.value = currentPeriodo;
            
            selectPeriodo.addEventListener('change', (e) => {
                const selectedPeriodo = e.target.value;
                
                window.location.href = `admin_reportes.php?periodo=${encodeURIComponent(selectedPeriodo)}`;
            });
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
            <a href="inicio_administrador.php" class="<?php echo ($current_page == 'inicio_admin') ? 'active' : ''; ?>">Inicio</a>
            <a href="administrar_mascotas.php" class="<?php echo ($current_page == 'admin_mascotas') ? 'active' : ''; ?>">Administrar mascotas</a>
            <a href="admin_reservaciones.php" class="<?php echo ($current_page == 'admin_reservaciones') ? 'active' : ''; ?>">Reservaciones</a>
            <a href="admin_reportes.php" class="<?php echo ($current_page == 'admin_reportes') ? 'active' : 'active'; ?>">Reportes</a>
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
        <header class="admin-header reportes-header">
            <h1>Reportes y análisis</h1>
            <div class="header-actions">
                <select id="periodo-filtro" class="select-filtro">
                    <option value="Ultimos 30 dias">Últimos 30 días</option>
                    <option value="Este Mes">Este Mes</option>
                    <option value="Ultimos 6 meses">Últimos 6 meses</option>
                    <option value="Todo el historial">Todo el historial</option>
                </select>
            </div>
        </header>
        
        <p class="periodo-info">Datos mostrados para el período: **<?php echo htmlspecialchars($periodo_display); ?>**</p>

        <section class="kpi-cards-grid reportes-kpi-grid">
            
            <div class="kpi-card ganancias">
                <div class="card-icon">💰</div>
                <div class="card-content">
                    <p class="title">Ganancias totales</p>
                    <span class="value">$<?php echo number_format($ganancias_totales, 2); ?></span>
                    <span class="detail">Total acumulado</span>
                </div>
            </div>

            <div class="kpi-card reservaciones">
                <div class="card-icon">📅</div>
                <div class="card-content">
                    <p class="title">Reservaciones</p>
                    <span class="value"><?php echo $reservaciones_en_periodo; ?></span>
                    <span class="detail">Reservaciones en el período</span>
                </div>
            </div>

            <div class="kpi-card completados">
                <div class="card-icon">✅</div>
                <div class="card-content">
                    <p class="title">Completados</p>
                    <span class="value"><?php echo $servicios_completados; ?></span>
                    <span class="detail">Servicios finalizados</span>
                </div>
            </div>

            <div class="kpi-card mascotas-total">
                <div class="card-icon">🐕‍🦺</div>
                <div class="card-content">
                    <p class="title">Mascotas totales</p>
                    <span class="value"><?php echo $mascotas_registradas; ?></span>
                    <span class="detail">Mascotas registradas</span>
                </div>
            </div>
        </section>
        </div>
</body>
</html>