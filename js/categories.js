// Функция для загрузки категорий с сервера
function loadCategories(ipId) {
    // Проверка, что ipId не пустой
    if (!ipId) {
        updateCategorySelect([], 'Выберите ИП'); // Очищаем список категорий, если ИП не выбран
        return;
    }

    // Выполняем fetch-запрос на сервер с CSRF-защитой
    fetch('load_categories.php?name_ip=' + encodeURIComponent(ipId), {
        method: 'GET',
        headers: {
            'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').getAttribute('content')  // Добавляем CSRF-токен
        }
    })
        .then(response => {
            if (!response.ok) {
                throw new Error('Ошибка сети');
            }
            return response.json(); // Парсим ответ в JSON
        })
        .then(data => {
            if (data.success && Array.isArray(data.categories) && data.categories.length > 0) {
                updateCategorySelect(data.categories); // Обновляем список категорий, если есть данные
            } else {
                updateCategorySelect([], 'Категории не найдены'); // Обработка отсутствия категорий
            }
        })
        .catch(error => {
            console.error('Ошибка:', error); // Логируем ошибку
            updateCategorySelect([], 'Ошибка загрузки категорий'); // Показываем сообщение об ошибке
        });
}

// Функция для обновления списка категорий в селекте
function updateCategorySelect(categories, message) {
    const categorySelect = document.getElementById('category');
    categorySelect.innerHTML = ''; // Очищаем текущее содержимое селекта

    // Добавляем опцию по умолчанию
    const defaultOption = document.createElement('option');
    defaultOption.className = 'custom-option';
    defaultOption.value = '';
    defaultOption.disabled = true;
    defaultOption.selected = true;
    defaultOption.textContent = message || 'Выберите категорию';
    categorySelect.appendChild(defaultOption);

    // Если категории есть, добавляем их в список
    if (categories.length > 0) {
        const fragment = document.createDocumentFragment(); // Используем DocumentFragment для повышения производительности
        categories.forEach(category => {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;
            fragment.appendChild(option);
        });
        categorySelect.appendChild(fragment); // Добавляем все опции из фрагмента
    }
}

// Функция для автоматической загрузки категорий при загрузке страницы
function autoLoadCategories() {
    const nameIpSelect = document.getElementById('name_ip');
    const selectedIpId = nameIpSelect.value;
    if (selectedIpId) {
        loadCategories(selectedIpId); // Автозагрузка категорий
    }
}

// Запуск функции автозагрузки категорий при полной загрузке DOM
document.addEventListener('DOMContentLoaded', autoLoadCategories);
