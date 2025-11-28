function validateForm(event) {
    var pageRangeField = document.getElementById("page_range");
    if (!pageRangeField) {
        // Передача ошибки на сервер
        fetch('set_validation_error.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'error_message=Элемент page_range не найден'
        }).then(response => {
            if (response.ok) {
                window.location.reload();
            }
        });
        event.preventDefault();
        return false;
    }
    var pageRange = pageRangeField.value;
    if (!/^[1-9]\d*$/.test(pageRange)) {
        // Передача ошибки на сервер
        fetch('set_validation_error.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'error_message=Неверный формат ввода страниц. Укажите положительные целые числа.'
        }).then(response => {
            if (response.ok) {
                window.location.reload();
            }
        });
        event.preventDefault();
        return false;
    }
    return true;
}

window.onload = function() {
    if (window.shouldResetPageRange) {
        var pageRangeField = document.getElementById("page_range");
        if (pageRangeField) {
            pageRangeField.value = "";
        }
    }
    if (window.shouldResetCategory) {
        var categoryField = document.getElementById("category");
        if (categoryField) {
            categoryField.selectedIndex = 0;
        }
    }
}