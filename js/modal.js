document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('delete-confirmation-modal');
    let deleteForm = null;

    // Показать модальное окно и сохранить форму для удаления
    function showModal(form) {
        deleteForm = form;
        modal.classList.remove('closing'); // Удаляем класс closing если он был добавлен
        modal.classList.add('active'); // Добавляем класс active для показа модального окна
    }

    // Закрыть модальное окно
    function closeModal() {
        modal.classList.add('closing'); // Добавляем класс closing для запуска анимации закрытия
        modal.addEventListener('animationend', () => {
            modal.classList.remove('active'); // Удаляем класс active после завершения анимации закрытия
            modal.classList.remove('closing'); // Удаляем класс closing для предотвращения повторной анимации
        }, {
            once: true
        }); // Обработчик срабатывает один раз
    }

    // Обработчик нажатия кнопки "Удалить"
    document.getElementById('confirm-delete').addEventListener('click', function () {
        if (deleteForm) {
            deleteForm.submit(); // Отправить форму
        }
        closeModal(); // Закрыть модальное окно
    });

    // Обработчик нажатия кнопки "Отмена"
    document.getElementById('cancel-delete').addEventListener('click', closeModal);

    // Экспорт функции showModal в глобальную область видимости
    window.confirmDelete = function (printJobId) {
        const form = document.getElementById('deleteForm_' + printJobId);
        showModal(form);
    };
});