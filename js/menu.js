document.addEventListener('DOMContentLoaded', function () {
    const menuButton = document.getElementById('menu-button');
    const menuIcon = document.getElementById('menu-icon');
    const menu = document.getElementById('menu');
    let isAnimating = false; // Флаг блокировки

    menuButton.addEventListener('click', function () {
        if (isAnimating) return; // Если идет анимация, игнорируем нажатие

        if (menu.classList.contains('open')) {
            isAnimating = true; // Устанавливаем флаг при начале закрытия
            menu.classList.remove('open');
            menu.classList.add('close');

            menu.addEventListener('animationend', () => {
                menu.classList.remove('close');
                menu.style.display = 'none'; // Скрываем меню после завершения анимации закрытия
                isAnimating = false; // Сбрасываем флаг после завершения анимации
            }, { once: true });

            menuIcon.classList.remove('fa-times');
            menuIcon.classList.add('fa-bars');
        } else {
            isAnimating = true; // Устанавливаем флаг при начале открытия
            menu.style.display = 'flex'; // Показываем меню перед началом анимации открытия
            menu.classList.remove('close');
            menu.classList.add('open');

            menu.addEventListener('animationend', () => {
                isAnimating = false; // Сбрасываем флаг после завершения анимации
            }, { once: true });

            menuIcon.classList.remove('fa-bars');
            menuIcon.classList.add('fa-times');
        }
    });
});
