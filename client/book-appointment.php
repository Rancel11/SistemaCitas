<?php
require_once '../config/session.php';
require_once '../config/database.php';
requireClientLogin();

$database = new Database();
$db = $database->getConnection();
$clientId = getClientId();

$error = '';
$success = '';
$selectedTenant = isset($_GET['tenant']) ? (int)$_GET['tenant'] : null;

// Obtener tenants
$query = "SELECT * FROM Tenants WHERE IsActive = 1";
$stmt = $db->prepare($query);
$stmt->execute();
$tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Si hay un tenant seleccionado, obtener sus servicios
$services = [];
if ($selectedTenant) {
    $query = "SELECT s.*, sc.CategoryName 
              FROM Services s 
              INNER JOIN ServiceCategories sc ON s.CategoryId = sc.CategoryId 
              WHERE s.TenantId = :tenant_id AND s.IsActive = 1
              ORDER BY sc.CategoryName, s.ServiceName";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':tenant_id', $selectedTenant);
    $stmt->execute();
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenantId = (int)$_POST['tenant_id'];
    $serviceId = (int)$_POST['service_id'];
    $appointmentDate = $_POST['appointment_date'];
    $startTime = $_POST['start_time'];
    $notes = trim($_POST['notes']);
    
    // Obtener duración del servicio
    $query = "SELECT DurationMinutes FROM Services WHERE ServiceId = :service_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':service_id', $serviceId);
    $stmt->execute();
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($service) {
        $duration = $service['DurationMinutes'];
        $endTime = date('H:i:s', strtotime($startTime) + ($duration * 60));
        
        // Insertar la cita (Estado 1 = Pendiente)
        $query = "INSERT INTO Appointments (TenantId, ClientId, ServiceId, StatusId, AppointmentDate, StartTime, EndTime, Notes) 
                  VALUES (:tenant_id, :client_id, :service_id, 1, :appointment_date, :start_time, :end_time, :notes)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':tenant_id', $tenantId);
        $stmt->bindParam(':client_id', $clientId);
        $stmt->bindParam(':service_id', $serviceId);
        $stmt->bindParam(':appointment_date', $appointmentDate);
        $stmt->bindParam(':start_time', $startTime);
        $stmt->bindParam(':end_time', $endTime);
        $stmt->bindParam(':notes', $notes);
        
        if ($stmt->execute()) {
            $success = 'Cita agendada exitosamente. El proveedor confirmará tu cita pronto.';
            header("refresh:2;url=dashboard.php");
        } else {
            $error = 'Error al agendar la cita. Por favor, intenta nuevamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendar Cita - Sistema de Citas</title>
    <!-- Fixed CSS path to go up one level -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1>Agendar Cita</h1>
                </div>
                <nav class="nav">
                    <!-- Fixed navigation paths -->
                    <a href="dashboard.php">Volver</a>
                    <a href="logout.php" class="btn-secondary">Cerrar Sesión</a>
                </nav>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="booking-container">
            <h2>Agenda tu Cita</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="book-appointment.php" id="bookingForm">
                <div class="form-group">
                    <label for="tenant_id">Selecciona el Proveedor:</label>
                    <select id="tenant_id" name="tenant_id" required onchange="window.location.href='book-appointment.php?tenant=' + this.value">
                        <option value="">-- Selecciona un proveedor --</option>
                        <?php foreach ($tenants as $tenant): ?>
                            <option value="<?php echo $tenant['TenantId']; ?>" <?php echo $selectedTenant == $tenant['TenantId'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($tenant['BusinessName']); ?> - <?php echo htmlspecialchars($tenant['BusinessType']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <?php if ($selectedTenant && count($services) > 0): ?>
                    <div class="form-group">
                        <label for="service_id">Selecciona el Servicio:</label>
                        <select id="service_id" name="service_id" required>
                            <option value="">-- Selecciona un servicio --</option>
                            <?php 
                            $currentCategory = '';
                            foreach ($services as $service): 
                                if ($currentCategory != $service['CategoryName']) {
                                    if ($currentCategory != '') echo '</optgroup>';
                                    echo '<optgroup label="' . htmlspecialchars($service['CategoryName']) . '">';
                                    $currentCategory = $service['CategoryName'];
                                }
                            ?>
                                <option value="<?php echo $service['ServiceId']; ?>">
                                    <?php echo htmlspecialchars($service['ServiceName']); ?> - 
                                    $<?php echo number_format($service['Price'], 2); ?> 
                                    (<?php echo $service['DurationMinutes']; ?> min)
                                </option>
                            <?php 
                            endforeach; 
                            if ($currentCategory != '') echo '</optgroup>';
                            ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="appointment_date">Fecha:</label>
                        <input type="date" id="appointment_date" name="appointment_date" 
                               min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="start_time">Hora:</label>
                        <input type="time" id="start_time" name="start_time" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notas (opcional):</label>
                        <textarea id="notes" name="notes" rows="3"></textarea>
                    </div>
                    
                    <button type="submit" class="btn-primary btn-block">Confirmar Cita</button>
                <?php elseif ($selectedTenant): ?>
                    <p class="no-data">Este proveedor no tiene servicios disponibles en este momento.</p>
                <?php endif; ?>
            </form>
        </div>
    </div>
</body>
</html>
