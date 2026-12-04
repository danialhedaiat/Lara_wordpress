jQuery(function ($) {
    $('.aldypay-refund-btn').on('click', function () {
        var btn = $(this);
        var spinner = btn.siblings('.spinner');
        var msg = btn.siblings('.aldypay-refund-msg');
        var orderId = btn.data('order-id');

        if (!confirm('آیا از انجام مرجوعی اطمینان دارید؟')) return;

        btn.prop('disabled', true);
        spinner.show();
        msg.hide().removeClass('success error');

        $.post(aldypayAdmin.ajaxUrl, {
            action: 'aldypay_do_refund',
            order_id: orderId,
            nonce: aldypayAdmin.nonce
        }, function (response) {
            spinner.hide();
            if (response.success) {
                msg.text('\u2705 ' + response.data.message).addClass('success').show();
                btn.remove();
            } else {
                msg.text(response.data.message).addClass('error').show();
                btn.prop('disabled', false);
            }
        });
    });
});
