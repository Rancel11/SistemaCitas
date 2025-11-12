<?php
require_once '../config/session.php';
require_once '../config/database.php';
requireClientLogin();

$database = new Database();
$db = $database->getConnection();
$clientId = getClientId();

// Obtener información del cliente
$query = "SELECT * FROM Clients WHERE ClientId = :client_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':client_id', $clientId);
$stmt->execute();
$client = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener citas del cliente
$query = "SELECT a.*, s.ServiceName, s.Price, t.BusinessName, ast.StatusName, ast.StatusId
          FROM Appointments a
          INNER JOIN Services s ON a.ServiceId = s.ServiceId
          INNER JOIN Tenants t ON a.TenantId = t.TenantId
          INNER JOIN AppointmentStatuses ast ON a.StatusId = ast.StatusId
          WHERE a.ClientId = :client_id
          ORDER BY a.AppointmentDate DESC, a.StartTime DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':client_id', $clientId);
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener todos los tenants activos
$query = "SELECT * FROM Tenants WHERE IsActive = 1";
$stmt = $db->prepare($query);
$stmt->execute();
$tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Cuenta - Sistema de Citas</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1>Mi Cuenta</h1>
                </div>
                <nav class="nav">
                    <a href="../index.php">Inicio</a>
                    <a href="dashboard.php">Mis Citas</a>
                    <a href="book-appointment.php" class="btn-primary">Nueva Cita</a>
                    <a href="logout.php" class="btn-secondary">Cerrar Sesión</a>
                </nav>
            </div>
        </div>
    </header>

    <div class="container dashboard-container">
        <div class="welcome-section">
            <h2>Bienvenido, <?php echo htmlspecialchars($client['FirstName']); ?>!</h2>
            <p>Email: <?php echo htmlspecialchars($client['Email']); ?></p>
            <?php if ($client['Phone']): ?>
                <p>Teléfono: <?php echo htmlspecialchars($client['Phone']); ?></p>
            <?php endif; ?>
        </div>

        <div class="action-buttons">
            <a href="book-appointment.php" class="btn-large btn-primary">📅 Agendar Nueva Cita</a>
        </div>

        <div class="section">
            <h3>Proveedores Disponibles</h3>
            <div class="providers-grid">
                <?php foreach ($tenants as $tenant): ?>
                <div class="provider-card">
                    <h4><?php echo htmlspecialchars($tenant['BusinessName']); ?></h4>
                    <p><?php echo htmlspecialchars($tenant['BusinessType']); ?></p>
                    <p>📍 <?php echo htmlspecialchars($tenant['City']); ?></p>
                    <a href="book-appointment.php?tenant=<?php echo $tenant['TenantId']; ?>" class="btn-primary">Ver Servicios</a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="section">
            <h3>Mis Citas</h3>
            <?php if (count($appointments) > 0): ?>
                <div class="appointments-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Proveedor</th>
                                <th>Servicio</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Precio</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appointment): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($appointment['BusinessName']); ?></td>
                                <td><?php echo htmlspecialchars($appointment['ServiceName']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($appointment['AppointmentDate'])); ?></td>
                                <td><?php echo date('H:i', strtotime($appointment['StartTime'])); ?></td>
                                <td>$<?php echo number_format($appointment['Price'], 2); ?></td>
                                <td>
                                    <span class="status status-<?php echo strtolower($appointment['StatusName']); ?>">
                                        <?php echo htmlspecialchars($appointment['StatusName']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($appointment['StatusId'] == 1 || $appointment['StatusId'] == 2): ?>
                                        <a href="cancel-appointment.php?id=<?php echo $appointment['AppointmentId']; ?>" 
                                           class="btn-small btn-danger"
                                           onclick="return confirm('¿Estás seguro de cancelar esta cita?')">Cancelar</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="no-data">No tienes citas programadas. <a href="book-appointment.php">¡Agenda tu primera cita!</a></p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
