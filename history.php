<?php
// Включение логирования ошибок в файл вместо отображения ошибок
ini_set('log_errors', 1);
ini_set('error_log', 'php-error.log');

// Установка более строгого уровня отчетности об ошибках
error_reporting(E_ERROR | E_WARNING | E_PARSE);

session_start();

// Проверка наличия user_id в сессии и перенаправление на страницу входа, если user_id не установлен
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

include __DIR__ . '/db.php';

$user_id = $_SESSION['user_id'];

// Получение истории печати из базы данных с учетом лимита 5 записей
$sql_history = "SELECT h.print_job_id, 
                       ip.name as ip_name, 
                       cat.name as category_name, 
                       h.total_pages_printed, 
                       MIN(h.number_input) as first_page_printed, 
                       MAX(h.number_input) as last_page_printed, 
                       MAX(h.created_at) as printed_at, 
                       h.file_name
                FROM history h
                INNER JOIN name_ip ip ON h.name_ip_id = ip.id
                INNER JOIN categories cat ON h.category_id = cat.id
                WHERE ip.user_id = :user_id
                GROUP BY h.print_job_id, ip.name, cat.name, h.total_pages_printed, h.file_name
                ORDER BY printed_at DESC, h.print_job_id DESC
                LIMIT 8";

$stmt_history = $pdo->prepare($sql_history);
if (!$stmt_history) {
    die('Ошибка подготовки запроса: ' . implode(', ', $pdo->errorInfo()));
}
$stmt_history->execute(['user_id' => $user_id]);
$history = $stmt_history->fetchAll();

// Находим последнюю запись для активации кнопки удаления
$last_entry_print_job_id = $history[0]['print_job_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>кодмаркировки.рф / История печати маркировки</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/main.css">
    <script src="js/animated.js" defer></script>
    <script src="js/error.js" defer></script>
    <script src="js/menu.js" defer></script>
    <script src="js/modal.js" defer></script>
</head>

<body>
    <div class="wrapper">
        <?php include 'menu.php'; ?>
        <?php include 'modal.php'; ?>

        <?php if (empty($history)): ?>
            <div class="history history--empty">
                <p class="history__message">Нет данных для отображения истории печати кодов маркировки</p>
            </div>
        <?php else: ?>
            <div class="history history--filled animated-container">
                <h1 class="history__title">История печати кодов маркировки</h1>
                <div class="history__list">
                    <?php foreach ($history as $entry): ?>
                        <div class="history__item">
                            <div class="history__cell history__cell--ip"><?= htmlspecialchars($entry['ip_name'] ?? ''); ?></div>
                            <div class="history__cell history__cell--category">
                                <?= htmlspecialchars($entry['category_name'] ?? ''); ?>
                            </div>
                            <div class="history__cell history__cell--file"><?= htmlspecialchars($entry['file_name'] ?? ''); ?>
                            </div>
                            <div class="history__cell history__cell--pages">
                                <?= htmlspecialchars($entry['total_pages_printed'] ?? 0); ?>
                            </div>
                            <div class="history__cell history__cell--range">
                                <?= htmlspecialchars(($entry['first_page_printed'] ?? 0) . '-' . ($entry['last_page_printed'] ?? 0)); ?>
                            </div>
                            <div class="history__cell history__cell--date"><?= htmlspecialchars($entry['printed_at'] ?? ''); ?>
                            </div>
                            <?php if ($entry['print_job_id'] == $last_entry_print_job_id): ?>
                                <form method="POST" action="delete_entry.php" class="history__delete-form"
                                    id="deleteForm_<?= htmlspecialchars($entry['print_job_id']); ?>">
                                    <input type="hidden" name="print_job_id"
                                        value="<?= htmlspecialchars($entry['print_job_id']); ?>">
                                    <button type="button" class="history__delete-button button"
                                        onclick="confirmDelete(<?= htmlspecialchars($entry['print_job_id']); ?>)">Удалить</button>
                                </form>
                            <?php else: ?>
                                <button type="button" class="history__delete-button--disabled"
                                    disabled>Удалить</button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>