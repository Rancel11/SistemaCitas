<?php
require_once '../config/session.php';
require_once '../config/database.php';
requireAdminLogin();

$database = new Database();
$db = $database->getConnection();
$tenantId = getTenantId();

// Obtener estadísticas
$query = "SELECT COUNT(*) as total FROM Appointments WHERE TenantId = :tenant_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':tenant_id', $tenantId);
$stmt->execute();
$totalAppointments = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$query = "SELECT COUNT(*) as total FROM Appointments WHERE TenantId = :tenant_id AND StatusId = 1";
$stmt = $db->prepare($query);
$stmt->bindParam(':tenant_id', $tenantId);
$stmt->execute();
$pendingAppointments = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$query = "SELECT COUNT(*) as total FROM Services WHERE TenantId = :tenant_id AND IsActive = 1";
$stmt = $db->prepare($query);
$stmt->bindParam(':tenant_id', $tenantId);
$stmt->execute();
$totalServices = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Obtener citas recientes
$query = "SELECT a.*, s.ServiceName, c.FirstName, c.LastName, c.Email, c.Phone, ast.StatusName
          FROM Appointments a
          INNER JOIN Services s ON a.ServiceId = s.ServiceId
          INNER JOIN Clients c ON a.ClientId = c.ClientId
          INNER JOIN AppointmentStatuses ast ON a.StatusId = ast.StatusId
          WHERE a.TenantId = :tenant_id
          ORDER BY a.AppointmentDate DESC, a.StartTime DESC
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->bindParam(':tenant_id', $tenantId);
$stmt->execute();
$recentAppointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrador - <?php echo htmlspecialchars($_SESSION['business_name']); ?></title>
    <!-- Fixed CSS path to go up one level -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="header admin-header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1>🏢 <?php echo htmlspecialchars($_SESSION['business_name']); ?></h1>
                </div>
                <nav class="nav">
                    <!-- Fixed navigation paths -->
                    <a href="dashboard.php">Dashboard</a>
                    <a href="appointments.php">Citas</a>
                    <a href="services.php">Servicios</a>
                    <a href="categories.php">Categorías</a>
                    <span class="admin-name">👤 <?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                    <a href="logout.php" class="btn-secondary">Cerrar Sesión</a>
                </nav>
            </div>
        </div>
    </header>

    <div class="container admin-container">
        <h2>Panel de Control</h2>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-content">
                    <h3><?php echo $totalAppointments; ?></h3>
                    <p>Total Citas</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-content">
                    <h3><?php echo $pendingAppointments; ?></h3>
                    <p>Citas Pendientes</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">✂️</div>
                <div class="stat-content">
                    <h3><?php echo $totalServices; ?></h3>
                    <p>Servicios Activos</p>
                </div>
            </div>
        </div>

        <div class="section">
            <div class="section-header">
                <h3>Citas Recientes</h3>
                <a href="appointments.php" class="btn-primary">Ver Todas</a>
            </div>
            
            <?php if (count($recentAppointments) > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Servicio</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Contacto</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentAppointments as $appointment): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($appointment['FirstName'] . ' ' . $appointment['LastName']); ?></td>
                                <td><?php echo htmlspecialchars($appointment['ServiceName']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($appointment['AppointmentDate'])); ?></td>
                                <td><?php echo date('H:i', strtotime($appointment['StartTime'])); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($appointment['Email']); ?><br>
                                    <?php echo htmlspecialchars($appointment['Phone']); ?>
                                </td>
                                <td>
                                    <span class="status status-<?php echo strtolower($appointment['StatusName']); ?>">
                                        <?php echo htmlspecialchars($appointment['StatusName']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="/admin/appointment-detail.php?id=<?php echo $appointment['AppointmentId']; ?>" class="btn-small">Ver</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="no-data">No hay citas registradas.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
