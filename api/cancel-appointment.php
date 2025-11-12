<?php
session_start();
require_once '../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['client_id']) || !isset($_POST['appointment_id'])) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

$appointmentId = $_POST['appointment_id'];
$clientId = $_SESSION['client_id'];

$database = new Database();
$db = $database->getConnection();

// Verificar que la cita pertenece al cliente
$query = "SELECT AppointmentId FROM Appointments 
          WHERE AppointmentId = :appointment_id AND ClientId = :client_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':appointment_id', $appointmentId);
$stmt->bindParam(':client_id', $clientId);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    echo json_encode(['success' => false, 'message' => 'Cita no encontrada']);
    exit;
}

// Cancelar la cita (StatusId = 4)
$query = "UPDATE Appointments SET StatusId = 4 WHERE AppointmentId = :appointment_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':appointment_id', $appointmentId);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Cita cancelada exitosamente']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al cancelar la cita']);
}
?>
