<?php
require_once 'config/session.php';
require_once 'config/database.php';

// Si ya está logueado, redirigir
if (isClientLoggedIn()) {
    header("Location: client/dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$error = '';
$userType = isset($_GET['type']) ? $_GET['type'] : 'client';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $loginType = $_POST['login_type'];

    if (empty($email) || empty($password)) {
        $error = 'Por favor complete todos los campos';
    } else {
        if ($loginType === 'client') {
            // Login como cliente
            $query = "SELECT * FROM Clients WHERE Email = :email AND IsActive = 1";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['PasswordHash'])) {
                $_SESSION['client_id'] = $user['ClientId'];
                $_SESSION['client_name'] = $user['FirstName'] . ' ' . $user['LastName'];
                $_SESSION['client_email'] = $user['Email'];

                // Actualizar último login
                $query = "UPDATE Clients SET LastLogin = NOW() WHERE ClientId = :client_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':client_id', $user['ClientId']);
                $stmt->execute();

                header("Location: client/dashboard.php");
                exit();
            } else {
                $error = 'Email o contraseña incorrectos';
            }
        } else {
            // Login como administrador de tenant
            $query = "SELECT tu.*, t.BusinessName, t.TenantId 
                      FROM TenantUsers tu
                      INNER JOIN Tenants t ON tu.TenantId = t.TenantId
                      WHERE tu.Email = :email AND tu.IsActive = 1 AND t.IsActive = 1";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['PasswordHash'])) {
                // Verificar suscripción activa
                $query = "SELECT * FROM Subscriptions 
                          WHERE TenantId = :tenant_id AND Status = 'Active' 
                          ORDER BY EndDate DESC LIMIT 1";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':tenant_id', $user['TenantId']);
                $stmt->execute();
                $subscription = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($subscription) {
                    $_SESSION['admin_id'] = $user['UserId'];
                    $_SESSION['admin_name'] = $user['FirstName'] . ' ' . $user['LastName'];
                    $_SESSION['admin_email'] = $user['Email'];
                    $_SESSION['tenant_id'] = $user['TenantId'];
                    $_SESSION['business_name'] = $user['BusinessName'];

                    // Actualizar último login
                    $query = "UPDATE TenantUsers SET LastLogin = NOW() WHERE UserId = :user_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':user_id', $user['UserId']);
                    $stmt->execute();

                    header("Location: admin/dashboard.php");
                    exit();
                } else {
                    $error = 'Su suscripción no está activa. Por favor contacte a soporte.';
                }
            } else {
                $error = 'Email o contraseña incorrectos';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Plataforma de Citas</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .login-type-selector {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .login-type-btn {
            flex: 1;
            padding: 1rem;
            border: 2px solid var(--border-color);
            border-radius: 0.5rem;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }
        .login-type-btn.active {
            border-color: var(--primary-color);
            background: var(--primary-color);
            color: white;
        }
        .login-type-btn:hover {
            border-color: var(--primary-color);
        }
        .login-type-btn input[type="radio"] {
            display: none;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h2>Iniciar Sesión</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="login-type-selector">
                    <label class="login-type-btn <?php echo $userType === 'client' ? 'active' : ''; ?>">
                        <input type="radio" name="login_type" value="client" 
                               <?php echo $userType === 'client' ? 'checked' : ''; ?> 
                               onchange="this.closest('label').classList.add('active'); 
                                        document.querySelector('label:not(.active)').classList.remove('active');">
                        <div>
                            <div style="font-size: 2rem;">👤</div>
                            <strong>Cliente</strong>
                            <p style="font-size: 0.875rem; margin-top: 0.5rem;">
                                Agendar citas
                            </p>
                        </div>
                    </label>
                    
                    <label class="login-type-btn <?php echo $userType === 'business' ? 'active' : ''; ?>">
                        <input type="radio" name="login_type" value="business" 
                               <?php echo $userType === 'business' ? 'checked' : ''; ?>
                               onchange="this.closest('label').classList.add('active'); 
                                        document.querySelectorAll('.login-type-btn').forEach(btn => {
                                            if (btn !== this.closest('label')) btn.classList.remove('active');
                                        });">
                        <div>
                            <div style="font-size: 2rem;">🏢</div>
                            <strong>Negocio</strong>
                            <p style="font-size: 0.875rem; margin-top: 0.5rem;">
                                Gestionar mi negocio
                            </p>
                        </div>
                    </label>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                           placeholder="tu@email.com">
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" required
                           placeholder="Tu contraseña">
                </div>

                <button type="submit" class="btn-primary btn-block btn-large">
                    Iniciar Sesión
                </button>
            </form>

            <div class="auth-footer">
                <p>¿No tienes cuenta?</p>
                <a href="register.php">Registrarse como Cliente</a> | 
                <a href="register-tenant.php">Registrar mi Negocio</a>
                <p style="margin-top: 1rem;"><a href="index.php">← Volver al inicio</a></p>
            </div>

            <div style="background: var(--background); padding: 1rem; border-radius: 0.5rem; margin-top: 2rem; font-size: 0.875rem;">
                <strong>Datos de prueba:</strong><br>
                <strong>Cliente:</strong> cliente@example.com / Cliente123!<br>
                <strong>Negocio:</strong> admin@elegante.com / Admin123!
            </div>
        </div>
    </div>
</body>
</html>