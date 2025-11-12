<?php
require_once '../config/database.php';
require_once '../config/constants.php';
header('Content-Type: application/json');

if (!isset($_GET['service_id']) || !isset($_GET['date'])) {
    echo json_encode(['error' => 'Parámetros faltantes']);
    exit;
}

$serviceId = $_GET['service_id'];
$date = $_GET['date'];

$database = new Database();
$db = $database->getConnection();

// Obtener duración del servicio
$query = "SELECT DurationMinutes FROM Services WHERE ServiceId = :service_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':service_id', $serviceId);
$stmt->execute();
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    echo json_encode(['error' => 'Servicio no encontrado']);
    exit;
}

$duration = $service['DurationMinutes'];

// Obtener citas existentes para esa fecha
$query = "SELECT StartTime, EndTime FROM Appointments 
          WHERE ServiceId = :service_id 
          AND AppointmentDate = :date 
          AND StatusId NOT IN (4)"; // Excluir canceladas
$stmt = $db->prepare($query);
$stmt->bindParam(':service_id', $serviceId);
$stmt->bindParam(':date', $date);
$stmt->execute();
$bookedSlots = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Generar slots disponibles
$availableTimes = [];
$start = strtotime(BUSINESS_HOURS_START);
$end = strtotime(BUSINESS_HOURS_END);
$slotDuration = APPOINTMENT_SLOT_MINUTES * 60; // Convertir a segundos

while ($start < $end) {
    $timeSlot = date('H:i:s', $start);
    $slotEnd = date('H:i:s', $start + ($duration * 60));
    
    // Verificar si el slot está disponible
    $isAvailable = true;
    foreach ($bookedSlots as $booked) {
        if ($timeSlot < $booked['EndTime'] && $slotEnd > $booked['StartTime']) {
            $isAvailable = false;
            break;
        }
    }
    
    if ($isAvailable) {
        $availableTimes[] = [
            'time' => $timeSlot,
            'display' => date('h:i A', $start)
        ];
    }
    
    $start += $slotDuration;
}

echo json_encode([
    'success' => true,
    'times' => $availableTimes
]);
?>
