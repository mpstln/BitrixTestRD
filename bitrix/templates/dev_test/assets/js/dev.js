// Регистрация register_handler.php
// перехватываем клик по кнопке "Регистрация" в модалке #modal-registration
$('.modal__submit--registration').click(function(e) {
    e.preventDefault();// отменяем стандартную перезагрузку страницы
 
    const form = $('#registration-form');
    let formData = form.serialize(); // собираем поля email=...&password=...

    // удаляем старые сообщения об ошибках от сервера перед новым запросом
    form.find('.server-error-message').remove();

    $.ajax({
        url: '/ajax/register_handler.php',
        type: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                // если Битрикс авторизовал пользователя — перезагружаем страницу,
                // чтобы header.php перерисовал шапку (заменил иконку входа на кнопку "Выйти" и подставил данные в формы)
                location.reload(); 
            } else {
                // выводим ошибки под соответствующими полями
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

// Вход login_handler.php
// перехватываем клик по кнопке "Войти" в модалке #modal-login
$('.modal__submit--login').click(function(e) {
    e.preventDefault();// отменяем стандартную перезагрузку страницы
 
    const form = $('#login-form');
    let formData = form.serialize(); // собираем поля email=...&password=...

    // удаляем старые сообщения об ошибках от сервера перед новым запросом
    form.find('.server-error-message').remove();

    $.ajax({
        url: '/ajax/login_handler.php',
        type: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                // если Битрикс авторизовал пользователя — перезагружаем страницу,
                // чтобы header.php перерисовал шапку (заменил иконку входа на кнопку "Выйти" и подставил данные в формы)
                location.reload(); 
            } else {
                // выводим ошибки под соответствующими полями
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

// отправка формы обратной связи
$('#feedback-form').on('submit', function(e) {
    e.preventDefault();

    const form = $(this);
    const submitBtn = form.find('.modal__submit');
    form.find('.server-error-message').remove();
    form.find('.input-error').removeClass('input-error');

    // блокируем кнопку на время запроса, чтобы избежать двойной отправки
    submitBtn.prop('disabled', true).text('Отправка...');

    $.ajax({
        url: '/ajax/feedback_handler.php',
        type: 'POST',
        data: form.serialize(),
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                // заменяем поля формы сообщением об успешной отправке
                form.html('<p style="font-size: 1.125rem; padding: 20px 0;">Спасибо! Ваше сообщение отправлено.</p>');
            } else {
                submitBtn.prop('disabled', false).text('Отправить');
                // подсвечиваем поля с ошибками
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

// копирование Email в буфер обмена по клику в модалке контактов
$(document).on('click', '.js-copy-email', function(e) {
    e.preventDefault();
    const $link = $(this);
    const email = $link.data('email');

    navigator.clipboard.writeText(email).then(function() {
        $link.text('Скопировано!');
        setTimeout(() => {
            $link.text(email); // возвращаем исходный текст через 1.5 сек
        }, 1500);
    }).catch(function(err) {
        console.error('Ошибка копирования: ', err);
    });
});

// обновление поиска /search
// слушаем ввод символов в строку поиска на странице
let pageSearchTimer = null;
$(document).on('input', '.search-page__input', function() {
    // сбрасываем предыдущий таймер, пока пользователь продолжает печатать
    clearTimeout(pageSearchTimer);
    const query = $(this).val().trim();

    // ждем 300 мс после последнего нажатия клавиши, чтобы не спамить сервер на каждую букву
    pageSearchTimer = setTimeout(function() {
        const url = '/search/?q=' + encodeURIComponent(query);

        // обновляем адресную строку браузера без перезагрузки страницы (HTML5 History API)
        window.history.replaceState(null, '', url);

        // загружаем HTML обновленной страницы /search/?q=... в фоне
        fetch(url)
            .then(res => res.text())
            .then(html => {
                // парсим полученную HTML-строку в виртуальный DOM
                const doc = new DOMParser().parseFromString(html, 'text/html');

                // вырезаем из ответа только новый заголовок и новую сетку товаров
                const newTitle = doc.querySelector('.search-page__title');
                const newGrid = doc.querySelector('.products-list, .search-page__empty');
                const currentGrid = document.querySelector('.search-page .products-list, .search-page .search-page__empty');

                // заменяем заголовок и сетку на текущей странице, не трогая фокус в поле ввода
                if (newTitle) document.querySelector('.search-page__title').innerHTML = newTitle.innerHTML;
                if (newGrid && currentGrid) currentGrid.replaceWith(newGrid);
            });
    }, 300);
});