// Регистрация
$('.modal__submit--registration').click(function(e) {
    e.preventDefault();
 
    const form = $('#registration-form');
    let formData = form.serialize();

    form.find('.server-error-message').remove();

    $.ajax({
        url: '/ajax/register_handler.php',
        type: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                location.reload(); 
            } else {
                if (response.errors) {
                    for (let field in response.errors) {
                        let input = form.find(`[name="${field}"]`);
                        let errorMsg = $('<div class="error-message server-error-message"></div>').text(response.errors[field]);
                        input.addClass('input-error').after(errorMsg);
                    }
                }
            }
        },
        error: function(xhr, status, error) {
            console.error("Ошибка запроса: ", error);
        }
    });
});

// Вход
$('.modal__submit--login').click(function(e) {
    e.preventDefault();
 
    const form = $('#login-form');
    let formData = form.serialize();

    form.find('.server-error-message').remove();

    $.ajax({
        url: '/ajax/login_handler.php',
        type: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                location.reload(); 
            } else {
                if (response.errors) {
                    for (let field in response.errors) {
                        let input = form.find(`[name="${field}"]`);
                        let errorMsg = $('<div class="error-message server-error-message"></div>').text(response.errors[field]);
                        input.addClass('input-error').after(errorMsg);
                    }
                }
            }
        },
        error: function(xhr, status, error) {
            console.error("Ошибка запроса: ", error);
        }
    });
});

// Обратная связь
$('#feedback-form').on('submit', function(e) {
    e.preventDefault();

    const form = $(this);
    const submitBtn = form.find('.modal__submit');
    form.find('.server-error-message').remove();
    form.find('.input-error').removeClass('input-error');

    submitBtn.prop('disabled', true).text('Отправка...');

    $.ajax({
        url: '/ajax/feedback_handler.php',
        type: 'POST',
        data: form.serialize(),
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                form.html('<p style="font-size: 1.125rem; padding: 20px 0;">Спасибо! Ваше сообщение отправлено.</p>');
            } else {
                submitBtn.prop('disabled', false).text('Отправить');
                if (response.errors) {
                    for (let field in response.errors) {
                        const input = form.find(`[name="${field}"]`);
                        const errorMsg = $('<div class="error-message server-error-message"></div>').text(response.errors[field]);
                        input.addClass('input-error').after(errorMsg);
                    }
                }
            }
        },
        error: function(xhr) {
            submitBtn.prop('disabled', false).text('Отправить');
            alert('Ошибка отправки: ' + xhr.status);
        }
    });
});

// Копировать Email
$(document).on('click', '.js-copy-email', function(e) {
    e.preventDefault();
    const $link = $(this);
    const email = $link.data('email');

    navigator.clipboard.writeText(email).then(function() {
        $link.text('Скопировано!');
        setTimeout(() => {
            $link.text(email);
        }, 1500);
    }).catch(function(err) {
        console.error('Ошибка копирования: ', err);
    });
});

// Обновление поиска /search
let pageSearchTimer = null;
$(document).on('input', '.search-page__input', function() {
    clearTimeout(pageSearchTimer);
    const query = $(this).val().trim();

    pageSearchTimer = setTimeout(function() {
        const url = '/search/?q=' + encodeURIComponent(query);
        window.history.replaceState(null, '', url);

        fetch(url)
            .then(res => res.text())
            .then(html => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newTitle = doc.querySelector('.search-page__title');
                const newGrid = doc.querySelector('.products-list, .search-page__empty');
                const currentGrid = document.querySelector('.search-page .products-list, .search-page .search-page__empty');

                if (newTitle) document.querySelector('.search-page__title').innerHTML = newTitle.innerHTML;
                if (newGrid && currentGrid) currentGrid.replaceWith(newGrid);
            });
    }, 300);
});