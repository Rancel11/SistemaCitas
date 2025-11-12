<?php
require_once '../config/session.php';
require_once '../config/database.php';
requireAdminLogin();

$database = new Database();
$db = $database->getConnection();
$tenantId = getTenantId();

$error = '';
$success = '';

// Agregar nuevo servicio
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_service'])) {
    $categoryId = (int)$_POST['category_id'];
    $serviceName = trim($_POST['service_name']);
    $description = trim($_POST['description']);
    $duration = (int)$_POST['duration'];
    $price = (float)$_POST['price'];
    
    $query = "INSERT INTO Services (TenantId, CategoryId, ServiceName, Description, DurationMinutes, Price, IsActive) 
              VALUES (:tenant_id, :category_id, :service_name, :description, :duration, :price, 1)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':tenant_id', $tenantId);
    $stmt->bindParam(':category_id', $categoryId);
    $stmt->bindParam(':service_name', $serviceName);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':duration', $duration);
    $stmt->bindParam(':price', $price);
    
    if ($stmt->execute()) {
        $success = 'Servicio agregado exitosamente.';
    } else {
        $error = 'Error al agregar el servicio.';
    }
}

// Eliminar servicio
if (isset($_GET['delete'])) {
    $serviceId = (int)$_GET['delete'];
    $query = "DELETE FROM Services WHERE ServiceId = :service_id AND TenantId = :tenant_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':service_id', $serviceId);
    $stmt->bindParam(':tenant_id', $tenantId);
    
    if ($stmt->execute()) {
        $success = 'Servicio eliminado exitosamente.';
    } else {
        $error = 'Error al eliminar el servicio.';
    }
}

// Obtener categorías
$query = "SELECT * FROM ServiceCategories WHERE TenantId = :tenant_id AND IsActive = 1 ORDER BY CategoryName";
$stmt = $db->prepare($query);
$stmt->bindParam(':tenant_id', $tenantId);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener servicios
$query = "SELECT s.*, sc.CategoryName 
          FROM Services s 
          INNER JOIN ServiceCategories sc ON s.CategoryId = sc.CategoryId 
          WHERE s.TenantId = :tenant_id
          ORDER BY sc.CategoryName, s.ServiceName";
$stmt = $db->prepare($query);
$stmt->bindParam(':tenant_id', $tenantId);
$stmt->execute();
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Servicios - Panel Administrador</title>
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
                    <a href="dashboard.php">Dashboard</a>
                    <a href="appointments.php">Citas</a>
                    <a href="services.php" class="active">Servicios</a>
                    <a href="categories.php">Categorías</a>
                    <a href="logout.php" class="btn-secondary">Cerrar Sesión</a>
                </nav>
            </div>
        </div>
    </header>

    <div class="container admin-container">
        <h2>Gestión de Servicios</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="section">
            <h3>Agregar Nuevo Servicio</h3>
            <form method="POST" action="services.php" class="admin-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="category_id">Categoría:</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">-- Selecciona una categoría --</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['CategoryId']; ?>">
                                    <?php echo htmlspecialchars($category['CategoryName']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="service_name">Nombre del Servicio:</label>
                        <input type="text" id="service_name" name="service_name" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Descripción:</label>
                    <textarea id="description" name="description" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="duration">Duración (minutos):</label>
                        <input type="number" id="duration" name="duration" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="price">Precio:</label>
                        <input type="number" id="price" name="price" min="0" step="0.01" required>
                    </div>
                </div>
                
                <button type="submit" name="add_service" class="btn-primary">Agregar Servicio</button>
            </form>
        </div>

        <div class="section">
            <h3>Servicios Existentes</h3>
            <?php if (count($services) > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Categoría</th>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Duración</th>
                                <th>Precio</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($services as $service): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($service['CategoryName']); ?></td>
                                <td><?php echo htmlspecialchars($service['ServiceName']); ?></td>
                                <td><?php echo htmlspecialchars($service['Description']); ?></td>
                                <td><?php echo $service['DurationMinutes']; ?> min</td>
                                <td>$<?php echo number_format($service['Price'], 2); ?></td>
                                <td>
                                    <span class="badge <?php echo $service['IsActive'] ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo $service['IsActive'] ? 'Activo' : 'Inactivo'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="services.php?delete=<?php echo $service['ServiceId']; ?>" 
                                       class="btn-small btn-danger"
                                       onclick="return confirm('¿Estás seguro de eliminar este servicio?')">Eliminar</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="no-data">No hay servicios registrados. Agrega tu primer servicio arriba.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
