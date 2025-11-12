# Guía de Instalación - Sistema de Gestión de Citas

## Pasos de Instalación en XAMPP

### 1. Preparar el Entorno

1. Instalar XAMPP si aún no lo tienes: https://www.apachefriends.org/
2. Asegúrate de que Apache y MySQL estén funcionando en el Panel de Control de XAMPP

### 2. Copiar los Archivos

1. Copia toda la carpeta **SistemaCitas** a: `C:\xampp\htdocs\`
2. La estructura debe quedar así: `C:\xampp\htdocs\SistemaCitas\`

### 3. Crear la Base de Datos

1. Abre tu navegador y ve a: `http://localhost/phpmyadmin`
2. Haz clic en "Nueva" en el panel izquierdo
3. Nombre de la base de datos: `SistemaGestionCitas`
4. Cotejamiento: `utf8mb4_general_ci`
5. Haz clic en "Crear"

### 4. Importar el Schema

1. Selecciona la base de datos `SistemaGestionCitas` que acabas de crear
2. Haz clic en la pestaña "Importar"
3. Haz clic en "Seleccionar archivo"
4. Navega a: `C:\xampp\htdocs\SistemaCitas\database\schema.sql`
5. Haz clic en "Continuar" en la parte inferior de la página
6. Espera a que termine la importación (verás un mensaje de éxito)

### 5. Verificar la Configuración

El archivo `config/database.php` ya está configurado con los valores por defecto de XAMPP:
- Host: `localhost`
- Usuario: `root`
- Contraseña: `` (vacía)
- Base de datos: `SistemaGestionCitas`

Si tu instalación de XAMPP usa diferentes credenciales, edita el archivo `config/database.php`

### 6. Acceder al Sistema

Abre tu navegador y ve a: `http://localhost/SistemaCitas/`

Deberías ver la página principal del sistema.

## Usuarios de Prueba

### Cliente de Prueba
- **Email:** cliente@example.com
- **Contraseña:** Cliente123!

### Administrador de Prueba
- **Email:** admin@elegante.com
- **Contraseña:** Admin123!
- **Negocio:** Barbería El Elegante

## Estructura de Archivos

\`\`\`
SistemaCitas/
├── admin/                  # Panel de administración
│   ├── appointments.php    # Gestión de citas
│   ├── categories.php      # Gestión de categorías
│   ├── dashboard.php       # Panel principal admin
│   ├── login.php          # Login de administradores
│   ├── logout.php         # Cerrar sesión admin
│   └── services.php       # Gestión de servicios
├── api/                    # Endpoints API
│   ├── cancel-appointment.php
│   ├── get-available-times.php
│   └── update-appointment-status.php
├── assets/
│   └── css/
│       └── style.css      # Estilos principales
├── client/                # Panel de clientes
│   ├── book-appointment.php
│   ├── cancel-appointment.php
│   ├── dashboard.php
│   └── logout.php
├── config/                # Configuración
│   ├── constants.php      # Constantes del sistema
│   ├── database.php       # Conexión a BD
│   └── session.php        # Manejo de sesiones
├── database/
│   └── schema.sql         # Script de base de datos
├── .htaccess             # Configuración Apache
├── index.php             # Página principal
├── login.php             # Login de clientes
├── register.php          # Registro de clientes
├── README.md             # Documentación
└── INSTALACION.md        # Esta guía
\`\`\`

## Solución de Problemas

### Error: No se puede conectar a la base de datos
- Verifica que MySQL esté corriendo en XAMPP
- Verifica que la base de datos `SistemaGestionCitas` exista
- Verifica las credenciales en `config/database.php`

### Error: Página en blanco
- Activa la visualización de errores en `.htaccess`
- Revisa los logs de Apache en: `C:\xampp\apache\logs\error.log`
- Verifica que PHP esté habilitado en XAMPP

### Error: Los estilos no se cargan
- Verifica que la ruta en `.htaccess` sea: `RewriteBase /SistemaCitas/`
- Limpia la caché del navegador (Ctrl + F5)
- Verifica que la carpeta `assets/css/style.css` exista

### Error: No puedo iniciar sesión
- Verifica que hayas importado correctamente el archivo `schema.sql`
- Los usuarios de prueba se crean automáticamente con el schema
- Revisa la consola del navegador (F12) para ver errores JavaScript

## Funcionalidades del Sistema

### Para Clientes
- Registrarse en el sistema
- Iniciar sesión
- Ver servicios disponibles por proveedor
- Agendar citas seleccionando:
  - Proveedor
  - Servicio
  - Fecha
  - Hora
- Ver historial de citas
- Cancelar citas pendientes

### Para Administradores
- Panel independiente por negocio (multi-tenant)
- Dashboard con estadísticas
- Gestionar citas:
  - Ver todas las citas
  - Confirmar citas pendientes
  - Cancelar citas
  - Ver información de clientes
- Gestionar servicios:
  - Crear servicios
  - Editar servicios
  - Establecer precios y duración
- Gestionar categorías de servicios

## Configuración Adicional

### Cambiar la Zona Horaria
Edita `config/constants.php`:
\`\`\`php
define('TIMEZONE', 'America/Mexico_City'); // Cambia según tu ubicación
\`\`\`

### Cambiar Horario de Atención
Edita `config/constants.php`:
\`\`\`php
define('BUSINESS_HOURS_START', '09:00:00'); // Hora de apertura
define('BUSINESS_HOURS_END', '20:00:00');   // Hora de cierre
\`\`\`

### Cambiar Duración de Slots de Tiempo
Edita `config/constants.php`:
\`\`\`php
define('APPOINTMENT_SLOT_MINUTES', 30); // Duración en minutos
\`\`\`

## Próximos Pasos

Una vez instalado, puedes:
1. Iniciar sesión como administrador
2. Crear tus propias categorías de servicios
3. Agregar tus servicios con precios
4. Los clientes podrán registrarse y agendar citas
5. Gestionar las citas desde el panel de administración

## Soporte

Si encuentras problemas durante la instalación, verifica:
1. Que XAMPP esté correctamente instalado
2. Que Apache y MySQL estén corriendo
3. Que la base de datos se haya importado correctamente
4. Los logs de error de Apache

Para más ayuda, consulta el archivo README.md
