<?php
require_once '../config/session.php';
require_once '../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Buscar administrador
    $query = "SELECT tu.*, t.BusinessName, t.TenantId 
              FROM TenantUsers tu
              INNER JOIN Tenants t ON tu.TenantId = t.TenantId
              WHERE tu.Email = :email AND tu.IsActive = 1 AND t.IsActive = 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->rowCount() === 1) {
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (password_verify($password, $admin['PasswordHash'])) {
            // Login exitoso
            $_SESSION['admin_id'] = $admin['UserId'];
            $_SESSION['admin_name'] = $admin['FirstName'] . ' ' . $admin['LastName'];
            $_SESSION['admin_email'] = $admin['Email'];
            $_SESSION['tenant_id'] = $admin['TenantId'];
            $_SESSION['business_name'] = $admin['BusinessName'];
            
            // Actualizar último login
            $updateQuery = "UPDATE TenantUsers SET LastLogin = NOW() WHERE UserId = :user_id";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->bindParam(':user_id', $admin['UserId']);
            $updateStmt->execute();
            
            header("Location: dashboard.php");
            exit();
        } else {
            $error = 'Contraseña incorrecta.';
        }
    } else {
        $error = 'No se encontró una cuenta de administrador con ese correo electrónico.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrador - Sistema de Citas</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h2>Acceso Administradores</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="email">Correo Electrónico:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn-primary btn-block">Iniciar Sesión</button>
            </form>
            
            <div class="auth-footer">
                <p><a href="../index.php">Volver al inicio</a></p>
            </div>
        </div>
    </div>
</body>
</html>
