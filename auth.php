<?php
session_start();

// Проверка CSRF-токена
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error_message'] = 'Неверный CSRF-токен';
    header('Location: login.php');
    exit;
}

// Подключение к базе данных
include 'db.php';

// Проверка метода запроса и наличия необходимых данных
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login']) && isset($_POST['password'])) {
    $login = $_POST['login'];
    $password = $_POST['password'];

    // Проверка количества попыток входа и блокировка по времени
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = 0;
    }
    if (!isset($_SESSION['last_attempt_time'])) {
        $_SESSION['last_attempt_time'] = 0;
    }

    $current_time = time();
    $lockout_duration = 60 * 5; // 5 минут блокировки

    if ($_SESSION['login_attempts'] >= 5 && ($current_time - $_SESSION['last_attempt_time']) < $lockout_duration) {
        $_SESSION['error_message'] = 'Слишком много попыток входа. Попробуйте позже.';
        header('Location: login.php');
        exit;
    } elseif ($_SESSION['login_attempts'] >= 5) {
        // Сброс попыток после истечения времени блокировки
        $_SESSION['login_attempts'] = 0;
    }

    // Подготовка и выполнение запроса к базе данных
    $sql = "SELECT id, password FROM users WHERE login = :login";
    $stmt = $pdo->prepare($sql);
    if (!$stmt) {
        die('Ошибка подготовки запроса: ' . $pdo->errorInfo()[2]);
    }
    $stmt->execute(['login' => $login]);
    $row = $stmt->fetch();

    // Проверка наличия результатов и валидация пароля
    if ($row) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            unset($_SESSION['login_attempts']);
            unset($_SESSION['last_attempt_time']);
            header('Location: index.php');
            exit;
        }
    }

    // Увеличение количества попыток входа и сохранение времени последней попытки
    $_SESSION['login_attempts']++;
    $_SESSION['last_attempt_time'] = $current_time;

    // Если аутентификация не удалась, сохраняем сообщение об ошибке и перенаправляем на страницу входа
    $_SESSION['error_message'] = 'Неверный логин или пароль';
    header('Location: login.php');
    exit;
} else {
    // Если метод запроса не POST или данные не переданы, сохраняем сообщение об ошибке и перенаправляем на страницу входа
    $_SESSION['error_message'] = 'Неправильный метод запроса';
    header('Location: login.php');
    exit;
}

// Закрытие соединения с базой данных
$pdo = null;