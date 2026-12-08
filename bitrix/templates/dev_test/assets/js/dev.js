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