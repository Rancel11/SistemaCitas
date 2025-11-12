<?php
// Configuración de sesiones
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Funciones auxiliares de sesión
function isClientLoggedIn() {
    return isset($_SESSION['client_id']);
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function getClientId() {
    return $_SESSION['client_id'] ?? null;
}

function getAdminId() {
    return $_SESSION['admin_id'] ?? null;
}

function getTenantId() {
    return $_SESSION['tenant_id'] ?? null;
}

function requireClientLogin() {
    if (!isClientLoggedIn()) {
        $path = basename(dirname($_SERVER['SCRIPT_FILENAME']));
        if ($path === 'client') {
            header("Location: ../login.php");
        } else {
            header("Location: login.php");
        }
        exit();
    }
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        $path = basename(dirname($_SERVER['SCRIPT_FILENAME']));
        if ($path === 'admin') {
            header("Location: login.php");
        } else {
            header("Location: admin/login.php");
        }
        exit();
    }
}
?>
