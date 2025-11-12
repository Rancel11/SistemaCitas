<?php
require_once '../config/session.php';
require_once '../config/database.php';
requireAdminLogin();

$database = new Database();
$db = $database->getConnection();
$tenantId = getTenantId();

// Obtener todas las citas
$query = "SELECT a.*, s.ServiceName, s.Price, c.FirstName, c.LastName, c.Email, c.Phone, ast.StatusName
          FROM Appointments a
          INNER JOIN Services s ON a.ServiceId = s.ServiceId
          INNER JOIN Clients c ON a.ClientId = c.ClientId
          INNER JOIN AppointmentStatuses ast ON a.StatusId = ast.StatusId
          WHERE a.TenantId = :tenant_id
          ORDER BY a.AppointmentDate DESC, a.StartTime DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':tenant_id', $tenantId);
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Citas - Panel Administrador</title>
    <!-- Fixed CSS path to be relative -->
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
                    <!-- Fixed all navigation paths to be relative -->
                    <a href="dashboard.php">Dashboard</a>
                    <a href="appointments.php" class="active">Citas</a>
                    <a href="services.php">Servicios</a>
                    <a href="categories.php">Categorías</a>
                    <a href="logout.php" class="btn-secondary">Cerrar Sesión</a>
                </nav>
            </div>
        </div>
    </header>

    <div class="container admin-container">
        <h2>Gestión de Citas</h2>

        <div class="section">
            <?php if (count($appointments) > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Cliente</th>
                                <th>Servicio</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Precio</th>
                                <th>Contacto</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appointment): ?>
                            <tr>
                                <td><?php echo $appointment['AppointmentId']; ?></td>
                                <td><?php echo htmlspecialchars($appointment['FirstName'] . ' ' . $appointment['LastName']); ?></td>
                                <td><?php echo htmlspecialchars($appointment['ServiceName']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($appointment['AppointmentDate'])); ?></td>
                                <td><?php echo date('H:i', strtotime($appointment['StartTime'])); ?> - <?php echo date('H:i', strtotime($appointment['EndTime'])); ?></td>
                                <td>$<?php echo number_format($appointment['Price'], 2); ?></td>
                                <td>
                                    📧 <?php echo htmlspecialchars($appointment['Email']); ?><br>
                                    📞 <?php echo htmlspecialchars($appointment['Phone']); ?>
                                </td>
                                <td>
                                    <span class="status status-<?php echo strtolower($appointment['StatusName']); ?>">
                                        <?php echo htmlspecialchars($appointment['StatusName']); ?>
                                    </span>
                                </td>
                                <td>
                                    <!-- Fixed link to be relative -->
                                    <a href="appointment-detail.php?id=<?php echo $appointment['AppointmentId']; ?>" class="btn-small">Gestionar</a>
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
