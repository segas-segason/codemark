<?php
// Настройки для логирования ошибок
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php-error.log');
error_reporting(E_ALL);

// Начало сессии
session_start();

// Защита от фиксации сессий
if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Генерация и проверка CSRF-токена
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Неверный CSRF токен.');
    }
}

// Генерация нового CSRF-токена для каждой сессии
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Подключение к базе данных
include __DIR__ . '/db.php';

$user_id = intval($_SESSION['user_id']);  // Приведение к целому числу для защиты от SQL-инъекций

try {
    // Запрос для получения статистики по общему количеству страниц
    $sql_stats = "SELECT ip.name as ip_name, 
                         cat.name as category_name, 
                         SUM(h.total_pages_printed) as total_pages_printed
                  FROM (
                      SELECT print_job_id, 
                             name_ip_id, 
                             category_id, 
                             COUNT(*) as total_pages_printed
                      FROM history
                      GROUP BY print_job_id, name_ip_id, category_id
                  ) h
                  INNER JOIN name_ip ip ON h.name_ip_id = ip.id
                  INNER JOIN categories cat ON h.category_id = cat.id
                  WHERE ip.user_id = :user_id
                  GROUP BY ip.name, cat.name
                  ORDER BY ip.name, cat.name";

    $stmt_stats = $pdo->prepare($sql_stats);
    if (!$stmt_stats) {
        error_log('Ошибка подготовки запроса: ' . implode(', ', $pdo->errorInfo()));
        throw new Exception('Произошла ошибка при подготовке запроса.');
    }
    $stmt_stats->execute(['user_id' => $user_id]);
    $stats = $stmt_stats->fetchAll(PDO::FETCH_ASSOC);

    // Закрытие соединения с базой данных
    $pdo = null;
} catch (PDOException $e) {
    error_log('Ошибка выполнения запроса: ' . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    die('Произошла ошибка при выполнении запроса.');
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>кодмаркировки.рф / Статистика печати</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/main.css">
    <script src="js/error.js" defer></script>
    <script src="js/animated.js" defer></script>
    <script src="js/menu.js" defer></script>
</head>

<body>
    <div class="wrapper">
        <?php include 'menu.php'; ?>

        <?php if (empty($stats)): ?>
            <div class="stats stats--empty">
                <p class="stats__message">Нет данных для отображения истории печати кодов маркировки</p>
            </div>
        <?php else: ?>
            <div class="stats animated-container">
                <h1 class="stats__title">Статистика печати</h1>
                <div class="stats__items">
                    <?php
                    $current_ip = null;
                    $total_pages_printed_for_ip = 0;
                    foreach ($stats as $entry):
                        if ($current_ip !== $entry['ip_name']) {
                            if ($current_ip !== null) {
                                echo "<div class='stats__total'>Всего страниц: " . htmlspecialchars($total_pages_printed_for_ip) . "</div>";
                                echo '</div>';
                            }
                            $current_ip = $entry['ip_name'];
                            $total_pages_printed_for_ip = 0;
                            echo "<div class='stats__block'><h2>" . htmlspecialchars($current_ip) . "</h2>";
                        }
                        echo "<div class='stats__category'>" . htmlspecialchars($entry['category_name']) . ": " . htmlspecialchars($entry['total_pages_printed']) . "</div>";
                        $total_pages_printed_for_ip += $entry['total_pages_printed'];
                    endforeach;
                    if ($current_ip !== null) {
                        echo "<div class='stats__total'>Всего страниц: " . htmlspecialchars($total_pages_printed_for_ip) . "</div>";
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Вставка CSRF токена в форму, если есть формы -->
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
    </form>
</body>

</html>