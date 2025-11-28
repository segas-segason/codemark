<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) : ?>
    <button class="menu-button button" id="menu-button">
        <i class="fa-solid fa-bars" id="menu-icon"></i>
    </button>
    <nav class="menu" id="menu">
        <div class="menu-container">
            <ul class="menu__list">
                <?php
                $menuItems = [
                    [
                        'href' => 'index.php',
                        'icon' => 'fa-regular fa-clone',
                        'title' => 'Панель для печати',
                        'description' => 'Печать кодов маркировки'
                    ],
                    [
                        'href' => 'history.php',
                        'icon' => 'fa-regular fa-map',
                        'title' => 'История',
                        'description' => 'Посмотреть историю печати'
                    ],
                    [
                        'href' => 'stats.php',
                        'icon' => 'fa-regular fa-chart-bar',
                        'title' => 'Статистика',
                        'description' => 'Статистика всех распечатанных кодов'
                    ]
                ];

                foreach ($menuItems as $item) : ?>
                    <li>
                        <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>">
                            <i class="<?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                            <div class="menu-title"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="menu-description"><?= htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8') ?></div>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <a href="logout.php" class="logout-link">Выход из аккаунта<i class="fa-solid fa-arrow-right-from-bracket"></i></a>
        </div>
    </nav>
<?php endif; ?>