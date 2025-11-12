<?php
require_once '../config/session.php';
require_once '../config/database.php';
requireAdminLogin();

$database = new Database();
$db = $database->getConnection();
$tenantId = getTenantId();

$error = '';
$success = '';

// Agregar nueva categoría
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $categoryName = trim($_POST['category_name']);
    $description = trim($_POST['description']);
    
    $query = "INSERT INTO ServiceCategories (TenantId, CategoryName, Description, IsActive) 
              VALUES (:tenant_id, :category_name, :description, 1)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':tenant_id', $tenantId);
    $stmt->bindParam(':category_name', $categoryName);
    $stmt->bindParam(':description', $description);
    
    if ($stmt->execute()) {
        $success = 'Categoría agregada exitosamente.';
    } else {
        $error = 'Error al agregar la categoría.';
    }
}

// Obtener categorías
$query = "SELECT * FROM ServiceCategories WHERE TenantId = :tenant_id ORDER BY CategoryName";
$stmt = $db->prepare($query);
$stmt->bindParam(':tenant_id', $tenantId);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Categorías - Panel Administrador</title>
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
                    <a href="appointments.php">Citas</a>
                    <a href="services.php">Servicios</a>
                    <a href="categories.php" class="active">Categorías</a>
                    <a href="logout.php" class="btn-secondary">Cerrar Sesión</a>
                </nav>
            </div>
        </div>
    </header>

    <div class="container admin-container">
        <h2>Gestión de Categorías</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="section">
            <h3>Agregar Nueva Categoría</h3>
            <form method="POST" action="categories.php" class="admin-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="category_name">Nombre de la Categoría:</label>
                        <input type="text" id="category_name" name="category_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Descripción:</label>
                        <input type="text" id="description" name="description">
                    </div>
                </div>
                
                <button type="submit" name="add_category" class="btn-primary">Agregar Categoría</button>
            </form>
        </div>

        <div class="section">
            <h3>Categorías Existentes</h3>
            <?php if (count($categories) > 0): ?>
                <div class="categories-grid">
                    <?php foreach ($categories as $category): ?>
                    <div class="category-card">
                        <h4><?php echo htmlspecialchars($category['CategoryName']); ?></h4>
                        <p><?php echo htmlspecialchars($category['Description']); ?></p>
                        <span class="badge <?php echo $category['IsActive'] ? 'badge-success' : 'badge-danger'; ?>">
                            <?php echo $category['IsActive'] ? 'Activa' : 'Inactiva'; ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="no-data">No hay categorías registradas. Agrega tu primera categoría arriba.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
