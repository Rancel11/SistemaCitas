# Sistema de Gestión de Citas - PHP & MySQL

Sistema completo de gestión de citas para XAMPP con múltiples proveedores de servicios.

## 🚀 Características

- **Vista Pública**: Página principal con información del negocio y servicios
- **Registro y Login de Clientes**: Sistema completo de autenticación
- **Reserva de Citas**: Los clientes pueden agendar citas a diferentes servicios
- **Panel de Cliente**: Ver y gestionar citas personales
- **Panel de Administrador**: Cada proveedor tiene su workspace independiente
- **Gestión de Servicios**: Los administradores pueden agregar/editar servicios
- **Gestión de Categorías**: Organización de servicios por categorías
- **Gestión de Citas**: Confirmar, cancelar y actualizar estados de citas

## 📋 Requisitos

- XAMPP (Apache + MySQL + PHP 7.4+)
- Navegador web moderno

## 🔧 Instalación

1. **Instalar XAMPP**
   - Descarga XAMPP desde https://www.apachefriends.org/
   - Instala y ejecuta XAMPP Control Panel

2. **Copiar archivos**
   - Copia toda la carpeta del proyecto a `C:\xampp\htdocs\sistema-citas\`

3. **Crear la base de datos**
   - Abre phpMyAdmin: http://localhost/phpmyadmin
   - Crea una nueva base de datos llamada `SistemaGestionCitas`
   - Importa el archivo `database/schema.sql` o ejecuta el script SQL

4. **Configurar la conexión**
   - Abre `config/database.php`
   - Verifica que los datos de conexión sean correctos:
     \`\`\`php
     private $host = "localhost";
     private $db_name = "SistemaGestionCitas";
     private $username = "root";
     private $password = "";
     \`\`\`

5. **Iniciar servicios**
   - Desde XAMPP Control Panel, inicia Apache y MySQL

6. **Acceder a la aplicación**
   - Abre tu navegador y ve a: http://localhost/sistema-citas/

## 👥 Usuarios de Prueba

### Cliente
- **Email**: cliente@example.com
- **Contraseña**: Cliente123!

### Administrador (Barbería El Elegante)
- **Email**: admin@elegante.com
- **Contraseña**: Admin123!

## 📁 Estructura del Proyecto

\`\`\`
sistema-citas/
├── config/
│   ├── database.php       # Configuración de BD
│   └── session.php        # Manejo de sesiones
├── database/
│   └── schema.sql         # Script SQL
├── assets/
│   └── css/
│       └── style.css      # Estilos CSS
├── client/
│   ├── dashboard.php      # Panel del cliente
│   ├── book-appointment.php  # Reservar cita
│   ├── cancel-appointment.php # Cancelar cita
│   └── logout.php         # Cerrar sesión
├── admin/
│   ├── login.php          # Login administrador
│   ├── dashboard.php      # Panel administrador
│   ├── appointments.php   # Gestión de citas
│   ├── appointment-detail.php # Detalle de cita
│   ├── services.php       # Gestión de servicios
│   ├── categories.php     # Gestión de categorías
│   └── logout.php         # Cerrar sesión
├── index.php              # Página principal
├── register.php           # Registro de clientes
├── login.php              # Login de clientes
└── README.md              # Este archivo
\`\`\`

## 🎯 Flujo de Uso

### Para Clientes:
1. Visitar la página principal
2. Registrarse o iniciar sesión
3. Ver proveedores y servicios disponibles
4. Seleccionar servicio, fecha y hora
5. Confirmar la cita
6. Gestionar citas desde el dashboard

### Para Administradores:
1. Acceder desde /admin/login.php
2. Ver dashboard con estadísticas
3. Gestionar categorías de servicios
4. Agregar/editar servicios propios
5. Ver y gestionar citas de clientes
6. Actualizar estados de citas (Pendiente → Confirmada → Completada)

## 🔐 Seguridad

- Contraseñas hasheadas con password_hash() de PHP
- Validación de sesiones
- Protección contra inyección SQL con PDO
- Verificación de permisos por tenant

## 📝 Notas

- La contraseña predeterminada para usuarios de prueba es: `Cliente123!` y `Admin123!`
- Cada administrador solo puede gestionar sus propios servicios y citas
- Los clientes pueden ver todos los proveedores disponibles
- El sistema soporta múltiples negocios (multi-tenant)

## 🆘 Solución de Problemas

**Error de conexión a la base de datos:**
- Verifica que MySQL esté corriendo en XAMPP
- Revisa las credenciales en `config/database.php`

**Página en blanco:**
- Verifica que Apache esté corriendo
- Revisa los logs de error de PHP en XAMPP

**Error 404:**
- Verifica que los archivos estén en `C:\xampp\htdocs\sistema-citas\`
- Accede con la URL correcta: http://localhost/sistema-citas/
