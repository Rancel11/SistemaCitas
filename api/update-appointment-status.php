<?php
session_start();
require_once '../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id']) || !isset($_POST['appointment_id']) || !isset($_POST['status_id'])) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

$appointmentId = $_POST['appointment_id'];
$statusId = $_POST['status_id'];
$tenantId = $_SESSION['tenant_id'];

$database = new Database();
$db = $database->getConnection();

// Verificar que la cita pertenece al tenant del admin
$query = "SELECT AppointmentId FROM Appointments 
          WHERE AppointmentId = :appointment_id AND TenantId = :tenant_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':appointment_id', $appointmentId);
$stmt->bindParam(':tenant_id', $tenantId);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    echo json_encode(['success' => false, 'message' => 'Cita no encontrada']);
    exit;
}

// Actualizar estado
$query = "UPDATE Appointments SET StatusId = :status_id WHERE AppointmentId = :appointment_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':status_id', $statusId);
$stmt->bindParam(':appointment_id', $appointmentId);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Estado actualizado exitosamente']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al actualizar el estado']);
}
?>
