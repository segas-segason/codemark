<?php
// Включение отображения и логирования ошибок
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Подключим сессию и проверим авторизацию
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Проверка наличия отправленного идентификатора
if (!isset($_POST['print_job_id']) || empty($_POST['print_job_id'])) {
    header('Location: history.php');
    exit;
}

// Получение идентификатора печати
$print_job_id = $_POST['print_job_id'];

// Подключение к базе данных
include __DIR__ . '/db.php';

try {
    // Удаление всех записей с данным print_job_id из таблицы history
    $sql_delete = "DELETE FROM history 
                   WHERE print_job_id = :print_job_id 
                   AND EXISTS (SELECT 1 FROM name_ip WHERE id = history.name_ip_id AND user_id = :user_id)";

    $stmt_delete = $pdo->prepare($sql_delete);
    if (!$stmt_delete) {
        die('Ошибка подготовки запроса: ' . implode(', ', $pdo->errorInfo()));
    }

    $stmt_delete->execute([
        'print_job_id' => $print_job_id,
        'user_id' => $_SESSION['user_id']
    ]);

    // Перенаправление назад на страницу history.php после успешного удаления
    header('Location: history.php');
    exit;
} catch (PDOException $e) {
    echo "Ошибка: " . $e->getMessage();
}

// Закрытие соединения с базой данных
$pdo = null;
