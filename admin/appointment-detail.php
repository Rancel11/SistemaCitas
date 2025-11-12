<?php
require_once '../config/session.php';
require_once '../config/database.php';
requireAdminLogin();

$database = new Database();
$db = $database->getConnection();
$tenantId = getTenantId();
$appointmentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$success = '';
$error = '';

// Actualizar estado de cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $newStatus = (int)$_POST['status_id'];
    $adminId = getAdminId();
    
    $query = "UPDATE Appointments SET StatusId = :status_id, ConfirmedBy = :admin_id, ConfirmedAt = NOW(), UpdatedAt = NOW() 
              WHERE AppointmentId = :appointment_id AND TenantId = :tenant_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':status_id', $newStatus);
    $stmt->bindParam(':admin_id', $adminId);
    $stmt->bindParam(':appointment_id', $appointmentId);
    $stmt->bindParam(':tenant_id', $tenantId);
    
    if ($stmt->execute()) {
        $success = 'Estado actualizado exitosamente.';
    } else {
        $error = 'Error al actualizar el estado.';
    }
}

// Obtener detalles de la cita
$query = "SELECT a.*, s.ServiceName, s.Price, s.DurationMinutes, c.FirstName, c.LastName, c.Email, c.Phone, ast.StatusName, ast.StatusId
          FROM Appointments a
          INNER JOIN Services s ON a.ServiceId = s.ServiceId
          INNER JOIN Clients c ON a.ClientId = c.ClientId
          INNER JOIN AppointmentStatuses ast ON a.StatusId = ast.StatusId
          WHERE a.AppointmentId = :appointment_id AND a.TenantId = :tenant_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':appointment_id', $appointmentId);
$stmt->bindParam(':tenant_id', $tenantId);
$stmt->execute();
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    header("Location: /admin/appointments.php");
    exit();
}

// Obtener todos los estados
$query = "SELECT * FROM AppointmentStatuses ORDER BY StatusId";
$stmt = $db->prepare($query);
$stmt->execute();
$statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Cita - Panel Administrador</title>
    <!-- Fixed CSS path -->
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
                    <a href="appointments.php">Volver a Citas</a>
                    <a href="logout.php" class="btn-secondary">Cerrar Sesión</a>
                </nav>
            </div>
        </div>
    </header>

    <div class="container admin-container">
        <h2>Detalle de Cita #<?php echo $appointment['AppointmentId']; ?></h2>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="detail-grid">
            <div class="detail-card">
                <h3>Información del Cliente</h3>
                <p><strong>Nombre:</strong> <?php echo htmlspecialchars($appointment['FirstName'] . ' ' . $appointment['LastName']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($appointment['Email']); ?></p>
                <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($appointment['Phone']); ?></p>
            </div>

            <div class="detail-card">
                <h3>Información del Servicio</h3>
                <p><strong>Servicio:</strong> <?php echo htmlspecialchars($appointment['ServiceName']); ?></p>
                <p><strong>Duración:</strong> <?php echo $appointment['DurationMinutes']; ?> minutos</p>
                <p><strong>Precio:</strong> $<?php echo number_format($appointment['Price'], 2); ?></p>
            </div>

            <div class="detail-card">
                <h3>Información de la Cita</h3>
                <p><strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($appointment['AppointmentDate'])); ?></p>
                <p><strong>Hora Inicio:</strong> <?php echo date('H:i', strtotime($appointment['StartTime'])); ?></p>
                <p><strong>Hora Fin:</strong> <?php echo date('H:i', strtotime($appointment['EndTime'])); ?></p>
                <p><strong>Creada:</strong> <?php echo date('d/m/Y H:i', strtotime($appointment['CreatedAt'])); ?></p>
            </div>

            <div class="detail-card">
                <h3>Estado Actual</h3>
                <p>
                    <span class="status status-<?php echo strtolower($appointment['StatusName']); ?>">
                        <?php echo htmlspecialchars($appointment['StatusName']); ?>
                    </span>
                </p>
                
                <?php if ($appointment['Notes']): ?>
                    <p><strong>Notas:</strong><br><?php echo nl2br(htmlspecialchars($appointment['Notes'])); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="section">
            <h3>Actualizar Estado</h3>
            <form method="POST" action="appointment-detail.php?id=<?php echo $appointmentId; ?>" class="admin-form">
                <div class="form-group">
                    <label for="status_id">Nuevo Estado:</label>
                    <select id="status_id" name="status_id" required>
                        <?php foreach ($statuses as $status): ?>
                            <option value="<?php echo $status['StatusId']; ?>" 
                                    <?php echo $status['StatusId'] == $appointment['StatusId'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($status['StatusName']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" name="update_status" class="btn-primary">Actualizar Estado</button>
            </form>
        </div>
    </div>
</body>
</html>
