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

use setasign\Fpdi\Tcpdf\Fpdi;

// Подключим функцию логирования
function log_message($message)
{
    $logfile = __DIR__ . '/debug.log';
    file_put_contents($logfile, date("Y-m-d H:i:s") . " " . $message . "\n", FILE_APPEND);
}

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

try {
    // Получение параметров из запроса
    $params = ['name_ip', 'category', 'page_range', 'file'];
    foreach ($params as $param) {
        if (!isset($_GET[$param]) || empty($_GET[$param])) {
            die('Некорректные параметры.');
        }
    }

    $name_ip = htmlspecialchars($_GET['name_ip']);
    $category = htmlspecialchars($_GET['category']);
    $page_range = htmlspecialchars($_GET['page_range']);
    $file = htmlspecialchars($_GET['file']);

    // Формирование пути к файлу
    $file_path = __DIR__ . "/files/$name_ip/$category/$file";
    if (!file_exists($file_path)) {
        die('Файл не найден.');
    }

    // Разбивка диапазона страниц на начальную и конечную страницы
    list($start_page, $end_page) = array_map('intval', explode('-', $page_range));

    $pdf = new Fpdi();
    $pageCount = $pdf->setSourceFile($file_path);

    // Проверка корректности диапазона страниц
    if ($start_page < 1 || $end_page > $pageCount) {
        die('Некорректный диапазон страниц.');
    }

    // Добавление страниц в документ PDF с сохранением оригинальных размеров
    for ($pageNumber = $start_page; $pageNumber <= $end_page; $pageNumber++) {
        $tplId = $pdf->importPage($pageNumber);
        $size = $pdf->getTemplateSize($tplId); // Получение оригинального размера страницы
        $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]); // Установка оригинальных размеров
        $pdf->useTemplate($tplId);
    }

    // Вывод результата
    $pdf->Output('output.pdf', 'I');
} catch (Exception $e) {
    log_message('Ошибка: ' . $e->getMessage());
    echo 'Ошибка: ', $e->getMessage();
}
?>