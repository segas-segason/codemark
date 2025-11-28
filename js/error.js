document.addEventListener('DOMContentLoaded', function() {
    var errorBox = document.querySelector('.error-message');
    if (errorBox) {
        setTimeout(function() {
            errorBox.classList.remove('visible');
        }, 5000);
    }
});