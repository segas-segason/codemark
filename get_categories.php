<?php
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name_ip'])) {
    $selected_ip = $_POST['name_ip'];

    // Получение списка категорий из директории файлов выбранного ИП
    $directory_path = __DIR__ . "/files/$selected_ip";
    error_log('Directory path: ' . $directory_path);

    $categories_in_directory = array_map('basename', glob($directory_path . '/*', GLOB_ONLYDIR));
    error_log('Categories in directory: ' . print_r($categories_in_directory, true));

    // Проверка, что список категорий не пуст
    if (empty($categories_in_directory)) {
        // Возврат пустого массива, если список категорий пуст
        header('Content-Type: application/json');
        echo json_encode([]);
        exit;
    }

    // Формирование SQL-запроса
    $in_placeholders = str_repeat('?,', count($categories_in_directory) - 1) . '?';
    $sql = "SELECT * FROM categories WHERE name IN ($in_placeholders)";

    // Вывод SQL-запроса в консоль браузера
    error_log($sql);

    // Подготовка SQL-запроса
    $stmt = $conn->prepare($sql);
    $types = str_repeat('s', count($categories_in_directory));
    $stmt->bind_param($types, ...$categories_in_directory);

    // Выполнение SQL-запроса
    if (!$stmt->execute()) {
        error_log('SQL Error: ' . $stmt->error);
    }
    $result = $stmt->get_result();
    $categories = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Вывод результатов SQL-запроса в консоль браузера
    error_log(print_r($categories, true));

    // Возврат результатов в формате JSON
    header('Content-Type: application/json');
    $json = json_encode($categories);

    // Проверка, что JSON-ответ сформирован корректно
    if ($json === false) {
        // Обработка ошибки при формировании JSON-ответа
        http_response_code(500);
        echo json_encode(['error' => 'Internal Server Error']);
    } else {
        echo $json;
    }
}
?>