jQuery(document).ready(function ($) {
    var mapEnabled = window.boomCheckoutConfig.mapEnabled;
    var mapProvider = window.boomCheckoutConfig.mapProvider || 'leaflet';
    var mapApiKey = window.boomCheckoutConfig.mapApiKey || '';
    var defaultLat = window.boomCheckoutConfig.defaultLat;
    var defaultLng = window.boomCheckoutConfig.defaultLng;
    var defaultZoom = window.boomCheckoutConfig.defaultZoom;
    var noAddressMsg = window.boomCheckoutConfig.noAddressMsg;
    var isLoggedIn = window.boomCheckoutConfig.isLoggedIn;
    var customFieldLabels = window.boomCheckoutConfig.customFieldLabels;
    var restUrl = (window.boomCheckoutConfig.restUrl || '/wp-json/boom/v1/').replace(/\/$/, '');
    var citiesValueIndex = parseInt(window.boomCheckoutConfig.citiesValueIndex, 10) || 0;
    var citiesFallbackUrl = window.boomCheckoutConfig.citiesFallbackUrl || '';

    /* ------------------------------------------------------------------
     * بارگذاری شهرها
     *
     * قبلاً اینجا به اکشن ایجکس `mahdiy_load_cities` درخواست زده می‌شد. آن اکشن
     * فقط در نسخه‌های قدیمی افزونه ووکامرس فارسی وجود داشت و در نسخه‌های جدید
     * حذف شده؛ روی آن سایت‌ها admin-ajax.php با کد ۴۰۰ و بدنه «0» پاسخ می‌داد و
     * لیست شهرها هرگز پر نمی‌شد.
     *
     * حالا سه لایه داریم و هیچ درخواست ایجکسی زده نمی‌شود:
     *   ۱) خود افزونه: با trigger('change') روی فیلد استان، هندلر افزونه لیست را می‌سازد.
     *   ۲) دیتای افزونه: تابع سراسری Persian_Woo_iranCities در همان صفحه.
     *   ۳) دیتای پشتیبان قالب: assets/js/boom-iran-cities.js که فقط در صورت نیاز لود می‌شود.
     * ------------------------------------------------------------------ */

    var boomFallbackRequest = null;

    // مقدار option هایی که «شهر واقعی» نیستند (placeholder افزونه و حالت خطا)
    function boomIsPlaceholderValue(val) {
        return val === '' || val === '0' || val === '-1' || typeof val === 'undefined';
    }

    function boomCountRealCities($city) {
        var count = 0;
        $city.find('option').each(function () {
            if (!boomIsPlaceholderValue($(this).val())) count++;
        });
        return count;
    }

    // فایل پشتیبان را فقط یک بار و فقط در صورت نبود دیتای افزونه لود می‌کند
    function boomEnsureCitiesData(callback) {
        if (typeof Persian_Woo_iranCities === 'function' || typeof window.Boom_iranCities === 'function') {
            callback();
            return;
        }
        if (!citiesFallbackUrl) {
            callback();
            return;
        }
        if (!boomFallbackRequest) {
            boomFallbackRequest = $.getScript(citiesFallbackUrl);
        }
        boomFallbackRequest.done(callback).fail(function () {
            console.error('Boom: بارگذاری فهرست پشتیبان شهرها ناموفق بود.');
            callback();
        });
    }

    // دیتای شهرها را از افزونه (اولویت) یا فایل پشتیبان قالب می‌گیرد
    function boomGetCitiesData(stateCode) {
        var source = null;
        if (typeof Persian_Woo_iranCities === 'function') {
            source = Persian_Woo_iranCities;
        } else if (typeof window.Boom_iranCities === 'function') {
            source = window.Boom_iranCities;
        }
        if (!source) return null;

        try {
            var cities = source(String(stateCode));
            return (cities && boomCitiesLength(cities)) ? cities : null;
        } catch (e) {
            console.error('Boom: خطا در خواندن فهرست شهرها', e);
            return null;
        }
    }

    // آرایه شهرها sparse است (اندیس‌ها ممکن است پیوسته نباشند)
    function boomCitiesLength(cities) {
        var n = 0;
        for (var j in cities) {
            if (cities[j] && cities[j].length) n++;
        }
        return n;
    }

    // ساخت option ها دقیقاً با همان قرارداد افزونه: مرتب‌سازی بر اساس نام،
    // placeholder با value="-1"، و value بر اساس citiesValueIndex
    function boomRenderCityOptions($city, cities) {
        var list = [];
        for (var j in cities) {
            if (cities[j] && cities[j].length) list.push(cities[j]);
        }
        list.sort(function (a, b) {
            if (a[0] === b[0]) return 0;
            return a[0] > b[0] ? 1 : -1;
        });

        var options = '<option value="-1">انتخاب کنید</option>';
        for (var i = 0; i < list.length; i++) {
            var value = typeof list[i][citiesValueIndex] !== 'undefined' ? list[i][citiesValueIndex] : list[i][0];
            options += '<option value="' + value + '">' + list[i][0] + '</option>';
        }

        $city.empty().append(options);
    }

    // منتظر می‌ماند تا هندلر خود افزونه فیلد شهر را پر کند
    function boomWaitForCities($city, callback) {
        var attempts = 0;
        var maxAttempts = 10; // ~۳ ثانیه

        if (boomCountRealCities($city) > 0) {
            callback(true);
            return;
        }

        var timer = setInterval(function () {
            attempts++;
            if (boomCountRealCities($city) > 0) {
                clearInterval(timer);
                callback(true);
            } else if (attempts >= maxAttempts) {
                clearInterval(timer);
                callback(false);
            }
        }, 300);
    }

    // انتخاب شهر در select: اول تطابق دقیق، بعد تطابق تقریبی
    function boomSetCityValue(cityName, $citySelect) {
        if (!$citySelect.is('select')) {
            $citySelect.val(cityName).trigger('change');
            return;
        }

        var cityFound = false;
        var cityValue = null;
        var matchedCityText = null;

        // جستجوی دقیق
        $citySelect.find('option').each(function () {
            var optText = $(this).text().trim();
            var optVal = $(this).val();

            if (optText === cityName || optVal === cityName) {
                cityValue = optVal;
                matchedCityText = optText;
                cityFound = true;
                return false;
            }
        });

        // اگر دقیق پیدا نشد، جستجوی شباهت
        if (!cityFound) {
            var normalizedCityName = cityName.replace(/\s+/g, '').toLowerCase();
            var bestMatch = null;
            var bestMatchScore = 0;

            $citySelect.find('option').each(function () {
                var optText = $(this).text().trim();
                var optVal = $(this).val();

                if (boomIsPlaceholderValue(optVal)) return;

                var normalizedOptText = optText.replace(/\s+/g, '').toLowerCase();

                // چک کردن شامل شدن
                if (normalizedOptText.indexOf(normalizedCityName) !== -1 || normalizedCityName.indexOf(normalizedOptText) !== -1) {
                    var score = Math.max(normalizedCityName.length, normalizedOptText.length) - Math.abs(normalizedCityName.length - normalizedOptText.length);

                    if (score > bestMatchScore) {
                        bestMatchScore = score;
                        bestMatch = { value: optVal, text: optText };
                    }
                }
            });

            if (bestMatch && bestMatchScore > cityName.length * 0.5) {
                cityValue = bestMatch.value;
                matchedCityText = bestMatch.text;
                cityFound = true;
            }
        }

        if (cityFound && cityValue) {
            $citySelect.val(cityValue).trigger('change');

            // برای select2
            if ($citySelect.hasClass('select2-hidden-accessible')) {
                $citySelect.trigger('change.select2');

                var $select2Container = $citySelect.next('.select2-container');
                if ($select2Container.length) {
                    $select2Container.find('.select2-selection__rendered').text(matchedCityText);
                }
            }
        } else {
            // شهر پیدا نشد - نمایش هشدار
            boomShowCityNotification('⚠️ شهر "' + cityName + '" در لیست شهرهای این استان یافت نشد. لطفاً شهر صحیح را انتخاب کنید.', 'error');
            $citySelect.val('-1').trigger('change');
        }
    }

    // تابع نمایش notification
    function boomShowCityNotification(message, type) {
        type = type || 'info';
        var bgColor = type === 'error' ? '#fee2e2' : '#dbeafe';
        var textColor = type === 'error' ? '#991b1b' : '#1e40af';
        var borderColor = type === 'error' ? '#fca5a5' : '#93c5fd';

        var $notification = $('<div class="boom-city-notification" style="position: fixed; top: 20px; right: 20px; background: ' + bgColor + '; color: ' + textColor + '; padding: 16px 20px; border-radius: 12px; border: 1px solid ' + borderColor + '; box-shadow: 0 4px 6px rgba(0,0,0,0.1); z-index: 10000; max-width: 400px; font-size: 14px; line-height: 1.5;">' + message + '</div>');

        $('body').append($notification);

        setTimeout(function () {
            $notification.fadeOut(300, function () {
                $(this).remove();
            });
        }, 5000);
    }

    /**
     * فیلد شهرِ نوع داده‌شده (billing / shipping) را برای استان انتخابی پر می‌کند
     * و در صورت وجود cityName آن را انتخاب می‌کند.
     */
    function boomPopulateCities(type, stateCode, cityName) {
        var $state = $('#' + type + '_state');
        var $city = $('#' + type + '_city');

        if (!$city.length) return;

        // اگر فیلد شهر متنی است (افزونه غیرفعال یا کشور غیر ایران) فقط مقدار را بگذار
        if (!$city.is('select')) {
            if (cityName) $city.val(cityName).trigger('change').trigger('input');
            return;
        }

        // لایه ۱ — بگذار خود افزونه لیست را بسازد (سازگار با هر شخصی‌سازی سمت سایت)
        if ($state.length && stateCode) {
            $state.val(stateCode);
            if ($state.hasClass('select2-hidden-accessible')) {
                $state.trigger('change.select2');
            }
            $state.trigger('change');
        }

        boomWaitForCities($city, function (populated) {
            if (populated) {
                if (cityName) boomSetCityValue(cityName, $city);
                return;
            }

            // لایه ۲ و ۳ — دیتای افزونه، وگرنه فایل پشتیبان قالب
            boomEnsureCitiesData(function () {
                var cities = boomGetCitiesData(stateCode);
                if (!cities) {
                    $city.empty().append('<option value="">خطا در بارگذاری شهرها</option>');
                    console.error('Boom: فهرست شهرهای استان «' + stateCode + '» در دسترس نیست.');
                    return;
                }
                boomRenderCityOptions($city, cities);
                if (cityName) boomSetCityValue(cityName, $city);
            });
        });
    }

    var boomMap = null;
    var boomMarker = null;
    var selectedLat = null;
    var selectedLng = null;
    var selectedAddress = null;

    // تابع نمایش/مخفی کردن loading برای فیلدها
    function showFieldsLoading(show) {
        var $billingFields = $('.woocommerce-billing-fields__field-wrapper');

        if (show) {
            // اضافه کردن overlay با loading
            if (!$('#boom-fields-loading').length) {
                $billingFields.css('position', 'relative');
                $billingFields.append('<div id="boom-fields-loading" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255,255,255,0.9); display: flex; align-items: center; justify-content: center; z-index: 999; border-radius: 12px;"><div style="text-align: center;"><div style="width: 40px; height: 40px; border: 3px solid #f3f3f3; border-top: 3px solid #000; border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 12px;"></div><p style="color: #666; font-size: 14px;">در حال بارگذاری آدرس...</p></div></div>');
                // اضافه کردن CSS animation و استایل label
                if (!$('#boom-loading-style').length) {
                    $('head').append('<style id="boom-loading-style">@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } } .woocommerce-billing-fields .form-row.woocommerce-validated label .required { color: inherit !important; }</style>');
                }
            }
        } else {
            $('#boom-fields-loading').remove();
        }
    }

    // Fill empty required fields before checkout validation
    $('form.checkout').on('checkout_place_order', function () {
        if (window.boomSelectedAddress) {
            var addr = window.boomSelectedAddress;
            var $address = $('#billing_address_1');
            var $phone = $('#billing_phone');
            var $city = $('#billing_city');
            var $state = $('#billing_state');

            // Force fill address if empty
            if ($address.length && !$address.val() && addr.address) {
                $address.val(addr.address).trigger('change').trigger('input');
            }
            // Force fill phone if empty
            if ($phone.length && !$phone.val() && addr.phone) {
                var phone = addr.phone.toString().replace(/[^\d]/g, '');
                if (phone.length === 10 && phone.charAt(0) === '9') {
                    phone = '0' + phone;
                }
                $phone.val(phone).trigger('change').trigger('input');
            }
            // Force fill city if empty
            if ($city.length && !$city.val() && addr.city) {
                if ($city.is('select')) {
                    var cityFound = false;
                    $city.find('option').each(function () {
                        var optText = $(this).text().trim();
                        if (optText.indexOf(addr.city) !== -1 || addr.city.indexOf(optText) !== -1) {
                            $city.val($(this).val()).trigger('change');
                            cityFound = true;
                            return false;
                        }
                    });
                    // اگر شهر پیدا نشد، گزینه جدید اضافه کن
                    if (!cityFound) {
                        $city.append('<option value="' + addr.city + '" selected>' + addr.city + '</option>');
                        $city.trigger('change');
                    }
                } else {
                    $city.val(addr.city).trigger('change').trigger('input');
                }
            }
            // Force fill state if empty
            if ($state.length && !$state.val() && addr.state) {
                if ($state.is('select')) {
                    var stateFound = false;
                    $state.find('option').each(function () {
                        var optText = $(this).text().trim();
                        if (optText.indexOf(addr.state) !== -1 || addr.state.indexOf(optText) !== -1) {
                            $state.val($(this).val()).trigger('change');
                            stateFound = true;
                            return false;
                        }
                    });
                    // اگر استان پیدا نشد، گزینه جدید اضافه کن
                    if (!stateFound) {
                        $state.append('<option value="' + addr.state + '" selected>' + addr.state + '</option>');
                        $state.trigger('change');
                    }
                } else {
                    $state.val(addr.state).trigger('change').trigger('input');
                }
            }

            // حذف کلاس‌های خطای validation افزونه ووکامرس فارسی
            $address.removeClass('woocommerce-invalid woocommerce-invalid-required-field');
            $address.closest('.form-row').removeClass('woocommerce-invalid woocommerce-invalid-required-field');

            // حذف پیام‌های خطای مربوط به آدرس
            $('.woocommerce-error li, .woocommerce-NoticeGroup-checkout .woocommerce-error li').each(function () {
                var errorText = $(this).text();
                if (errorText.indexOf('آدرس') !== -1 || errorText.indexOf('address') !== -1) {
                    $(this).remove();
                }
            });
        }
        return true;
    });

    // بعد از updated_checkout، دوباره استان/شهر رو set کن
    $(document.body).on('updated_checkout', function () {
        if (window.boomSelectedAddress && window.boomSelectedAddress.state) {
            var addr = window.boomSelectedAddress;

            setTimeout(function () {
                var $billingState = $('#billing_state');
                var $billingCity = $('#billing_city');

                var currentStateVal = $billingState.val();
                var currentCityVal = $billingCity.val();


                // اگر استان خالی هست، دوباره set کن
                if (!currentStateVal) {

                    // پیدا کردن state value
                    var stateValue = null;
                    $billingState.find('option').each(function () {
                        if ($(this).text().trim() === addr.state) {
                            stateValue = $(this).val();
                            return false;
                        }
                    });

                    if (stateValue) {
                        boomPopulateCities('billing', stateValue, addr.city);
                    }
                } else if (!currentCityVal && addr.city) {
                    // اگر استان هست ولی شهر خالیه
                    boomPopulateCities('billing', currentStateVal, addr.city);
                }
            }, 150);
        }
    });

    $('#boom-select-address-btn, #boom-change-address-btn').click(function () {
        $('#boom-address-popup').removeClass('hidden').addClass('flex');
        loadUserAddresses();
    });

    $('#boom-close-address-popup').click(function () {
        $('#boom-address-popup').removeClass('flex').addClass('hidden');
    });

    $('#boom-address-popup').click(function (e) {
        if (e.target === this) {
            $(this).removeClass('flex').addClass('hidden');
        }
    });

    function loadUserAddresses() {
        $.ajax({
            url: restUrl + '/addresses',
            method: 'GET',
            credentials: 'include',
            xhrFields: { withCredentials: true },
            success: function (response) {
                if (response.success && response.addresses.length > 0) {
                    renderAddressList(response.addresses);
                } else {
                    $('#boom-address-list').html('<div class="boom-empty"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg><p>' + noAddressMsg + '</p></div>');
                }
            },
            error: function () {
                $('#boom-address-list').html('<div class="boom-empty is-error"><p>خطا در بارگذاری آدرس‌ها</p></div>');
            }
        });
    }

    function boomEsc(v) {
        return $('<div>').text(v == null ? '' : String(v)).html();
    }

    function renderAddressList(addresses) {
        var html = '';
        addresses.forEach(function (addr) {
            html += '<div class="boom-address-item' + (addr.is_default ? ' is-default' : '') + '" role="button" tabindex="0" data-address=\'' + JSON.stringify(addr).replace(/'/g, '&#39;') + '\'>';
            html += '<span class="boom-address-item__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></span>';
            html += '<div class="boom-address-item__body"><div class="boom-address-item__title">' + boomEsc(addr.title);
            if (addr.is_default) html += '<span class="boom-badge">پیش‌فرض</span>';
            html += '</div><p class="boom-address-item__meta">' + boomEsc(addr.state) + ' • ' + boomEsc(addr.city) + '</p>';
            html += '<p class="boom-address-item__line">' + boomEsc(addr.address) + '</p>';
            if (addr.phone) html += '<p class="boom-address-item__phone" dir="ltr">' + boomEsc(addr.phone) + '</p>';
            html += '</div><button type="button" class="boom-delete-address boom-icon-btn is-danger" aria-label="حذف آدرس" data-id="' + boomEsc(addr.id) + '"><svg class="pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg></button></div>';
        });
        $('#boom-address-list').html(html);
    }

    // انتخاب آدرس با کیبورد
    $(document).on('keydown', '.boom-address-item', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            $(this).trigger('click');
        }
    });

    $(document).on('click', '.boom-address-item', function (e) {
        if ($(e.target).closest('.boom-delete-address').length) {
            return;
        }
        var addr = $(this).data('address');
        selectedAddress = addr;
        fillAddressFields(addr);
        if (isLoggedIn) {
            showAddressPreview(addr);
        }
        $('#boom-address-popup').removeClass('flex').addClass('hidden');
    });

    function showAddressPreview(addr) {
        $('#boom-preview-title').text(addr.title);
        var rows = [];
        var row = function (label, value, ltr) {
            if (value) rows.push('<div class="boom-kv"><span>' + boomEsc(label) + '</span><strong' + (ltr ? ' dir="ltr"' : '') + '>' + boomEsc(value) + '</strong></div>');
        };
        row('گیرنده', ((addr.first_name || '') + ' ' + (addr.last_name || '')).trim());
        row('نشانی', [addr.state, addr.city, addr.address].filter(Boolean).join('، '));
        row('کد پستی', addr.postcode, true);
        row('تلفن', addr.phone, true);
        row('ایمیل', addr.email, true);
        row('شرکت', addr.company);
        if (addr.custom_fields && typeof addr.custom_fields === 'object') {
            $.each(addr.custom_fields, function (fieldName, fieldValue) {
                if (fieldValue && fieldValue !== '0') {
                    row(customFieldLabels[fieldName] || fieldName, fieldValue === '1' ? 'بله' : fieldValue);
                }
            });
        }
        $('#boom-preview-details').html(rows.join(''));
        $('#boom-address-preview').removeClass('hidden');
        $('#boom-select-address-container').addClass('hidden');
    }

    function fillCustomFields(customFields) {
        $.each(customFields, function (fieldName, fieldValue) {
            var fieldSelector = 'boom_custom_' + fieldName;
            var field = document.getElementById(fieldSelector);
            var $radioFields = $('input[name="' + fieldSelector + '"][type="radio"]');
            if (!field && $radioFields.length === 0) {
                return;
            }
            if ($radioFields.length > 0) {
                $radioFields.filter('[value="' + fieldValue + '"]').prop('checked', true);
            } else if (field.type === 'checkbox') {
                field.checked = (fieldValue === '1' || fieldValue === true);
            } else if (field.tagName === 'SELECT') {
                field.value = fieldValue;
            } else if (field.tagName === 'TEXTAREA') {
                field.value = fieldValue;
            } else {
                field.value = fieldValue;
            }
        });
    }

    function fillAddressFields(addr) {
        // نمایش loading
        showFieldsLoading(true);

        // Set country first (default to IR)
        var $billingCountry = $('#billing_country');
        if ($billingCountry.length) {
            var countryVal = addr.country || 'IR';
            $billingCountry.val(countryVal).trigger('change');
        }

        // Fill basic fields
        if (addr.first_name) $('#billing_first_name').val(addr.first_name).trigger('change');
        if (addr.last_name) $('#billing_last_name').val(addr.last_name).trigger('change');
        if (addr.email) $('#billing_email').val(addr.email).trigger('change');
        if (addr.company) $('#billing_company').val(addr.company).trigger('change');

        // Set state and wait for WooCommerce to load cities
        setTimeout(function () {
            var $billingState = $('#billing_state');
            if (addr.state && $billingState.length) {

                if ($billingState.is('select')) {
                    // Find state in dropdown - جستجوی دقیق‌تر
                    var stateFound = false;
                    var stateValue = null;

                    $billingState.find('option').each(function () {
                        var optText = $(this).text().trim();
                        var optVal = $(this).val();

                        // مقایسه با text و value
                        if (optText === addr.state || optVal === addr.state) {
                            stateValue = optVal;
                            stateFound = true;
                            return false;
                        }
                    });

                    if (stateFound && stateValue) {

                        // Update select2 display for state
                        if ($billingState.hasClass('select2-hidden-accessible')) {
                            var selectedStateText = $billingState.find('option[value="' + stateValue + '"]').text();
                            var $stateSelect2Container = $billingState.next('.select2-container');
                            if ($stateSelect2Container.length) {
                                $stateSelect2Container.find('.select2-selection__rendered').text(selectedStateText);
                            }
                        }

                        // بارگذاری شهرها: افزونه ← دیتای افزونه ← فهرست پشتیبان قالب
                        boomPopulateCities('billing', stateValue, addr.city);
                    } else {
                        $billingState.append('<option value="' + addr.state + '" selected>' + addr.state + '</option>');
                        $billingState.trigger('change');

                        // برای manual state هم شهر رو set کن
                        boomPopulateCities('billing', addr.state, addr.city);
                    }
                } else {
                    boomPopulateCities('billing', addr.state, addr.city);
                }
            }
        }, 300);

        // Set remaining fields
        if (addr.address) $('#billing_address_1').val(addr.address);
        if (addr.postcode) $('#billing_postcode').val(addr.postcode);
        if (addr.phone) {
            var phone = addr.phone.toString().replace(/[^\d]/g, '');
            if (phone.length === 10 && phone.charAt(0) === '9') phone = '0' + phone;
            if (phone.length === 12 && phone.substring(0, 2) === '98') phone = '0' + phone.substring(2);
            $('#billing_phone').val(phone);
        }

        // Store address data BEFORE triggering update
        window.boomSelectedAddress = addr;

        // فقط یک بار trigger کن و بعد از تمام شدن set کردن فیلدها
        setTimeout(function () {
            $(document.body).trigger('update_checkout');

            // خاموش کردن loading بعد از اتمام
            setTimeout(function () {
                showFieldsLoading(false);
            }, 1000);
        }, 800);

        if (addr.custom_fields && typeof addr.custom_fields === 'object') {
            window.boomPendingCustomFields = addr.custom_fields;
            fillCustomFields(addr.custom_fields);
            setTimeout(function () {
                if (window.boomPendingCustomFields) {
                    fillCustomFields(window.boomPendingCustomFields);
                }
            }, 500);
            setTimeout(function () {
                if (window.boomPendingCustomFields) {
                    fillCustomFields(window.boomPendingCustomFields);
                }
            }, 1000);
            setTimeout(function () {
                if (window.boomPendingCustomFields) {
                    fillCustomFields(window.boomPendingCustomFields);
                }
            }, 2000);
        }

        if (addr.latitude && addr.longitude && mapEnabled) {
            $('#boom_location_lat').val(addr.latitude);
            $('#boom_location_lng').val(addr.longitude);
            selectedLat = addr.latitude;
            selectedLng = addr.longitude;
            $('#boom-map-select-container').addClass('hidden');
            $('#boom-map-preview-container').removeClass('hidden');
            setTimeout(function () {
                if (typeof L !== 'undefined') {
                    var miniMapEl = document.getElementById('boom-mini-map');
                    if (miniMapEl && miniMapEl._leaflet_id) {
                        var existingMap = L.map._instances ? L.map._instances[miniMapEl._leaflet_id] : null;
                    }
                    if (!miniMapEl._leaflet_id) {
                        var miniMap = L.map('boom-mini-map', {
                            zoomControl: false,
                            dragging: false,
                            scrollWheelZoom: false
                        }).setView([addr.latitude, addr.longitude], 15);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: ''
                        }).addTo(miniMap);
                        L.marker([addr.latitude, addr.longitude]).addTo(miniMap);
                    }
                }
            }, 200);
        }
    }

    $(document).on('click', '.boom-delete-address', function (e) {
        e.stopPropagation();
        e.preventDefault();
        var id = $(this).data('id');
        if (confirm('آیا از حذف این آدرس مطمئن هستید؟')) {
            $.ajax({
                url: restUrl + '/addresses/' + id,
                method: 'DELETE',
                xhrFields: { withCredentials: true },
                success: function (response) {
                    loadUserAddresses();
                },
                error: function (xhr, status, error) {
                    alert('خطا در حذف آدرس');
                }
            });
        }
    });

    $('#boom-add-new-address').click(function () {
        clearNewAddressErrors();
        $('#boom-address-popup').removeClass('flex').addClass('hidden');
        $('#boom-new-address-popup').removeClass('hidden').addClass('flex');
    });

    function clearNewAddressError($field) {
        $field.removeClass('is-invalid').find('.boom-field__error').remove();
        $field.find('[aria-invalid]').removeAttr('aria-invalid');
    }

    function clearNewAddressErrors() {
        clearNewAddressError($('#boom-new-address-popup .boom-field.is-invalid'));
    }

    function isNewAddressFieldEmpty($el) {
        if ($el.is(':radio')) {
            return !$('#boom-new-address-popup input[type="radio"]').filter(function () {
                return this.name === $el.attr('name') && this.checked;
            }).length;
        }
        if ($el.is(':checkbox')) {
            return !$el.is(':checked');
        }
        return !$.trim($el.val() || '');
    }

    function validateNewAddress() {
        clearNewAddressErrors();
        var $first = null;
        $('#boom-new-address-popup').find('#new-address-title, [required], input[type="email"], input[type="number"]').each(function () {
            var $el = $(this);
            var $field = $el.closest('.boom-field');
            var message = '';
            if (this.required && isNewAddressFieldEmpty($el)) {
                message = 'این فیلد الزامی است';
            } else if (!$el.is('[readonly]') && $.trim($el.val() || '') && this.checkValidity && !this.checkValidity()) {
                message = 'مقدار وارد شده معتبر نیست';
            }
            if (!message || $field.hasClass('is-invalid')) {
                return;
            }
            $field.addClass('is-invalid').append($('<p class="boom-field__error"></p>').text(message));
            $el.attr('aria-invalid', 'true');
            if (!$first) {
                $first = $el;
            }
        });
        if ($first) {
            $first[0].scrollIntoView({ block: 'center', behavior: 'smooth' });
            $first.trigger('focus');
            return false;
        }
        return true;
    }

    $('#boom-new-address-popup').on('input change', '.boom-field.is-invalid input, .boom-field.is-invalid textarea, .boom-field.is-invalid select', function () {
        clearNewAddressError($(this).closest('.boom-field'));
    });

    $('#boom-close-new-address-popup').click(function () {
        $('#boom-new-address-popup').removeClass('flex').addClass('hidden');
    });

    $('#boom-new-address-popup').click(function (e) {
        if (e.target === this) {
            $(this).removeClass('flex').addClass('hidden');
        }
    });

    $('#boom-save-new-address').click(function () {
        var newAddress = {
            title: $('#new-address-title').val(),
            first_name: $('#new-address-fname').val(),
            last_name: $('#new-address-lname').val(),
            state: $('#new-address-state').val(),
            city: $('#new-address-city').val(),
            address: $('#new-address-address').val(),
            postcode: $('#new-address-postcode').val(),
            phone: $('#new-address-phone').val(),
            email: $('#new-address-email').val(),
            company: $('#new-address-company').val(),
            custom_fields: {}
        };
        $('.boom-custom-field-input').each(function () {
            var fieldName = $(this).data('field-name');
            var fieldValue;
            if ($(this).is(':checkbox')) {
                fieldValue = $(this).is(':checked') ? '1' : '0';
            } else if ($(this).is(':radio')) {
                if ($(this).is(':checked')) {
                    fieldValue = $(this).val();
                    newAddress.custom_fields[fieldName] = fieldValue;
                }
                return;
            } else {
                fieldValue = $(this).val();
            }
            if (fieldName) {
                newAddress.custom_fields[fieldName] = fieldValue;
            }
        });
        if (!validateNewAddress()) {
            return;
        }
        $.ajax({
            url: restUrl + '/addresses',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(newAddress),
            credentials: 'include',
            xhrFields: { withCredentials: true },
            success: function (response) {
                if (response.success) {
                    $('#boom-new-address-popup input, #boom-new-address-popup textarea, #boom-new-address-popup select').not(':radio, :checkbox').val('');
                    $('#boom-new-address-popup input[type="checkbox"], #boom-new-address-popup input[type="radio"]').prop('checked', false);
                    $('#boom-new-address-popup').removeClass('flex').addClass('hidden');
                    selectedAddress = response.address;
                    fillAddressFields(response.address);
                    if (isLoggedIn) {
                        showAddressPreview(response.address);
                    }
                }
            },
            error: function () {
                alert('خطا در ذخیره آدرس');
            }
        });
    });

    if (mapEnabled) {
        var miniMap = null;
        var miniMarker = null;

        $('#boom-open-map-btn, #boom-edit-location-btn').click(function () {
            $('#boom-map-popup').removeClass('hidden').addClass('flex');
            setTimeout(function () {
                initMap();
            }, 100);
        });

        $('#boom-close-map-popup').click(function () {
            $('#boom-map-popup').removeClass('flex').addClass('hidden');
        });

        $('#boom-map-popup').click(function (e) {
            if (e.target === this) {
                $(this).removeClass('flex').addClass('hidden');
            }
        });

        $('#boom-confirm-location').click(function () {
            if (selectedLat && selectedLng) {
                $('#boom_location_lat').val(selectedLat);
                $('#boom_location_lng').val(selectedLng);
                showMiniMap(selectedLat, selectedLng);
                $('#boom-map-popup').removeClass('flex').addClass('hidden');
            } else {
                alert('لطفا یک موقعیت روی نقشه انتخاب کنید');
            }
        });

        function initMap() {
            if (boomMap) {
                boomMap.invalidateSize();
                return;
            }

            if (mapProvider === 'neshan') {
                boomMap = new L.Map('boom-map-container', {
                    key: mapApiKey,
                    maptype: 'neshan',
                    poi: true,
                    traffic: false,
                    center: [defaultLat, defaultLng],
                    zoom: defaultZoom
                });
            } else {
                boomMap = L.map('boom-map-container').setView([defaultLat, defaultLng], defaultZoom);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap'
                }).addTo(boomMap);
            }

            boomMap.on('click', function (e) {
                selectedLat = e.latlng.lat;
                selectedLng = e.latlng.lng;
                if (boomMarker) {
                    boomMarker.setLatLng(e.latlng);
                } else {
                    boomMarker = L.marker(e.latlng).addTo(boomMap);
                }
                $('#boom-map-selected-address').text('موقعیت: ' + selectedLat.toFixed(6) + ', ' + selectedLng.toFixed(6));
            });
        }

        function showMiniMap(lat, lng) {
            $('#boom-map-select-container').addClass('hidden');
            $('#boom-map-preview-container').removeClass('hidden');

            if (mapProvider === 'neshan') {
                setTimeout(function () {
                    if (miniMap) {
                        miniMap.setView([lat, lng], 15);
                        if (miniMarker) {
                            miniMarker.setLatLng([lat, lng]);
                        } else {
                            miniMarker = L.marker([lat, lng]).addTo(miniMap);
                        }
                    } else {
                        miniMap = new L.Map('boom-mini-map', {
                            key: mapApiKey,
                            maptype: 'neshan',
                            poi: false,
                            traffic: false,
                            center: [lat, lng],
                            zoom: 15,
                            zoomControl: false,
                            dragging: false,
                            scrollWheelZoom: false
                        });
                        miniMarker = L.marker([lat, lng]).addTo(miniMap);
                    }
                }, 100);
            } else {
                setTimeout(function () {
                    if (miniMap) {
                        miniMap.setView([lat, lng], 15);
                        if (miniMarker) {
                            miniMarker.setLatLng([lat, lng]);
                        } else {
                            miniMarker = L.marker([lat, lng]).addTo(miniMap);
                        }
                    } else {
                        miniMap = L.map('boom-mini-map', {
                            zoomControl: false,
                            dragging: false,
                            scrollWheelZoom: false
                        }).setView([lat, lng], 15);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: ''
                        }).addTo(miniMap);
                        miniMarker = L.marker([lat, lng]).addTo(miniMap);
                    }
                }, 100);
            }
        }
    }

    // جلوگیری از reload بی‌نهایت
    var reloadCount = parseInt(sessionStorage.getItem('boom_reload_count') || '0');
    var lastReloadTime = parseInt(sessionStorage.getItem('boom_last_reload') || '0');
    var now = Date.now();

    // اگر بیش از 3 بار در 30 ثانیه reload شده، متوقف شو
    if (now - lastReloadTime > 30000) {
        reloadCount = 0;
    }

    var refreshTimeout;
    var ajaxCallInProgress = false;
    $(document.body).on('update_checkout', function () {
        ajaxCallInProgress = true;
        clearTimeout(refreshTimeout);
        // فقط اگر ووکامرس خودش این کار را نمی‌کند، انجام بده
        // این timeout را بسیار طولانی‌تر می‌کنیم تا با ووکامرس تداخل نداشته باشد
        refreshTimeout = setTimeout(function () {
            ajaxCallInProgress = false;
        }, 15000);
    });
    $(document.body).on('updated_checkout', function () {
        ajaxCallInProgress = false;
        clearTimeout(refreshTimeout);
    });
    $(document.body).on('checkout_error', function (event, error_message) {
        // فقط در صورت خطای nonce و اگر تعداد reload کم است
        if (error_message && (error_message.includes('403') || error_message.includes('nonce'))) {
            if (reloadCount < 2) {
                reloadCount++;
                sessionStorage.setItem('boom_reload_count', reloadCount.toString());
                sessionStorage.setItem('boom_last_reload', Date.now().toString());
                setTimeout(function () {
                    location.reload();
                }, 2000);
            }
        }
    });
    // reload هر 30 دقیقه برای refresh session
    setTimeout(function () {
        location.reload();
    }, 1800000);

    function initPersianDatepickers() {
        if (typeof $.fn.persianDatepicker !== 'undefined') {
            $('.boom-persian-date').each(function () {
                if (!$(this).data('persianDatepicker')) {
                    $(this).persianDatepicker({
                        format: 'YYYY/MM/DD',
                        initialValue: false,
                        autoClose: true,
                        calendarType: 'persian',
                        toolbox: {
                            calendarSwitch: {
                                enabled: false
                            }
                        },
                        navigator: {
                            scroll: {
                                enabled: true
                            }
                        },
                        timePicker: {
                            enabled: false
                        },
                        dayPicker: {
                            enabled: true
                        },
                        monthPicker: {
                            enabled: true
                        },
                        yearPicker: {
                            enabled: true
                        },
                        onSelect: function (unix) {
                            $(this).trigger('change');
                        }
                    });
                }
            });
        }
    }
    initPersianDatepickers();
    $('#boom-new-address-popup').on('show', function () {
        setTimeout(initPersianDatepickers, 100);
    });

    // Refill fields after WooCommerce updates checkout (it may clear some values)
    $(document.body).on('updated_checkout', function () {
        if (window.boomSelectedAddress) {
            var addr = window.boomSelectedAddress;
            setTimeout(function () {
                // Refill phone if empty
                var $phone = $('#billing_phone');
                if ($phone.length && !$phone.val()) {
                    var phone = addr.phone ? addr.phone.toString().replace(/[^\d]/g, '') : '';
                    if (phone.length === 10 && phone.charAt(0) === '9') {
                        phone = '0' + phone;
                    }
                    if (phone) {
                        $phone.val(phone).trigger('change').trigger('input');
                    }
                }
                // Refill address if empty
                var $address = $('#billing_address_1');
                if ($address.length && !$address.val() && addr.address) {
                    $address.val(addr.address).trigger('change').trigger('input').trigger('keyup');
                }
                // Refill state if empty
                var $state = $('#billing_state');
                if ($state.length && !$state.val() && addr.state) {
                    if ($state.is('select')) {
                        var stateFound = false;
                        $state.find('option').each(function () {
                            var optText = $(this).text().trim();
                            var optVal = $(this).val();
                            if (optText === addr.state || optVal === addr.state ||
                                optText.indexOf(addr.state) !== -1 || addr.state.indexOf(optText) !== -1) {
                                $state.val(optVal);
                                stateFound = true;
                                return false;
                            }
                        });
                        if (!stateFound) {
                            $state.append('<option value="' + addr.state + '" selected>' + addr.state + '</option>');
                        }
                        if ($state.hasClass('select2-hidden-accessible')) {
                            $state.trigger('change.select2');
                        }
                        $state.trigger('change');
                    } else {
                        $state.val(addr.state).trigger('change').trigger('input');
                    }
                }
                // Refill city if empty (با چک کامل)
                var $city = $('#billing_city');
                if ($city.length && !$city.val() && addr.city) {
                    if ($city.is('select')) {
                        var cityFound = false;
                        $city.find('option').each(function () {
                            var optText = $(this).text().trim();
                            var optVal = $(this).val();
                            if (optText === addr.city || optVal === addr.city ||
                                optText.indexOf(addr.city) !== -1 || addr.city.indexOf(optText) !== -1) {
                                $city.val(optVal);
                                cityFound = true;
                                return false;
                            }
                        });
                        if (!cityFound) {
                            $city.append('<option value="' + addr.city + '" selected>' + addr.city + '</option>');
                        }
                        if ($city.hasClass('select2-hidden-accessible')) {
                            $city.trigger('change.select2');
                        }
                        $city.trigger('change');
                    } else {
                        $city.val(addr.city).trigger('change').trigger('input');
                    }
                }
            }, 300);

            // Second check with longer delay
            setTimeout(function () {
                var $address = $('#billing_address_1');
                if ($address.length && !$address.val() && addr.address) {
                    $address.val(addr.address).trigger('change').trigger('input').trigger('keyup');
                }
            }, 800);
        }
    });

    // Also handle click on place order button (before form submission)
    $(document).on('click', '#place_order', function (e) {
        // پر کردن فیلدهای مخفی با مقادیر پیش‌فرض
        var $country = $('#billing_country');
        var $state = $('#billing_state');
        var $city = $('#billing_city');
        var $postcode = $('#billing_postcode');
        var $address = $('#billing_address_1');

        // اگر کشور خالی است، پیش‌فرض IR
        if ($country.length && !$country.val()) {
            $country.val('IR').trigger('change');
        }

        // پر کردن فیلدهای مخفی (غیرفعال شده) با مقدار پیش‌فرض
        if ($state.length && $state.closest('.boom-hidden-field').length && !$state.val()) {
            $state.val('-').trigger('change');
        }
        if ($city.length && $city.closest('.boom-hidden-field').length && !$city.val()) {
            $city.val('-').trigger('change');
        }
        if ($postcode.length && $postcode.closest('.boom-hidden-field').length && !$postcode.val()) {
            $postcode.val('0000000000').trigger('change');
        }
        if ($address.length && $address.closest('.boom-hidden-field').length && !$address.val()) {
            $address.val('-').trigger('change');
        }

        if (window.boomSelectedAddress) {
            var addr = window.boomSelectedAddress;
            var $phone = $('#billing_phone');

            // Force fill all required fields
            if ($address.length && !$address.val() && addr.address) {
                $address.val(addr.address).trigger('change').trigger('input').trigger('keyup');
            }
            if ($phone.length && !$phone.val() && addr.phone) {
                var phone = addr.phone.toString().replace(/[^\d]/g, '');
                if (phone.length === 10 && phone.charAt(0) === '9') {
                    phone = '0' + phone;
                }
                $phone.val(phone).trigger('change').trigger('input').trigger('keyup');
            }
            if ($city.length && !$city.val() && addr.city) {
                if ($city.is('select')) {
                    var cityFound = false;
                    $city.find('option').each(function () {
                        var optText = $(this).text().trim();
                        var optVal = $(this).val();
                        if (optText === addr.city || optVal === addr.city ||
                            optText.indexOf(addr.city) !== -1 || addr.city.indexOf(optText) !== -1) {
                            $city.val(optVal).trigger('change');
                            cityFound = true;
                            return false;
                        }
                    });
                    // اگر شهر پیدا نشد، گزینه جدید اضافه کن
                    if (!cityFound) {
                        $city.append('<option value="' + addr.city + '" selected>' + addr.city + '</option>');
                        $city.trigger('change');
                    }
                } else {
                    $city.val(addr.city).trigger('change').trigger('input');
                }
            }
            if ($state.length && !$state.val() && addr.state) {
                if ($state.is('select')) {
                    var stateFound = false;
                    $state.find('option').each(function () {
                        var optText = $(this).text().trim();
                        var optVal = $(this).val();
                        if (optText === addr.state || optVal === addr.state ||
                            optText.indexOf(addr.state) !== -1 || addr.state.indexOf(optText) !== -1) {
                            $state.val(optVal).trigger('change');
                            stateFound = true;
                            return false;
                        }
                    });
                    // اگر استان پیدا نشد، گزینه جدید اضافه کن
                    if (!stateFound) {
                        $state.append('<option value="' + addr.state + '" selected>' + addr.state + '</option>');
                        $state.trigger('change');
                    }
                } else {
                    $state.val(addr.state).trigger('change').trigger('input');
                }
            }
            if ($postcode.length && !$postcode.val() && addr.postcode) {
                $postcode.val(addr.postcode).trigger('change').trigger('input');
            }

            // حذف کلاس‌های خطا و پیام‌های validation
            $address.removeClass('woocommerce-invalid woocommerce-invalid-required-field parsley-error');
            $address.closest('.form-row').removeClass('woocommerce-invalid woocommerce-invalid-required-field');
            $('.woocommerce-NoticeGroup-checkout, .woocommerce-error, .woocommerce-message').remove();
        }
    });
});

jQuery(window).on('load', function () {
    setTimeout(function () {
        if (typeof jQuery.fn.persianDatepicker !== 'undefined') {
            jQuery('.boom-persian-date').each(function () {
                if (!jQuery(this).data('persianDatepicker')) {
                    jQuery(this).persianDatepicker({
                        format: 'YYYY/MM/DD',
                        initialValue: false,
                        autoClose: true,
                        calendarType: 'persian',
                        toolbox: {
                            calendarSwitch: { enabled: false }
                        }
                    });
                }
            });
        }
    }, 500);
});

// نوار جمع و ادامه در موبایل: مبلغ از خلاصه‌ی سفارش خود ووکامرس خوانده می‌شود
jQuery(function ($) {
    function syncTotal() {
        var $t = $('#order_review .order-total .woocommerce-Price-amount').last();
        $('#boom-mobile-total').html($t.length ? $t.html() : '');
        $('body').toggleClass('boom-has-mobilebar', $t.length > 0);
    }
    $(document.body).on('updated_checkout', syncTotal);
    syncTotal();
    $('#boom-mobile-pay').on('click', function () {
        var el = document.getElementById('payment') || document.getElementById('order_review');
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    // وقتی دکمه‌ی اصلی «ثبت سفارش» دیده می‌شود نوار پایین کنار می‌رود
    // (#place_order با هر به‌روزرسانی ووکامرس عوض می‌شود؛ فهرست اعتماد درست زیرش ثابت است)
    var trust = document.querySelector('.boom-trust');
    if (trust && 'IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
            $('body').toggleClass('boom-mobilebar-off', entries[0].isIntersecting);
        }, { rootMargin: '0px 0px 120px 0px' }).observe(trust);
    }
});
