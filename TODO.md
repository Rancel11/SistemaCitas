# Lista de Tareas Pendientes - Sistema de Gestión de Citas

## Estado Actual del Proyecto

✅ **COMPLETADO:**
- Base de datos MySQL con esquema completo
- Sistema multi-tenant (múltiples negocios)
- Registro y autenticación de clientes
- Login de administradores
- Panel de cliente con dashboard
- Sistema de reserva de citas
- Panel de administrador con workspace independiente
- Gestión de servicios por administrador
- Gestión de categorías
- Gestión de citas (ver, confirmar, cancelar)
- Todas las rutas corregidas para funcionar dentro de /SistemaCitas/
- Archivos .htaccess y configuración
- CSS completo con estilos responsivos
- Guías de instalación y documentación

## Funcionalidades Adicionales Recomendadas

### Prioridad Alta (Esenciales)

1. **Sistema de Notificaciones por Email**
   - [ ] Enviar email al registrarse
   - [ ] Enviar email al agendar cita
   - [ ] Enviar email cuando admin confirma cita
   - [ ] Enviar email de recordatorio 24h antes de la cita
   - [ ] Usar PHPMailer o similar

2. **Validación de Horarios**
   - [ ] Verificar disponibilidad real antes de agendar
   - [ ] Bloquear horarios ya ocupados
   - [ ] Mostrar solo horarios disponibles en el formulario
   - [ ] Implementar el API endpoint ya creado: `api/get-available-times.php`

3. **Gestión de Perfil**
   - [ ] Permitir que clientes editen su información
   - [ ] Permitir que clientes cambien su contraseña
   - [ ] Permitir que admins editen información del negocio
   - [ ] Subir logo del negocio

4. **Seguridad Mejorada**
   - [ ] Implementar CSRF tokens en formularios
   - [ ] Agregar captcha en registro
   - [ ] Límite de intentos de login
   - [ ] Logs de actividad de administradores

### Prioridad Media (Importantes)

5. **Reportes y Estadísticas**
   - [ ] Dashboard con gráficos (usar Chart.js)
   - [ ] Reporte de citas por período
   - [ ] Reporte de ingresos
   - [ ] Servicios más solicitados
   - [ ] Exportar reportes a PDF o Excel

6. **Sistema de Calificaciones**
   - [ ] Permitir que clientes califiquen servicios
   - [ ] Mostrar calificaciones promedio
   - [ ] Comentarios de clientes
   - [ ] Moderar comentarios desde admin

7. **Horarios Personalizados por Día**
   - [ ] Tabla de horarios específicos por día
   - [ ] Días de descanso/feriados
   - [ ] Horarios especiales por servicio
   - [ ] Bloquear fechas específicas

8. **Pagos en Línea**
   - [ ] Integración con Stripe o PayPal
   - [ ] Requerir pago al agendar (opcional)
   - [ ] Historial de pagos
   - [ ] Facturas automáticas

### Prioridad Baja (Mejoras)

9. **Interfaz Mejorada**
   - [ ] Calendario visual para seleccionar fechas
   - [ ] Vista de calendario mensual para admin
   - [ ] Arrastrar y soltar citas
   - [ ] Modo oscuro

10. **Funciones Avanzadas**
    - [ ] Múltiples empleados por negocio
    - [ ] Asignar citas a empleados específicos
    - [ ] Sistema de turnos
    - [ ] Lista de espera

11. **Notificaciones Push**
    - [ ] Notificaciones en tiempo real
    - [ ] Usar WebSockets o Firebase
    - [ ] Notificaciones de navegador

12. **App Móvil**
    - [ ] Versión PWA (Progressive Web App)
    - [ ] Agregar manifest.json
    - [ ] Service workers para offline

13. **Integraciones**
    - [ ] Google Calendar sync
    - [ ] WhatsApp Business API
    - [ ] SMS recordatorios (Twilio)
    - [ ] Facebook/Instagram booking

14. **Multiidioma**
    - [ ] Sistema de traducción
    - [ ] Español/Inglés
    - [ ] Detección automática de idioma

## Bugs Conocidos

- [ ] Ninguno reportado actualmente

## Tareas de Mantenimiento

- [ ] Implementar sistema de backup automático de BD
- [ ] Agregar logs de errores
- [ ] Implementar rate limiting en API endpoints
- [ ] Optimizar consultas SQL con índices
- [ ] Agregar tests unitarios

## Notas de Desarrollo

### Para Implementar Emails:
1. Instalar PHPMailer: `composer require phpmailer/phpmailer`
2. Configurar SMTP en nuevo archivo `config/email.php`
3. Crear templates de email en carpeta `templates/email/`

### Para Implementar Pagos:
1. Crear cuenta en Stripe: https://stripe.com
2. Obtener API keys
3. Agregar a variables de entorno
4. Crear tabla `Payments` en BD

### Para Mejorar Seguridad:
1. Mover credenciales a archivo `.env`
2. No commitear `.env` al repositorio
3. Usar variables de entorno en producción

## Próxima Versión (v2.0)

**Características planeadas:**
- Sistema de notificaciones por email
- Validación de horarios en tiempo real
- Reportes con gráficos
- Sistema de calificaciones
- Pagos en línea

**Fecha estimada:** Por determinar

---

**Última actualización:** $(date)
**Versión actual:** 1.0.0
