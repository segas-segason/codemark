<?php
// Включение отображения и логирования ошибок
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');

// Подключение библиотек
require_once __DIR__ . '/tcpdf/tcpdf.php';
require_once __DIR__ . '/fpdi/src/autoload.php';

// Применение пространства имен
use setasign\Fpdi\Tcpdf\Fpdi;

// Подключим функцию логирования
function log_message($message)
{
    $logfile = __DIR__ . '/debug.log';
    file_put_contents($logfile, date("Y-m-d H:i:s") . " " . $message . "\n", FILE_APPEND);
}

// Проверка и начало сессии
session_start();

// Проверка авторизации пользователя
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/db.php';

function validate_post_params($required_params)
{
    foreach ($required_params as $param) {
        if (!isset($_POST[$param]) || empty($_POST[$param])) {
            $_SESSION['error_message'] = "Не все параметры переданы.";
            header('Location: index.php');
            exit;
        }
    }
}

function get_directory_files($directory_path)
{
    $files = glob($directory_path . '/*.pdf');
    return $files ? $files : [];
}

function get_last_printed_page($pdo, $file_name, $category_id, $name_ip_id)
{
    $sql = "SELECT MAX(number_input) AS last_page FROM history WHERE file_name = :file_name AND category_id = :category_id AND name_ip_id = :name_ip_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'file_name' => $file_name,
        'category_id' => $category_id,
        'name_ip_id' => $name_ip_id
    ]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? intval($result['last_page']) : 0;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $required_params = ['name_ip', 'category', 'page_range'];
    validate_post_params($required_params);

    $name_ip_id = intval($_POST['name_ip']);
    $category_id = intval($_POST['category']);
    $pages_to_print = intval($_POST['page_range']);
    $user_id = $_SESSION['user_id'];

    if (!preg_match('/^[1-9]\d*$/', $pages_to_print)) {
        $_SESSION['error_message'] = "Неверный формат ввода страниц. Укажите положительное целое число.";
        header('Location: index.php');
        exit;
    }

    try {
        // Проверка наличия записи с указанным ИП
        $sql = "SELECT name FROM name_ip WHERE id = :name_ip_id AND user_id = :user_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'name_ip_id' => $name_ip_id,
            'user_id' => $user_id
        ]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$result) {
            $_SESSION['error_message'] = "Нет записи с указанным ИП.";
            header('Location: index.php');
            exit;
        }
        $name_ip = htmlspecialchars($result['name']);

        // Проверка наличия записи с указанной категорией
        $sql = "SELECT name FROM categories WHERE id = :category_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'category_id' => $category_id
        ]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$result) {
            $_SESSION['error_message'] = "Нет записи с указанной категорией.";
            header('Location: index.php');
            exit;
        }
        $category_name = htmlspecialchars($result['name']);

        $directory_path = __DIR__ . "/files/$name_ip/$category_name";
        $files = get_directory_files($directory_path);

        if (empty($files)) {
            $_SESSION['error_message'] = "Файлы в категории не найдены.";
            header('Location: index.php');
            exit;
        }

        $file_to_use = null;
        $file_path_to_use = null;
        foreach ($files as $file_path) {
            $file_name = basename($file_path);
            $last_printed_page = get_last_printed_page($pdo, $file_name, $category_id, $name_ip_id);

            $pdf = new Fpdi();
            $page_count = $pdf->setSourceFile($file_path);

            if ($last_printed_page < $page_count) {
                $file_to_use = $file_name;
                $file_path_to_use = $file_path;
                break;
            }
        }

        if (is_null($file_to_use)) {
            $_SESSION['error_message'] = "Все файлы в категории уже используются.";
            header('Location: index.php');
            exit;
        }

        $file_path = $file_path_to_use;
        $pdf = new Fpdi();
        $pageCount = $pdf->setSourceFile($file_path);
        $start_page = $last_printed_page + 1;
        $end_page = min($start_page + $pages_to_print - 1, $pageCount);

        if ($start_page > $pageCount) {
            $_SESSION['error_message'] = "Все страницы уже напечатаны.";
            header('Location: index.php');
            exit;
        }

        $total_pages_printed = $end_page - $start_page + 1;
        $print_job_id = time() + rand(1, 1000);

        $sql = "INSERT INTO history (category_id, name_ip_id, number_input, total_pages_printed, print_job_id, file_name) VALUES (:category_id, :name_ip_id, :number_input, :total_pages_printed, :print_job_id, :file_name)";
        $stmt = $pdo->prepare($sql);
        for ($page = $start_page; $page <= $end_page; $page++) {
            $stmt->execute([
                'category_id' => $category_id,
                'name_ip_id' => $name_ip_id,
                'number_input' => $page,
                'total_pages_printed' => $total_pages_printed,
                'print_job_id' => $print_job_id,
                'file_name' => $file_to_use
            ]);
        }

        $_SESSION['should_reset_page_range'] = true;
        $_SESSION['should_reset_category'] = true;

        header("Location: generate_pdf.php?name_ip=" . urlencode($name_ip) . "&category=" . urlencode($category_name) . "&page_range=" . urlencode($start_page . '-' . $end_page) . "&file=" . urlencode($file_to_use));
        exit;
    } catch (Exception $e) {
        log_message('Error: ' . $e->getMessage());
        $_SESSION['error_message'] = "Произошла ошибка. Пожалуйста, попробуйте снова.";
        header('Location: index.php');
        exit;
    }
} else {
    $_SESSION['error_message'] = "Неправильный метод запроса.";
    header('Location: index.php');
    exit;
}

// Закрытие соединения с базой данных
$pdo = null;