<?php
session_start();

// Redirigir si no está logueado
if (!isset($_SESSION['usuario'])) {
    header("location: iniciar_sesion.php"); 
    exit;
}

// --- CONEXIÓN A LA BASE DE DATOS Y OBTENCIÓN DE DATOS NECESARIOS ---

require("lib_caso_practico3.php");

$server = "localhost";
$base   = "guarderia";
$usr    = "root";
$pass   = "12345";

$correo_usuario = $_SESSION['usuario']; 
$nombre_usuario = $correo_usuario;

$cnx = @mysqli_connect($server, $usr, $pass, $base);
$usuario_id = 0;
$mascotas = [];

if ($cnx) {
    $correo_escapado = mysqli_real_escape_string($cnx, $correo_usuario);
    
    // Obtener ID y nombre del usuario
    $query_usuario = "SELECT idusuarios, usuario FROM usuarios WHERE correo = '$correo_escapado'";
    $res_usuario = seleccionar($query_usuario, $server, $base, $usr, $pass);
    
    if (!empty($res_usuario) && isset($res_usuario[0])) {
        $usuario_id = $res_usuario[0]['idusuarios'];
        $nombre_usuario = $res_usuario[0]['usuario']; 
    }
    
    // Obtener lista de mascotas
    if ($usuario_id > 0) {
        $query_mascotas = "SELECT idmascotas, nombre, tipo_animal FROM mascotas WHERE idusuario = $usuario_id";
        $mascotas = seleccionar($query_mascotas, $server, $base, $usr, $pass);
    }
    
    mysqli_close($cnx);
}

$today_date = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reservaciones - HostPet</title>
    <link rel="stylesheet" href="inicio_guarderia.css"> 
    <link rel="stylesheet" href="reservaciones.css"> 
    <style>
    /* Estilos para el mensaje de error */
    .error-message {
        width: 100%;
        max-width: 800px;
        margin: 10px auto 20px;
        padding: 15px;
        background-color: #fce8e8;
        border: 1px solid #e57373;
        color: #c62828;
        border-radius: 8px;
        font-weight: bold;
        text-align: center;
    }
    /* Estilo para ocultar el radio button nativo */
    .service-card input[type="radio"],
    .time-slot-option input[type="radio"] {
        display: none; 
    }
    /* Estilo para indicar selección visualmente */
    .service-card input[type="radio"]:checked + h3 {
        color: #f59f00; 
    }
    .service-card input[type="radio"]:checked + h3::before {
        content: "✔ ";
    }
    .time-slot-option input[type="radio"]:checked + span {
        background-color: #f59f00;
        color: white;
        border: 1px solid #f59f00;
    }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="top-section">
            <div class="logo-section">
                <img src="pata_de_perro.jpg" alt="HostPet Logo">
                <span>HostPet</span>
            </div>

            <div class="nav-menu">
                <a href="inicio_guarderia.php">Inicio</a>
                <a href="mascotas.php">Mascotas</a>
                <a href="reservaciones.php" class="active">Reservaciones</a> 
                <a href="mis_reservaciones.php">Mis Reservaciones</a>
                <a href="servicios.php">Servicios</a>
                <a href="perfil.php">Perfil</a>
                <a href="ayuda.php">Ayuda</a>
            </div>
        </div>

        <div class="profile-logout">
            <div class="profile-info">
                <div class="avatar" style="width: 50px; height: 50px; overflow: hidden; border-radius: 50%;">
                    <img src="inicio de sesion.jpg" alt="Avatar del usuario" class="avatar-img-small" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <span><?php echo htmlspecialchars($nombre_usuario); ?></span>
            </div>
            <div class="sign-out">
                <a href="logout_caso_practico3.php">Cerrar sesión</a>
            </div>
        </div>
    </div>
    
    <div class="main-content">
        
        <?php
        // Mensajes de error (copiados de la versión funcional anterior)
        if (isset($_SESSION['mensaje_error'])) {
            echo '<div class="error-message">❌ ' . htmlspecialchars($_SESSION['mensaje_error']) . '</div>';
            unset($_SESSION['mensaje_error']); 
        }
        if (isset($_GET['error']) && $_GET['error'] == 'missing_data') {
            echo '<div class="error-message">❌ **Error de Formulario:** Por favor, asegúrate de seleccionar una **Mascota**, un **Servicio**, la **Fecha** y los **Horarios** antes de confirmar.</div>';
        }
        ?>

        <div class="header">
            <h1>Nueva Reservación</h1>
            <p>Selecciona el servicio que deseas reservar.</p>
        </div>

        <form action="procesar_reservacion.php" method="POST" class="reservation-form" id="reservationForm">
            
            <div class="service-selection-grid">
                
                <label for="service-diurno" class="service-card" data-service-type="diurno" data-price="150" data-label="Alojamiento Diurno">
                    <input type="radio" id="service-diurno" name="servicio" value="diurno" required>
                    <h3>Alojamiento Diurno</h3>
                    <p>Cuidado durante el día (9 AM - 5 PM). Requiere hora de entrega y recogida.</p>
                    <span class="price">$150 MXN / Día</span>
                </label>

                <label for="service-guarderia" class="service-card" data-service-type="guarderia" data-price="350" data-label="Guardería (1 Noche)">
                    <input type="radio" id="service-guarderia" name="servicio" value="guarderia">
                    <h3>Guardería</h3>
                    <p>Estadía completa incluyendo una noche. Solo requiere hora de entrega.</p>
                    <span class="price">$350 MXN / Noche</span>
                </label>

                <label for="service-banos" class="service-card" data-service-type="baños" data-price="100" data-label="Baños">
                    <input type="radio" id="service-banos" name="servicio" value="baños">
                    <h3>Baños</h3>
                    <p>Servicio de limpieza y aseo. Requiere hora de entrega y recogida.</p>
                    <span class="price">$100 MXN / Servicio</span>
                </label>
            </div>
            <h2>Detalles de la Reserva</h2>

            <div class="form-section">
                <label for="mascota_id">Mascota a reservar *</label>
                <select id="mascota_id" name="mascota_id" required>
                    <option value="" disabled selected>Selecciona tu mascota</option>
                    <?php 
                    if (!empty($mascotas)) {
                        foreach ($mascotas as $mascota) {
                            $id = htmlspecialchars($mascota['idmascotas']);
                            $nombre = htmlspecialchars($mascota['nombre']);
                            $tipo = htmlspecialchars($mascota['tipo_animal']);
                            echo "<option value='{$id}'>{$nombre} ({$tipo})</option>";
                        }
                    } else {
                        echo "<option value='' disabled>No tienes mascotas registradas.</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-section date-section">
                <div class="input-row">
                    <div class="input-group">
                        <label for="fecha_inicio" id="labelFecha">Fecha de Servicio *</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" required min="<?php echo $today_date; ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-section" id="timeSlotsSectionEntrega" style="display:none;">
                <label id="labelHoraSlotsEntrega">Horario de Entrega (Check-in) *</label>
                <div class="time-slots-grid" id="timeSlotsGridEntrega">
                </div>
                <input type="hidden" id="hora_entrega" name="hora_entrega" required>
            </div>
            
            <div class="form-section" id="timeSlotsSectionRecogida" style="display:none;">
                <label id="labelHoraSlotsRecogida">Horario de Recogida (Check-out) *</label>
                <div class="time-slots-grid" id="timeSlotsGridRecogida">
                </div>
                <input type="hidden" id="hora_recogida" name="hora_recogida">
            </div>

            <div class="price-summary">
                <h4>Resumen Estimado</h4>
                <p>Servicio Seleccionado: <span id="summaryService">--</span></p>
                <p>Precio Unitario: <span id="summaryPriceUnit">$0 MXN</span></p>
                <h3>Total Estimado: <span id="summaryTotal">$0 MXN</span></h3>
            </div>

            <div class="button-group">
                <button type="submit" class="btn-reservar">Confirmar Reservación</button>
            </div>
        </form>

    </div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const serviceCards = document.querySelectorAll('.service-card input[type="radio"]');
        const fechaInput = document.getElementById('fecha_inicio');
        
        // Elementos de Entrega
        const timeSlotsSectionEntrega = document.getElementById('timeSlotsSectionEntrega');
        const timeSlotsGridEntrega = document.getElementById('timeSlotsGridEntrega');
        const horaEntregaHidden = document.getElementById('hora_entrega');
        const labelHoraSlotsEntrega = document.getElementById('labelHoraSlotsEntrega');
        
        // Elementos de Recogida (NUEVOS)
        const timeSlotsSectionRecogida = document.getElementById('timeSlotsSectionRecogida');
        const timeSlotsGridRecogida = document.getElementById('timeSlotsGridRecogida');
        const horaRecogidaHidden = document.getElementById('hora_recogida');
        const labelHoraSlotsRecogida = document.getElementById('labelHoraSlotsRecogida');

        // Otros elementos
        const labelFecha = document.getElementById('labelFecha');
        const summaryService = document.getElementById('summaryService');
        const summaryPriceUnit = document.getElementById('summaryPriceUnit');
        const summaryTotal = document.getElementById('summaryTotal');
        const reservationForm = document.getElementById('reservationForm');
        const mascotaSelect = document.getElementById('mascota_id');

        // --- SLOTS DE HORARIO ACTUALIZADOS ---
        const SLOTS_ENTREGA = {
            // Guardería Diurna y Baños: Apertura a las 9 AM.
            'diurno': [
                { value: '09:00', label: '9:00 AM' }, 
                { value: '11:00', label: '11:00 AM' }, 
                { value: '13:00', label: '1:00 PM' }
            ],
            'guarderia': [
                { value: '18:00', label: '6:00 PM' } 
            ],
            'baños': [
                { value: '09:00', label: '9:00 AM' }, 
                { value: '11:00', label: '11:00 AM' }, 
                { value: '13:00', label: '1:00 PM' }
            ]
        };

        const SLOTS_RECOGIDA = {
            // Recogida cada 2 horas hasta las 5 PM (1 PM, 3 PM, 5 PM).
            'diurno': [
                { value: '13:00', label: '1:00 PM' }, 
                { value: '15:00', label: '3:00 PM' }, 
                { value: '17:00', label: '5:00 PM' } 
            ],
            // Guardería: Recogida al día siguiente (gestionado en PHP)
            'guarderia': [], 
            'baños': [
                { value: '13:00', label: '1:00 PM' }, 
                { value: '15:00', label: '3:00 PM' }, 
                { value: '17:00', label: '5:00 PM' } 
            ]
        };

        function formatPrice(price) {
            return '$' + price.toFixed(2) + ' MXN';
        }

        function calculateTotal() {
            const selectedService = document.querySelector('.service-card input[type="radio"]:checked');
            
            if (!selectedService) {
                summaryService.textContent = '--';
                summaryPriceUnit.textContent = formatPrice(0);
                summaryTotal.textContent = formatPrice(0);
                return;
            }

            const card = selectedService.closest('.service-card');
            const price = parseFloat(card.dataset.price);
            const serviceLabel = card.dataset.label;
            const serviceType = card.dataset.serviceType;
            
            summaryService.textContent = serviceLabel;
            summaryPriceUnit.textContent = formatPrice(price) + ' / ' + (serviceType === 'diurno' ? 'Día' : serviceType === 'guarderia' ? 'Noche' : 'Servicio');
            summaryTotal.textContent = formatPrice(price);
        }

        /**
         * Renders the time slot options for a given type (entrega or recogida)
         * @param {string} serviceType - 'diurno', 'guarderia', or 'baños'
         * @param {string} slotType - 'entrega' or 'recogida'
         */
        function renderSlots(serviceType, slotType) {
            const isEntrega = slotType === 'entrega';
            const slotsData = isEntrega ? SLOTS_ENTREGA[serviceType] : SLOTS_RECOGIDA[serviceType];
            const gridElement = isEntrega ? timeSlotsGridEntrega : timeSlotsGridRecogida;
            const hiddenInput = isEntrega ? horaEntregaHidden : horaRecogidaHidden;
            const sectionElement = isEntrega ? timeSlotsSectionEntrega : timeSlotsSectionRecogida;
            const radioName = isEntrega ? 'slot_hora_entrega_radio' : 'slot_hora_recogida_radio';

            gridElement.innerHTML = '';
            hiddenInput.value = ''; // Limpiar valor
            
            if (!slotsData || slotsData.length === 0) {
                sectionElement.style.display = 'none';
                hiddenInput.removeAttribute('required');
                return;
            }

            sectionElement.style.display = 'block';
            hiddenInput.setAttribute('required', 'required'); 

            slotsData.forEach((slot, index) => {
                const inputId = `slot-${slotType}-${serviceType}-${index}`;
                
                const input = document.createElement('input');
                input.type = 'radio';
                input.id = inputId;
                input.name = radioName;
                input.value = slot.value;
                input.addEventListener('change', function() {
                    // ASIGNACIÓN CRÍTICA DEL VALOR
                    hiddenInput.value = this.value; 
                });

                const span = document.createElement('span');
                span.textContent = slot.label;
                
                const label = document.createElement('label');
                label.htmlFor = inputId; 
                label.classList.add('time-slot-option');
                
                label.appendChild(input);
                label.appendChild(span);
                gridElement.appendChild(label);
            });
        }


        function handleServiceChange() {
            const selectedService = document.querySelector('.service-card input[type="radio"]:checked');
            
            const card = selectedService ? selectedService.closest('.service-card') : null;
            const serviceType = card ? card.dataset.serviceType : '';

            // 1. Lógica de UI y Etiquetas y Renderizado
            if (serviceType === 'diurno' || serviceType === 'baños') {
                labelFecha.textContent = 'Fecha de Servicio *';
                labelHoraSlotsEntrega.textContent = 'Horario de Entrega (Check-in) *';
                labelHoraSlotsRecogida.textContent = 'Horario de Recogida (Check-out) *';
                
                // Renderizar y mostrar AMBAS
                renderSlots(serviceType, 'entrega');
                renderSlots(serviceType, 'recogida');
                
            } else if (serviceType === 'guarderia') {
                labelFecha.textContent = 'Fecha de Ingreso *';
                labelHoraSlotsEntrega.textContent = 'Horario de Entrega (Check-in) *';
                
                // Renderizar y mostrar solo ENTREGA
                renderSlots(serviceType, 'entrega');
                
                // Ocultar Recogida (gestionada en PHP al día siguiente)
                timeSlotsSectionRecogida.style.display = 'none';
                horaRecogidaHidden.removeAttribute('required');

            } else {
                 labelFecha.textContent = 'Fecha *';
            }
            
            calculateTotal();
        }

        // --- Event Listeners ---
        serviceCards.forEach(card => {
            card.addEventListener('change', handleServiceChange); 
        });

        fechaInput.addEventListener('change', calculateTotal);
        
        // **VALIDACIÓN JS AL SUBIR EL FORMULARIO**
        reservationForm.addEventListener('submit', function(event) {
            
            // 1. Validar Slot de Hora de ENTREGA
            if (horaEntregaHidden.hasAttribute('required') && horaEntregaHidden.value === "") {
                event.preventDefault(); 
                alert("Por favor, selecciona un horario de entrega (Check-in).");
                return;
            }
            
            // 2. Validar Slot de Hora de RECOGIDA (solo si es Diurno/Baños)
            if (horaRecogidaHidden.hasAttribute('required') && horaRecogidaHidden.value === "") {
                event.preventDefault(); 
                alert("Por favor, selecciona un horario de recogida (Check-out).");
                return;
            }

            // 3. Validar Mascota
            if (mascotaSelect.value === "") {
                event.preventDefault();
                alert("Por favor, selecciona una mascota.");
                return;
            }
        });
        
        handleServiceChange(); 
    });
</script>
</body>
</html>