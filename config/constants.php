<?php
// Definir constantes de la aplicación
define('BASE_URL', '/SistemaCitas');
define('SITE_NAME', 'Sistema de Gestión de Citas');
define('TIMEZONE', 'America/Mexico_City');

// Configuración de sesión
define('SESSION_LIFETIME', 3600); // 1 hora en segundos

// Estados de citas
define('STATUS_PENDING', 1);
define('STATUS_CONFIRMED', 2);
define('STATUS_COMPLETED', 3);
define('STATUS_CANCELLED', 4);

// Configuración de horarios
define('BUSINESS_HOURS_START', '09:00:00');
define('BUSINESS_HOURS_END', '20:00:00');
define('APPOINTMENT_SLOT_MINUTES', 30);

// Configuración de paginación
define('ITEMS_PER_PAGE', 10);

// Establecer zona horaria
date_default_timezone_set(TIMEZONE);
?>
