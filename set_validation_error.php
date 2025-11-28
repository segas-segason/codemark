<?php
session_start();

// Включение отображения и логирования ошибок
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');

if (isset($_POST['error_message'])) {
    // Использование htmlspecialchars для защиты от XSS-атак
    $error_message = htmlspecialchars($_POST['error_message'], ENT_QUOTES, 'UTF-8');
    $_SESSION['validation_error'] = $error_message;
}
