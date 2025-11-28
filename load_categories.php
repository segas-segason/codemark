<?php
require_once __DIR__ . '/db.php'; // Подключение к базе данных
session_start();

// Включение отображения и логирования ошибок
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');

// Проверка авторизации пользователя
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Пользователь не авторизован']);
    exit;
}

$user_id = $_SESSION['user_id']; // Идентификатор пользователя из сессии

// Проверка наличия параметра name_ip
if (!isset($_GET['name_ip']) || empty($_GET['name_ip'])) {
    echo json_encode(['success' => false, 'message' => 'Не указан ИП']);
    exit;
}

$name_ip_id = intval($_GET['name_ip']); // Преобразуем параметр name_ip в целое число

try {
    // Проверка, что указанный ИП принадлежит пользователю
    $sql = "SELECT name FROM name_ip WHERE id = :name_ip_id AND user_id = :user_id";
    $stmt = $pdo->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: " . implode(', ', $pdo->errorInfo()));
        echo json_encode(['success' => false, 'message' => 'Ошибка при подготовке запроса']);
        exit;
    }
    $stmt->execute(['name_ip_id' => $name_ip_id, 'user_id' => $user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result) {
        echo json_encode(['success' => false, 'message' => 'ИП не найден']);
        exit;
    }

    $name_ip = htmlspecialchars($result['name']); // Очистка имени ИП для безопасности

    // Поиск доступных категорий (папок) на сервере
    $categories = [];
    $directory_path = __DIR__ . "/files/$name_ip/";

    if (is_dir($directory_path)) {
        $directories = array_filter(glob($directory_path . '*'), 'is_dir');
        foreach ($directories as $dir) {
            $category_name = basename($dir);
            $category_files = glob($dir . '/*.pdf'); // Проверка наличия PDF-файлов
            if (!empty($category_files)) {
                $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = :category_name");
                if (!$stmt) {
                    error_log("Prepare failed: " . implode(', ', $pdo->errorInfo()));
                    echo json_encode(['success' => false, 'message' => 'Ошибка при подготовке запроса']);
                    exit;
                }
                $stmt->execute(['category_name' => $category_name]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($result) {
                    $categories[] = ['id' => $result['id'], 'name' => $category_name]; // Добавляем категорию в массив
                }
            }
        }
    }

    echo json_encode(['success' => true, 'categories' => $categories]);
    exit;
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Ошибка при выполнении запроса']);
    exit;
}

// Закрытие соединения с базой данных
$pdo = null;
