<?php
$error_message = '';

// Определение констант для ключей ошибок
define('ERROR_MESSAGE_KEY', 'error_message');
define('VALIDATION_ERROR_KEY', 'validation_error');

// Проверка наличия сообщения об ошибке в сессии и его очистка
$error_keys = [ERROR_MESSAGE_KEY, VALIDATION_ERROR_KEY];
foreach ($error_keys as $key) {
    if (isset($_SESSION[$key])) {
        $error_message = '<div class="error-message visible">' . htmlspecialchars($_SESSION[$key]) . '</div>';
        unset($_SESSION[$key]);
        break;
    }
}
