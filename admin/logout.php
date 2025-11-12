<?php
require_once '../config/session.php';

// Destruir sesión
session_destroy();
header("Location: login.php");
exit();
?>
