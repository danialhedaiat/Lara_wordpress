(function($){
    'use strict';

    function cleanText(v){
        return String(v || '').replace(/[\u200c\u200f\u202a-\u202e]/g,'').replace(/ي/g,'ی').replace(/ك/g,'ک').replace(/[\s_\-]+/g,'').toLowerCase();
    }

    function selectedText($el){
        if (!$el.length) return '';
        if ($el.is('select')) return $el.find('option:selected').text() || '';
        return $el.val() || '';
    }

    function addressFields(){
        var different = $('#ship-to-different-address-checkbox').is(':checked');
        var prefix = different ? 'shipping' : 'billing';
        return {
            state: $('#' + prefix + '_state'),
            city: $('#' + prefix + '_city')
        };
    }

    function isTehranState($state){
        var value = cleanText($state.val());
        var text = cleanText(selectedText($state));
        var known = ['تهران','tehran','thr','teh','ir07','07'];
        return known.indexOf(value) !== -1 || known.indexOf(text) !== -1 || text.indexOf('تهران') !== -1 || text.indexOf('tehran') !== -1;
    }

    function isTehranCity($city){
        var value = cleanText($city.val());
        var text = cleanText(selectedText($city));
        var all = [value, text];
        for (var i=0;i<all.length;i++) {
            if (all[i] === 'تهران' || all[i] === 'شهرتهران' || all[i] === 'tehran' || all[i] === 'tehrancity') return true;
        }
        return text.indexOf('شهرتهران') !== -1;
    }

    function locationMode(){
        var f = addressFields();
        if (!f.state.length || !isTehranState(f.state)) return 'none';
        var cityText = cleanText(selectedText(f.city));
        var cityVal = cleanText(f.city.val());
        if (!cityText && !cityVal) return 'pending';
        return isTehranCity(f.city) ? 'tehran' : 'none';
    }

    function faDigits(v){
        return String(v).replace(/0/g,'۰').replace(/1/g,'۱').replace(/2/g,'۲').replace(/3/g,'۳').replace(/4/g,'۴').replace(/5/g,'۵').replace(/6/g,'۶').replace(/7/g,'۷').replace(/8/g,'۸').replace(/9/g,'۹');
    }

    function slotLabel(slot){
        var p = String(slot || '').split('-');
        return p.length === 2 ? faDigits(p[0] + ' تا ' + p[1]) : faDigits(slot);
    }

    function resetSelection(){
        $('.tdt-day').removeClass('is-selected');
        $('#tdt_delivery_date,#tdt_delivery_jalali,#tdt_delivery_slot').val('');
        $('#tdt-time-buttons').empty();
    }

    function renderSlots($day){
        var mode = $('#tdt_location_mode').val();
        var raw = $day.attr('data-slots') || '[]';
        var slots = [];
        try { slots = JSON.parse(raw); } catch(e) { slots = []; }
        var $wrap = $('#tdt-time-buttons').empty();
        $('#tdt_delivery_slot').val('');
        if (mode !== 'tehran') return;
        if (!slots.length) {
            $('<div/>', {'class':'tdt-no-time', text:'برای این تاریخ بازه زمانی آزادی وجود ندارد.'}).appendTo($wrap);
            return;
        }
        if (slots.length === 1) {
            $('<div/>', {
                'class':'tdt-single-slot-note',
                text:'فقط همین بازه برای این روز فعال است؛ برای ادامه حتماً روی آن بزنید.'
            }).appendTo($wrap);
        }
        $.each(slots, function(_, slot){
            $('<button/>', {
                type:'button',
                'class':'tdt-time-btn',
                'data-slot':slot,
                text:slotLabel(slot)
            }).appendTo($wrap);
        });
    }

    function selectDay($day){
        if ($day.hasClass('is-disabled')) return;
        $('.tdt-day').removeClass('is-selected');
        $day.addClass('is-selected');
        $('#tdt_delivery_date').val($day.data('date') || '');
        $('#tdt_delivery_jalali').val($day.data('jalali') || '');
        renderSlots($day);
    }

    function applyLocation(){
        var mode = locationMode();
        var $box = $('#tdt-checkout');
        if (!$box.length) return;
        $('#tdt_location_mode').val(mode === 'pending' ? 'none' : mode);
        $('.tdt-day').removeClass('is-disabled');

        if (mode === 'none') {
            $box.hide();
            resetSelection();
            return;
        }

        $box.show();
        if (mode === 'pending') {
            $('#tdt-location-note').text('برای نمایش انتخاب زمان، ابتدا شهر خود را در بخش آدرس انتخاب کنید.');
            $('.tdt-selector').hide();
            resetSelection();
            return;
        }

        $('.tdt-selector').show();
        $('#tdt-location-note').text((window.TDTFront && TDTFront.tehranText) || 'برای شهر تهران، انتخاب روز و بازه ساعت الزامی است.');
        $('.tdt-time-section').show();
        $('.tdt-day.tdt-no-slots').addClass('is-disabled');
        var $selected = $('.tdt-day.is-selected');
        if ($selected.length && $selected.hasClass('is-disabled')) resetSelection();
        if ($selected.length) renderSlots($selected);
    }

    function clearClientError(){
        $('#tdt-client-error').hide().text('');
        $('#tdt-checkout').removeClass('has-error');
    }

    function showClientError(message){
        var $box = $('#tdt-checkout');
        $('#tdt-client-error').text(message).show();
        $box.addClass('has-error');
        if ($box.length) {
            $('html,body').stop(true).animate({scrollTop: Math.max(0, $box.offset().top - 90)}, 250);
        }
    }

    function clientRequiredValid(){
        var $box = $('#tdt-checkout');
        if (!$box.length || !$box.is(':visible')) return true;
        var required = $box.attr('data-required') === 'yes' || (window.TDTFront && TDTFront.required === 'yes');
        if (!required) return true;

        var mode = $('#tdt_location_mode').val();
        if (mode !== 'tehran') return true;

        var date = $('#tdt_delivery_date').val();
        var slot = $('#tdt_delivery_slot').val();

        if (!date) {
            showClientError('لطفاً تاریخ ارسال سفارش را انتخاب کنید. بدون انتخاب تاریخ امکان پرداخت وجود ندارد.');
            return false;
        }
        if (!slot) {
            showClientError('لطفاً بازه ساعت تحویل را انتخاب کنید. بدون انتخاب بازه ساعت امکان پرداخت وجود ندارد.');
            return false;
        }
        clearClientError();
        return true;
    }

    $(document.body).on('click', '.tdt-day', function(){
        selectDay($(this));
        clearClientError();
    });

    $(document.body).on('click', '.tdt-time-btn', function(){
        $('.tdt-time-btn').removeClass('is-selected');
        $(this).addClass('is-selected');
        $('#tdt_delivery_slot').val($(this).data('slot') || '');
        clearClientError();
    });

    // WooCommerce classic checkout respects false here and will not start payment.
    $(document.body).on('checkout_place_order', function(){
        return clientRequiredValid();
    });

    $(document.body).on('change', '#billing_state,#billing_city,#shipping_state,#shipping_city,#ship-to-different-address-checkbox', function(){
        // با هر تغییر واقعی آدرس، انتخاب قبلی پاک می‌شود تا تاریخ/ساعت stale
        // به checkout بعدی یا دیتابیس منتقل نشود.
        resetSelection();
        clearClientError();
        applyLocation();
    });
    $(document.body).on('updated_checkout country_to_state_changed', applyLocation);
    $(function(){ setTimeout(applyLocation, 50); });
})(jQuery);
