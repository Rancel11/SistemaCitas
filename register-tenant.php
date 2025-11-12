<?php
require_once 'config/session.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;

// Obtener planes de suscripción
$query = "SELECT * FROM SubscriptionPlans WHERE IsActive = 1 ORDER BY MonthlyPrice";
$stmt = $db->prepare($query);
$stmt->execute();
$plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 1) {
        // Paso 1: Información del negocio
        $businessName = trim($_POST['business_name']);
        $businessType = trim($_POST['business_type']);
        $contactEmail = trim($_POST['contact_email']);
        $contactPhone = trim($_POST['contact_phone']);
        $address = trim($_POST['address']);
        $city = trim($_POST['city']);
        $country = trim($_POST['country']);
        
        // Información del usuario administrador
        $firstName = trim($_POST['first_name']);
        $lastName = trim($_POST['last_name']);
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm_password'];
        
        // Validaciones
        if (empty($businessName) || empty($businessType) || empty($contactEmail) || 
            empty($firstName) || empty($lastName) || empty($password)) {
            $error = 'Por favor complete todos los campos obligatorios';
        } elseif ($password !== $confirmPassword) {
            $error = 'Las contraseñas no coinciden';
        } elseif (strlen($password) < 8) {
            $error = 'La contraseña debe tener al menos 8 caracteres';
        } else {
            // Verificar si el email ya existe
            $query = "SELECT COUNT(*) as count FROM TenantUsers WHERE Email = :email";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $contactEmail);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['count'] > 0) {
                $error = 'Este email ya está registrado';
            } else {
                // Guardar datos en sesión y pasar al paso 2
                $_SESSION['tenant_registration'] = [
                    'business_name' => $businessName,
                    'business_type' => $businessType,
                    'contact_email' => $contactEmail,
                    'contact_phone' => $contactPhone,
                    'address' => $address,
                    'city' => $city,
                    'country' => $country,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'password' => $password
                ];
                header('Location: register-tenant.php?step=2');
                exit();
            }
        }
    } elseif ($step === 2) {
        // Paso 2: Selección de plan
        $planId = (int)$_POST['plan_id'];
        $billingCycle = $_POST['billing_cycle'];
        
        if (empty($planId)) {
            $error = 'Por favor seleccione un plan';
        } else {
            $_SESSION['tenant_registration']['plan_id'] = $planId;
            $_SESSION['tenant_registration']['billing_cycle'] = $billingCycle;
            header('Location: register-tenant.php?step=3');
            exit();
        }
    } elseif ($step === 3) {
        // Paso 3: Pago (simulado)
        $cardNumber = str_replace(' ', '', $_POST['card_number']);
        $cardName = trim($_POST['card_name']);
        $expiryDate = trim($_POST['expiry_date']);
        $cvv = trim($_POST['cvv']);
        
        if (empty($cardNumber) || empty($cardName) || empty($expiryDate) || empty($cvv)) {
            $error = 'Por favor complete todos los datos de pago';
        } elseif (strlen($cardNumber) !== 16) {
            $error = 'Número de tarjeta inválido';
        } else {
            // Procesar pago (simulado)
            try {
                $db->beginTransaction();
                
                $regData = $_SESSION['tenant_registration'];
                
                // 1. Crear Tenant
                $query = "INSERT INTO Tenants (BusinessName, BusinessType, ContactEmail, ContactPhone, 
                          Address, City, Country, IsActive) 
                          VALUES (:business_name, :business_type, :contact_email, :contact_phone, 
                          :address, :city, :country, 1)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':business_name', $regData['business_name']);
                $stmt->bindParam(':business_type', $regData['business_type']);
                $stmt->bindParam(':contact_email', $regData['contact_email']);
                $stmt->bindParam(':contact_phone', $regData['contact_phone']);
                $stmt->bindParam(':address', $regData['address']);
                $stmt->bindParam(':city', $regData['city']);
                $stmt->bindParam(':country', $regData['country']);
                $stmt->execute();
                $tenantId = $db->lastInsertId();
                
                // 2. Crear Usuario Administrador
                $passwordHash = password_hash($regData['password'], PASSWORD_DEFAULT);
                $query = "INSERT INTO TenantUsers (TenantId, Email, PasswordHash, FirstName, LastName, 
                          Phone, Role, IsActive) 
                          VALUES (:tenant_id, :email, :password_hash, :first_name, :last_name, 
                          :phone, 'Admin', 1)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':tenant_id', $tenantId);
                $stmt->bindParam(':email', $regData['contact_email']);
                $stmt->bindParam(':password_hash', $passwordHash);
                $stmt->bindParam(':first_name', $regData['first_name']);
                $stmt->bindParam(':last_name', $regData['last_name']);
                $stmt->bindParam(':phone', $regData['contact_phone']);
                $stmt->execute();
                
                // 3. Crear Suscripción
                $query = "SELECT * FROM SubscriptionPlans WHERE PlanId = :plan_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':plan_id', $regData['plan_id']);
                $stmt->execute();
                $plan = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $amount = ($regData['billing_cycle'] === 'Annual') ? $plan['AnnualPrice'] : $plan['MonthlyPrice'];
                $billingDays = ($regData['billing_cycle'] === 'Annual') ? 365 : 30;
                
                $query = "INSERT INTO Subscriptions (TenantId, PlanId, StartDate, Status, BillingCycle, 
                          Amount, NextBillingDate, AutoRenew) 
                          VALUES (:tenant_id, :plan_id, NOW(), 'Active', :billing_cycle, :amount, 
                          DATE_ADD(NOW(), INTERVAL :days DAY), 1)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':tenant_id', $tenantId);
                $stmt->bindParam(':plan_id', $regData['plan_id']);
                $stmt->bindParam(':billing_cycle', $regData['billing_cycle']);
                $stmt->bindParam(':amount', $amount);
                $stmt->bindParam(':days', $billingDays);
                $stmt->execute();
                
                $db->commit();
                
                // Limpiar datos de sesión
                unset($_SESSION['tenant_registration']);
                
                // Redirigir a página de éxito
                header('Location: register-tenant.php?step=4&tenant_id=' . $tenantId);
                exit();
                
            } catch (Exception $e) {
                $db->rollBack();
                $error = 'Error al procesar el registro: ' . $e->getMessage();
            }
        }
    }
}

// Obtener datos del plan seleccionado
$selectedPlan = null;
if ($step === 2 && isset($_SESSION['tenant_registration']['plan_id'])) {
    $planId = $_SESSION['tenant_registration']['plan_id'];
    foreach ($plans as $plan) {
        if ($plan['PlanId'] == $planId) {
            $selectedPlan = $plan;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Negocio - Plataforma de Citas</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .steps-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
            gap: 1rem;
        }
        .step {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: var(--text-secondary);
        }
        .step.active .step-number {
            background: var(--primary-color);
            color: white;
        }
        .step.completed .step-number {
            background: var(--success-color);
            color: white;
        }
        .plans-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
        }
        .plan-card {
            border: 2px solid var(--border-color);
            border-radius: 0.5rem;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
        }
        .plan-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .plan-card.selected {
            border-color: var(--primary-color);
            background: rgba(37, 99, 235, 0.05);
        }
        .plan-price {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin: 1rem 0;
        }
        .plan-features {
            list-style: none;
            margin: 1.5rem 0;
            text-align: left;
        }
        .plan-features li {
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--border-color);
        }
        .billing-toggle {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin: 2rem 0;
        }
        .billing-option {
            padding: 0.75rem 2rem;
            border: 2px solid var(--border-color);
            border-radius: 2rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        .billing-option.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        .card-input {
            display: flex;
            gap: 1rem;
        }
        .success-icon {
            font-size: 5rem;
            text-align: center;
            margin: 2rem 0;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-box" style="max-width: 900px;">
            <?php if ($step < 4): ?>
            <!-- Steps Indicator -->
            <div class="steps-indicator">
                <div class="step <?php echo $step >= 1 ? 'active' : ''; ?> <?php echo $step > 1 ? 'completed' : ''; ?>">
                    <div class="step-number">1</div>
                    <span>Información</span>
                </div>
                <div class="step <?php echo $step >= 2 ? 'active' : ''; ?> <?php echo $step > 2 ? 'completed' : ''; ?>">
                    <div class="step-number">2</div>
                    <span>Plan</span>
                </div>
                <div class="step <?php echo $step >= 3 ? 'active' : ''; ?> <?php echo $step > 3 ? 'completed' : ''; ?>">
                    <div class="step-number">3</div>
                    <span>Pago</span>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($step === 1): ?>
            <!-- Paso 1: Información del Negocio -->
            <h2>Registra tu Negocio</h2>
            <p style="text-align: center; color: var(--text-secondary); margin-bottom: 2rem;">
                Completa la información de tu negocio y crea tu cuenta de administrador
            </p>
            
            <form method="POST">
                <h3 style="margin: 1.5rem 0 1rem 0;">Información del Negocio</h3>
                <div class="form-group">
                    <label>Nombre del Negocio *</label>
                    <input type="text" name="business_name" required 
                           value="<?php echo $_POST['business_name'] ?? ''; ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Tipo de Negocio *</label>
                        <select name="business_type" required>
                            <option value="">Seleccione...</option>
                            <option value="Barbería">Barbería</option>
                            <option value="Salón de Belleza">Salón de Belleza</option>
                            <option value="Clínica">Clínica</option>
                            <option value="Consultorio">Consultorio</option>
                            <option value="Spa">Spa</option>
                            <option value="Gimnasio">Gimnasio</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Email de Contacto *</label>
                        <input type="email" name="contact_email" required 
                               value="<?php echo $_POST['contact_email'] ?? ''; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Teléfono</label>
                        <input type="tel" name="contact_phone" 
                               value="<?php echo $_POST['contact_phone'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Ciudad *</label>
                        <input type="text" name="city" required 
                               value="<?php echo $_POST['city'] ?? ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Dirección</label>
                    <input type="text" name="address" 
                           value="<?php echo $_POST['address'] ?? ''; ?>">
                </div>

                <div class="form-group">
                    <label>País *</label>
                    <input type="text" name="country" required 
                           value="<?php echo $_POST['country'] ?? 'República Dominicana'; ?>">
                </div>

                <h3 style="margin: 2rem 0 1rem 0;">Tu Cuenta de Administrador</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Nombre *</label>
                        <input type="text" name="first_name" required 
                               value="<?php echo $_POST['first_name'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Apellido *</label>
                        <input type="text" name="last_name" required 
                               value="<?php echo $_POST['last_name'] ?? ''; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Contraseña * (mínimo 8 caracteres)</label>
                        <input type="password" name="password" required minlength="8">
                    </div>
                    <div class="form-group">
                        <label>Confirmar Contraseña *</label>
                        <input type="password" name="confirm_password" required minlength="8">
                    </div>
                </div>

                <button type="submit" class="btn-primary btn-block btn-large">
                    Continuar al Paso 2
                </button>
            </form>

            <?php elseif ($step === 2): ?>
            <!-- Paso 2: Selección de Plan -->
            <h2>Selecciona tu Plan</h2>
            
            <form method="POST" id="planForm">
                <div class="billing-toggle">
                    <div class="billing-option active" onclick="toggleBilling('Monthly')">
                        Mensual
                    </div>
                    <div class="billing-option" onclick="toggleBilling('Annual')">
                        Anual <span style="color: var(--success-color);">(Ahorra 17%)</span>
                    </div>
                </div>
                <input type="hidden" name="billing_cycle" id="billing_cycle" value="Monthly">
                <input type="hidden" name="plan_id" id="plan_id" value="">

                <div class="plans-grid">
                    <?php foreach ($plans as $plan): ?>
                    <div class="plan-card" onclick="selectPlan(<?php echo $plan['PlanId']; ?>)" 
                         id="plan_<?php echo $plan['PlanId']; ?>">
                        <h3><?php echo htmlspecialchars($plan['PlanName']); ?></h3>
                        <div class="plan-price" data-monthly="<?php echo $plan['MonthlyPrice']; ?>" 
                             data-annual="<?php echo $plan['AnnualPrice']; ?>">
                            $<span class="price-value"><?php echo number_format($plan['MonthlyPrice'], 2); ?></span>
                        </div>
                        <p style="color: var(--text-secondary);">por mes</p>
                        
                        <ul class="plan-features">
                            <li>✓ Hasta <?php echo $plan['MaxUsers']; ?> usuarios</li>
                            <li>✓ <?php echo $plan['MaxAppointmentsPerMonth']; ?> citas/mes</li>
                            <li><?php echo $plan['HasReports'] ? '✓' : '✗'; ?> Reportes avanzados</li>
                            <li><?php echo $plan['HasNotifications'] ? '✓' : '✗'; ?> Notificaciones</li>
                            <li><?php echo $plan['HasCustomBranding'] ? '✓' : '✗'; ?> Marca personalizada</li>
                        </ul>
                    </div>
                    <?php endforeach; ?>
                </div>

                <button type="submit" class="btn-primary btn-block btn-large">
                    Continuar al Pago
                </button>
            </form>

            <script>
                function toggleBilling(cycle) {
                    document.getElementById('billing_cycle').value = cycle;
                    document.querySelectorAll('.billing-option').forEach(opt => opt.classList.remove('active'));
                    event.target.closest('.billing-option').classList.add('active');
                    
                    document.querySelectorAll('.plan-price').forEach(price => {
                        const val = cycle === 'Monthly' ? price.dataset.monthly : price.dataset.annual;
                        price.querySelector('.price-value').textContent = parseFloat(val).toFixed(2);
                    });
                }

                function selectPlan(planId) {
                    document.querySelectorAll('.plan-card').forEach(card => card.classList.remove('selected'));
                    document.getElementById('plan_' + planId).classList.add('selected');
                    document.getElementById('plan_id').value = planId;
                }
            </script>

            <?php elseif ($step === 3): ?>
            <!-- Paso 3: Pago (Simulado) -->
            <h2>Información de Pago</h2>
            <p style="text-align: center; color: var(--warning-color); margin-bottom: 2rem;">
                ⚠️ Este es un pago simulado - No se realizará ningún cargo real
            </p>

            <?php if ($selectedPlan): ?>
            <div style="background: var(--background); padding: 1.5rem; border-radius: 0.5rem; margin-bottom: 2rem;">
                <h3>Resumen del Pedido</h3>
                <div style="display: flex; justify-content: space-between; margin-top: 1rem;">
                    <span>Plan <?php echo $selectedPlan['PlanName']; ?></span>
                    <strong>$<?php echo number_format(
                        $_SESSION['tenant_registration']['billing_cycle'] === 'Annual' ? 
                        $selectedPlan['AnnualPrice'] : $selectedPlan['MonthlyPrice'], 2
                    ); ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; color: var(--text-secondary);">
                    <span>Ciclo de facturación</span>
                    <span><?php echo $_SESSION['tenant_registration']['billing_cycle'] === 'Annual' ? 'Anual' : 'Mensual'; ?></span>
                </div>
            </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Número de Tarjeta *</label>
                    <input type="text" name="card_number" placeholder="1234 5678 9012 3456" required 
                           maxlength="19" pattern="[0-9\s]+" value="4111111111111111">
                    <small>Usa 4111111111111111 para simular</small>
                </div>

                <div class="form-group">
                    <label>Nombre en la Tarjeta *</label>
                    <input type="text" name="card_name" required value="Juan Perez">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Fecha de Vencimiento *</label>
                        <input type="text" name="expiry_date" placeholder="MM/AA" required 
                               maxlength="5" value="12/25">
                    </div>
                    <div class="form-group">
                        <label>CVV *</label>
                        <input type="text" name="cvv" placeholder="123" required 
                               maxlength="3" pattern="[0-9]+" value="123">
                    </div>
                </div>

                <button type="submit" class="btn-primary btn-block btn-large">
                    Completar Registro y Pagar
                </button>
            </form>

            <?php elseif ($step === 4): ?>
            <!-- Paso 4: Éxito -->
            <div class="success-icon">✅</div>
            <h2 style="text-align: center;">¡Registro Completado!</h2>
            <p style="text-align: center; font-size: 1.1rem; margin: 1.5rem 0;">
                Tu negocio ha sido registrado exitosamente.<br>
                Ya puedes comenzar a gestionar tus servicios y citas.
            </p>

            <div style="background: var(--background); padding: 2rem; border-radius: 0.5rem; margin: 2rem 0;">
                <h3>Próximos Pasos:</h3>
                <ol style="margin-left: 1.5rem; line-height: 2;">
                    <li>Inicia sesión con tu cuenta de administrador</li>
                    <li>Configura tus servicios y categorías</li>
                    <li>Define tus horarios de atención</li>
                    <li>¡Comienza a recibir citas!</li>
                </ol>
            </div>

            <a href="admin/login.php" class="btn-primary btn-block btn-large">
                Ir al Panel de Administración
            </a>
            <?php endif; ?>

            <?php if ($step > 1 && $step < 4): ?>
            <div class="auth-footer">
                <a href="register-tenant.php?step=<?php echo $step - 1; ?>">← Volver al paso anterior</a>
            </div>
            <?php endif; ?>

            <?php if ($step === 1): ?>
            <div class="auth-footer">
                <p>¿Ya tienes una cuenta? <a href="admin/login.php">Inicia Sesión</a></p>
                <p><a href="index.php">← Volver al inicio</a></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>