<?php
require_once '../config/session.php';
require_once '../config/database.php';
requireClientLogin();

$database = new Database();
$db = $database->getConnection();
$clientId = getClientId();
$appointmentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($appointmentId > 0) {
    // Verificar que la cita pertenezca al cliente
    $query = "SELECT * FROM Appointments WHERE AppointmentId = :appointment_id AND ClientId = :client_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':appointment_id', $appointmentId);
    $stmt->bindParam(':client_id', $clientId);
    $stmt->execute();
    
    if ($stmt->rowCount() === 1) {
        // Actualizar el estado a cancelada (StatusId = 4 es Cancelled)
        $query = "UPDATE Appointments SET StatusId = 4, CancellationReason = 'Cancelada por el cliente', UpdatedAt = NOW() 
                  WHERE AppointmentId = :appointment_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':appointment_id', $appointmentId);
        $stmt->execute();
    }
}

header("Location: dashboard.php");
exit();
?>
