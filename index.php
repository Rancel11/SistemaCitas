<?php
require_once 'config/session.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Obtener categorías únicas de negocios
$query = "SELECT DISTINCT BusinessType FROM Tenants WHERE IsActive = 1 ORDER BY BusinessType";
$stmt = $db->prepare($query);
$stmt->execute();
$businessTypes = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Filtro por categoría
$selectedType = isset($_GET['type']) ? $_GET['type'] : '';

// Obtener todos los servicios de todos los tenants activos con filtro
$query = "SELECT s.*, sc.CategoryName, t.BusinessName, t.BusinessType, t.City, t.TenantId
          FROM Services s 
          INNER JOIN ServiceCategories sc ON s.CategoryId = sc.CategoryId 
          INNER JOIN Tenants t ON s.TenantId = t.TenantId
          WHERE s.IsActive = 1 AND t.IsActive = 1";

if ($selectedType) {
    $query .= " AND t.BusinessType = :business_type";
}

$query .= " ORDER BY t.BusinessName, sc.CategoryName, s.ServiceName";

$stmt = $db->prepare($query);
if ($selectedType) {
    $stmt->bindParam(':business_type', $selectedType);
}
$stmt->execute();
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Agrupar servicios por tenant
$servicesByTenant = [];
foreach ($services as $service) {
    $tenantId = $service['TenantId'];
    if (!isset($servicesByTenant[$tenantId])) {
        $servicesByTenant[$tenantId] = [
            'info' => [
                'TenantId' => $service['TenantId'],
                'BusinessName' => $service['BusinessName'],
                'BusinessType' => $service['BusinessType'],
                'City' => $service['City']
            ],
            'services' => []
        ];
    }
    $servicesByTenant[$tenantId]['services'][] = $service;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plataforma de Citas - Encuentra tu Servicio Ideal</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .filter-section {
            background: var(--card-background);
            padding: 2rem;
            margin-bottom: 2rem;
            border-radius: 0.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .filter-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            justify-content: center;
        }
        .filter-btn {
            padding: 0.75rem 1.5rem;
            border: 2px solid var(--border-color);
            background: white;
            border-radius: 2rem;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            color: var(--text-primary);
            font-weight: 500;
        }
        .filter-btn:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
            transform: translateY(-2px);
        }
        .filter-btn.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        .tenant-section {
            background: var(--card-background);
            padding: 2rem;
            margin-bottom: 3rem;
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .tenant-header {
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 1rem;
            margin-bottom: 2rem;
        }
        .tenant-header h2 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        .tenant-meta {
            display: flex;
            gap: 2rem;
            color: var(--text-secondary);
            font-size: 0.95rem;
        }
        .become-tenant-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem 2rem;
            margin: 3rem 0;
            border-radius: 0.5rem;
            text-align: center;
        }
        .become-tenant-banner h3 {
            font-size: 2rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1>🗓️ Plataforma de Citas</h1>
                </div>
                <nav class="nav">
                    <a href="index.php" class="active">Inicio</a>
                    <a href="#explorar">Explorar Servicios</a>
                    <?php if (isClientLoggedIn()): ?>
                        <a href="client/dashboard.php">Mi Cuenta</a>
                        <a href="client/logout.php" class="btn-secondary">Cerrar Sesión</a>
                    <?php else: ?>
                        <a href="login.php">Iniciar Sesión</a>
                        <a href="register.php" class="btn-primary">Registrarse</a>
                    <?php endif; ?>
                    <a href="register-tenant.php" class="btn-primary" style="background: #764ba2;">¡Soy Negocio!</a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h2>Encuentra el Servicio Perfecto para Ti</h2>
                <p>Conectamos clientes con los mejores profesionales</p>
                <p class="hero-description">
                    Barbería, Salones de Belleza, Clínicas, Consultorios y más.<br>
                    Agenda tu cita en segundos.
                </p>
                <div class="hero-buttons">
                    <a href="#explorar" class="btn-large btn-primary">Explorar Servicios</a>
                    <a href="register-tenant.php" class="btn-large btn-outline">Registrar mi Negocio</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Filter Section -->
    <section id="explorar" class="filter-section" style="margin-top: 3rem;">
        <div class="container">
            <h2 class="section-title">Filtrar por Categoría</h2>
            <div class="filter-buttons">
                <a href="index.php" class="filter-btn <?php echo !$selectedType ? 'active' : ''; ?>">
                    🌟 Todos
                </a>
                <?php foreach ($businessTypes as $type): ?>
                    <a href="?type=<?php echo urlencode($type); ?>" 
                       class="filter-btn <?php echo $selectedType === $type ? 'active' : ''; ?>">
                        <?php 
                        $icons = [
                            'Barbería' => '✂️',
                            'Salón de Belleza' => '💇',
                            'Clínica' => '🏥',
                            'Consultorio' => '👨‍⚕️',
                            'Spa' => '🧖',
                            'Gimnasio' => '💪'
                        ];
                        echo ($icons[$type] ?? '📋') . ' ' . htmlspecialchars($type);
                        ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Services by Tenant -->
    <section class="container" style="padding: 2rem 0;">
        <?php if (empty($servicesByTenant)): ?>
            <div class="no-data">
                <h3>No se encontraron servicios en esta categoría</h3>
                <p>Intenta con otra categoría o <a href="index.php">ver todos los servicios</a></p>
            </div>
        <?php else: ?>
            <?php foreach ($servicesByTenant as $tenantData): ?>
                <div class="tenant-section">
                    <div class="tenant-header">
                        <h2><?php echo htmlspecialchars($tenantData['info']['BusinessName']); ?></h2>
                        <div class="tenant-meta">
                            <span>📍 <?php echo htmlspecialchars($tenantData['info']['City']); ?></span>
                            <span>🏢 <?php echo htmlspecialchars($tenantData['info']['BusinessType']); ?></span>
                            <span>✨ <?php echo count($tenantData['services']); ?> servicios disponibles</span>
                        </div>
                    </div>
                    
                    <div class="services-grid">
                        <?php foreach ($tenantData['services'] as $service): ?>
                            <div class="service-card">
                                <div class="service-icon">
                                    <?php
                                    $categoryIcons = [
                                        'Cortes de Cabello' => '✂️',
                                        'Barbería' => '💈',
                                        'Tratamientos' => '💆',
                                        'Belleza' => '💅',
                                        'Masajes' => '💆‍♀️',
                                        'Medicina' => '🩺'
                                    ];
                                    echo $categoryIcons[$service['CategoryName']] ?? '📋';
                                    ?>
                                </div>
                                <h3><?php echo htmlspecialchars($service['ServiceName']); ?></h3>
                                <p class="service-category"><?php echo htmlspecialchars($service['CategoryName']); ?></p>
                                <p class="service-description"><?php echo htmlspecialchars($service['Description']); ?></p>
                                <div class="service-details">
                                    <span class="service-duration">⏱️ <?php echo $service['DurationMinutes']; ?> min</span>
                                    <span class="service-price">$<?php echo number_format($service['Price'], 2); ?></span>
                                </div>
                                <?php if (isClientLoggedIn()): ?>
                                    <a href="client/book-appointment.php?service=<?php echo $service['ServiceId']; ?>" 
                                       class="btn-primary btn-block">Reservar Ahora</a>
                                <?php else: ?>
                                    <a href="register.php?service=<?php echo $service['ServiceId']; ?>" 
                                       class="btn-primary btn-block">Registrarse para Reservar</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <!-- Become Tenant Banner -->
    <section class="become-tenant-banner">
        <div class="container">
            <h3>¿Tienes un Negocio?</h3>
            <p style="font-size: 1.2rem; margin-bottom: 2rem;">
                Únete a nuestra plataforma y lleva tu negocio al siguiente nivel.<br>
                Gestiona tus citas, clientes y servicios desde un solo lugar.
            </p>
            <div style="display: flex; gap: 2rem; justify-content: center; margin-top: 2rem;">
                <div style="background: rgba(255,255,255,0.1); padding: 1.5rem; border-radius: 0.5rem;">
                    <h4 style="font-size: 2rem; margin-bottom: 0.5rem;">✓</h4>
                    <p>Sistema de Citas Automatizado</p>
                </div>
                <div style="background: rgba(255,255,255,0.1); padding: 1.5rem; border-radius: 0.5rem;">
                    <h4 style="font-size: 2rem; margin-bottom: 0.5rem;">✓</h4>
                    <p>Gestión de Clientes</p>
                </div>
                <div style="background: rgba(255,255,255,0.1); padding: 1.5rem; border-radius: 0.5rem;">
                    <h4 style="font-size: 2rem; margin-bottom: 0.5rem;">✓</h4>
                    <p>Reportes y Estadísticas</p>
                </div>
            </div>
            <a href="register-tenant.php" class="btn-large btn-primary" 
               style="background: white; color: #764ba2; margin-top: 2rem;">
                Registrar mi Negocio Ahora
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Plataforma de Citas. Todos los derechos reservados.</p>
            <p>
                <a href="admin/login.php">Acceso Administradores</a> | 
                <a href="register-tenant.php">Registrar Negocio</a>
            </p>
        </div>
    </footer>
</body>
</html>