<?php
// Начало сессии
session_start();

// Очистка всех переменных сессии
$_SESSION = [];

// Уничтожение всех данных сессии
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

// Перенаправление на страницу входа
header('Location: login.php');

// Завершение выполнения скрипта
exit();
