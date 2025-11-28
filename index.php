<?php
// Включение отображения и логирования ошибок
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');

// Подключение к базе данных и сессии
require_once __DIR__ . '/db.php';
session_start();
include 'error.php'; // Подключаем файл с обработчиком ошибок

// Проверка авторизации пользователя
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Очистка флагов
$flags = ['should_reset_page_range', 'should_reset_category'];
foreach ($flags as $flag) {
    if (isset($_SESSION[$flag]) && $_SESSION[$flag]) {
        unset($_SESSION[$flag]);
    }
}

// Генерация CSRF-токена (если не существует)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Получение данных из базы
$name_ip = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM name_ip WHERE user_id = :user_id");
    if ($stmt) {
        $stmt->execute(['user_id' => $user_id]);
        $name_ip = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        die('Ошибка при выполнении запроса: ' . implode(', ', $pdo->errorInfo()));
    }
} catch (PDOException $e) {
    die('Ошибка при выполнении запроса: ' . $e->getMessage());
}

// Закрытие соединения с базой данных
$pdo = null;
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>кодмаркировки.рф / Печать кодов маркировки</title>
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/main.css">
    <script src="js/animated.js" defer></script>
    <script src="js/categories.js" defer></script>
    <script src="js/error.js" defer></script>
    <script src="js/index.js" defer></script>
    <script src="js/menu.js" defer></script>
</head>

<body>
    <main class="wrapper">
        <?php include 'menu.php'; ?>

        <form action="details.php" method="POST" class="form animated-container" onsubmit="return validateForm(event)">
            <h1 class="form__title">Панель для печати</h1>
            <fieldset class="form__fieldset">
                <div class="form__input-container">
                    <div class="form__group">
                        <select class="form__select" id="name_ip" name="name_ip" required
                            onchange="loadCategories(this.value)">
                            <?php if (empty($name_ip)): ?>
                                <option class="custom-option" value="">Нет доступных ИП</option>
                            <?php else: ?>
                                <?php foreach ($name_ip as $ip): ?>
                                    <option value="<?= htmlspecialchars($ip['id']); ?>">
                                        <?= htmlspecialchars($ip['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form__group">
                        <select class="form__select" id="category" name="category" required>
                            <option class="custom-option" value="" disabled selected>Выберите категорию</option>
                        </select>
                    </div>
                    <div class="form__group">
                        <input class="form__input" type="text" id="page_range" name="page_range"
                            placeholder="Введите число кодов" autocomplete="off" required>
                    </div>
                </div>
                <button type="submit" class="form__button button">
                    Следующий шаг <i class="fa-solid fa-arrow-right"></i>
                </button>
            </fieldset>
        </form>

        <?php echo $error_message; ?>
</body>

</html>