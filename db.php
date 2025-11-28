<?php
// Параметры подключения к базе данных
define('DB_SERVER', '');
define('DB_USERNAME', '');
define('DB_PASSWORD', '');
define('DB_NAME', '');

try {
    // Создание подключения к базе данных с использованием PDO
    $dsn = "mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=utf8";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, $options);

    // Установка кодировки UTF-8
    $pdo->exec("SET NAMES utf8");
} catch (PDOException $e) {
    // Логирование ошибки подключения
    error_log("Database connection error: " . $e->getMessage());

    // Установка HTTP-кода ответа 500 и включение страницы ошибки
    http_response_code(500);
    include 'error.php';
    exit;
}