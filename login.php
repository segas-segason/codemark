<?php
session_start();

// Включение отображения и логирования ошибок
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');

include 'error.php';

// Проверка на авторизацию пользователя
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Генерация CSRF-токена
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>кодмаркировки.рф / Авторизация</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/main.css">
    <script src="js/error.js" defer></script>
    <script src="js/animated.js" defer></script>
</head>

<body>
    <main class="wrapper">

        <form action="auth.php" method="POST" class="form animated-container">
            <h1 class="form__title">Авторизация</h1>
            <fieldset class="form__fieldset">
                <div class="form__input-container">
                    <input type="text" id="login" name="login" class="form__input" placeholder="Пользователь" autocomplete="off" required>

                    <input type="password" id="password" name="password" class="form__input password-input" placeholder="Пароль" autocomplete="off" required>

                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <button type="submit" class="form__button button" aria-label="Войти в аккаунт">
                    Войти в аккаунт <i class="fa-solid fa-arrow-right-to-bracket"></i>
                </button>
            </fieldset>
        </form>

        <?php echo $error_message; ?>
    </main>
</body>

</html>