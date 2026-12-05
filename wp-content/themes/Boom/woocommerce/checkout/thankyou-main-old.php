<?php
defined( 'ABSPATH' ) || exit;

// دریافت تنظیمات صفحه پرداخت
$checkout_options = get_option('boom_checkout_options', []);
$default_fields_settings = isset($checkout_options['fields']) ? $checkout_options['fields'] : [];
$custom_fields = isset($checkout_options['custom_fields']) ? $checkout_options['custom_fields'] : [];
$map_settings = isset($checkout_options['map']) ? $checkout_options['map'] : [];

// تابع تبدیل اعداد انگلیسی به فارسی
function convert_numbers_to_persian($string) {
    $english = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9');
    $persian = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
    return str_replace($english, $persian, $string);
}

// تابع تبدیل تاریخ میلادی به شمسی
function gregorian_to_jalali($gy, $gm, $gd) {
    $g_d_m = array(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334);
    $jy = ($gy <= 1600) ? 0 : 979;
    $gy -= ($gy <= 1600) ? 621 : 1600;
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = (365 * $gy) + ((int)($gy2 / 4)) - ((int)($gy2 / 100)) + ((int)($gy2 / 400)) - 80 + $gd + $g_d_m[$gm - 1];
    $jy += 33 * ((int)($days / 12053));
    $days %= 12053;
    $jy += 4 * ((int)($days / 1461));
    $days %= 1461;
    $jy += (int)(($days - 1) / 365);
    if ($days > 365) $days = ($days - 1) % 365;
    $jm = ($days < 186) ? 1 + (int)($days / 31) : 7 + (int)(($days - 186) / 30);
    $jd = 1 + (($days < 186) ? ($days % 31) : (($days - 186) % 30));
    return array($jy, $jm, $jd);
}

// تابع فرمت تاریخ شمسی
function format_jalali_date($timestamp = null, $format = 'Y/m/d - H:i') {
    if (!$timestamp) $timestamp = time();
    
    $persian_months = array(
        1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
        5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
        9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'
    );
    
    $persian_days = array(
        'Saturday' => 'شنبه', 'Sunday' => 'یکشنبه', 'Monday' => 'دوشنبه',
        'Tuesday' => 'سه‌شنبه', 'Wednesday' => 'چهارشنبه', 'Thursday' => 'پنج‌شنبه',
        'Friday' => 'جمعه'
    );
    
    $gy = date('Y', $timestamp);
    $gm = date('n', $timestamp);
    $gd = date('j', $timestamp);
    $gh = date('G', $timestamp);
    $gi = date('i', $timestamp);
    $gs = date('s', $timestamp);
    
    list($jy, $jm, $jd) = gregorian_to_jalali($gy, $gm, $gd);
    
    $output = str_replace(
        array('Y', 'm', 'd', 'H', 'i', 's', 'M', 'D'),
        array(
            convert_numbers_to_persian($jy),
            convert_numbers_to_persian(sprintf('%02d', $jm)),
            convert_numbers_to_persian(sprintf('%02d', $jd)),
            convert_numbers_to_persian(sprintf('%02d', $gh)),
            convert_numbers_to_persian(sprintf('%02d', $gi)),
            convert_numbers_to_persian(sprintf('%02d', $gs)),
            $persian_months[$jm],
            $persian_days[date('l', $timestamp)]
        ),
        $format
    );
    
    return $output;
}

// تابع فرمت قیمت با ارقام فارسی
function format_persian_price($price) {
    // فرمت قیمت بدون HTML
    $price_formatted = number_format($price, 0, '.', ',');
    $price_persian = convert_numbers_to_persian($price_formatted);
    $currency_symbol = get_woocommerce_currency_symbol();
    return $price_persian . ' ' . $currency_symbol;
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>تشکر از خرید شما</title>

<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/css/thankyou.css?ver=<?php echo time(); ?>">
</head>
<body class="min-h-screen bg-gray-100 flex items-center justify-center p-4">

  <main class="relative w-full  md:w-full">
    <div class="bg-white rounded-xl p-4 sm:p-6 md:p-8 border border-gray-200 fade-in">

    <div class="flex md:flex-row flex-col md:items-center md:justify-start gap-3">

        <!-- آیکون موفقیت -->
        <div class="text-center mb-4 md:mb-6">
          <svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
            <circle class="checkmark__circle" fill="none" cx="26" cy="26" r="25"/>
            <path class="checkmark__check" fill="none" d="m14.1 27.2l7.1 7.2 16.7-16.8"/>
          </svg>
        </div>
  
        <!-- عنوان اصلی -->
        <div class="md:text-right text-center mb-6 md:mb-8 slide-up">
          <h1 class="text-lg sm:text-2xl md:text-3xl font-bold text-gray-900 mb-1">
            پرداخت موفقیت‌آمیز!
          </h1>
          <p class="text-gray-600 text-xs sm:text-sm md:text-base">
            سفارش شما با موفقیت ثبت شد
          </p>
        </div>
    </div>

      <?php if ( $order ) : ?>
      <!-- جزئیات سفارش -->
      <div class="grid gap-3 md:grid-cols-3 mb-6 md:mb-8 slide-up">
        <div class="bg-gray-50 rounded-lg p-3 md:p-4 border border-gray-200 text-center md:text-right">

          <p class="text-xs text-gray-500">شماره سفارش</p>
          <p class="font-semibold text-base md:text-lg text-gray-900 pt-2">#<?php echo convert_numbers_to_persian( esc_html( $order->get_order_number() ) ); ?></p>
        </div>

        <div class="bg-gray-50 rounded-lg p-3 md:p-4 border border-gray-200 text-center md:text-right">

          <p class="text-xs text-gray-500">مبلغ پرداختی</p>
          <p class="font-semibold text-base md:text-lg text-gray-900 pt-2"><?php echo format_persian_price( $order->get_total() ); ?></p>
        </div>

        <div class="bg-gray-50 rounded-lg p-3 md:p-4 border border-gray-200 text-center md:text-right">

          <p class="text-xs text-gray-500">شماره تماس</p>
          <p class="font-medium text-xs md:text-sm break-all text-gray-900 pt-2"><?php echo convert_numbers_to_persian( esc_html( $order->get_billing_phone() ) ); ?></p>
        </div>
      </div>

      <!-- جزئیات کامل سفارش -->
      <div class="mb-6 md:mb-8 slide-up">
        <div class="bg-gray-50 rounded-xl p-4 md:p-6 border border-gray-200">
          <h3 class="text-base md:text-lg font-semibold text-gray-900 mb-4 text-center">
            <i class="ri-file-list-3-line text-gray-700 ml-2"></i>
            جزئیات سفارش
          </h3>
          
          <!-- اطلاعات مشتری -->
          <div class="grid md:grid-cols-2 gap-4 mb-4">
            <div class="bg-white rounded-lg p-3 border border-gray-200">
              <h4 class="font-semibold text-gray-800 mb-2 flex items-center">
                <i class="ri-user-line text-gray-700 ml-2"></i>
                اطلاعات مشتری
              </h4>
              <div class="space-y-1.5 text-sm">
                <?php 
                // نام و نام خانوادگی
                $show_name = (!isset($default_fields_settings['billing_first_name']['enabled']) || $default_fields_settings['billing_first_name']['enabled']) ||
                             (!isset($default_fields_settings['billing_last_name']['enabled']) || $default_fields_settings['billing_last_name']['enabled']);
                if ($show_name) :
                    $name_label = !empty($default_fields_settings['billing_first_name']['label']) ? $default_fields_settings['billing_first_name']['label'] : 'نام';
                ?>
                <p><span class="text-gray-500"><?php echo esc_html($name_label); ?>:</span> <span class="text-gray-900"><?php echo esc_html( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ); ?></span></p>
                <?php endif; ?>
                
                <?php 
                // ایمیل
                $show_email = !isset($default_fields_settings['billing_email']['enabled']) || $default_fields_settings['billing_email']['enabled'];
                if ($show_email && $order->get_billing_email()) :
                    $email_label = !empty($default_fields_settings['billing_email']['label']) ? $default_fields_settings['billing_email']['label'] : 'ایمیل';
                ?>
                <p><span class="text-gray-500"><?php echo esc_html($email_label); ?>:</span> <span class="text-gray-900"><?php echo esc_html( $order->get_billing_email() ); ?></span></p>
                <?php endif; ?>
                
                <?php 
                // تلفن
                $show_phone = !isset($default_fields_settings['billing_phone']['enabled']) || $default_fields_settings['billing_phone']['enabled'];
                if ($show_phone && $order->get_billing_phone()) :
                    $phone_label = !empty($default_fields_settings['billing_phone']['label']) ? $default_fields_settings['billing_phone']['label'] : 'تلفن';
                ?>
                <p><span class="text-gray-500"><?php echo esc_html($phone_label); ?>:</span> <span class="text-gray-900"><?php echo convert_numbers_to_persian( esc_html( $order->get_billing_phone() ) ); ?></span></p>
                <?php endif; ?>
                
                <?php 
                // شرکت
                $show_company = isset($default_fields_settings['billing_company']['enabled']) && $default_fields_settings['billing_company']['enabled'];
                if ($show_company && $order->get_billing_company()) :
                    $company_label = !empty($default_fields_settings['billing_company']['label']) ? $default_fields_settings['billing_company']['label'] : 'شرکت';
                ?>
                <p><span class="text-gray-500"><?php echo esc_html($company_label); ?>:</span> <span class="text-gray-900"><?php echo esc_html( $order->get_billing_company() ); ?></span></p>
                <?php endif; ?>
              </div>
            </div>
            
            <div class="bg-white rounded-lg p-3 border border-gray-200">
              <h4 class="font-semibold text-gray-800 mb-2 flex items-center">
                <i class="ri-map-pin-line text-gray-700 ml-2"></i>
                آدرس تحویل
              </h4>
              <div class="text-sm text-gray-700">
                <?php 
                // بررسی آدرس ارسال
                $shipping_address_1 = $order->get_shipping_address_1();
                $shipping_address_2 = $order->get_shipping_address_2();
                $shipping_city = $order->get_shipping_city();
                $shipping_state = $order->get_shipping_state();
                $shipping_postcode = $order->get_shipping_postcode();
                
                // اگر آدرس ارسال وجود نداشت، از آدرس صورتحساب استفاده کن
                if (empty($shipping_address_1) && empty($shipping_city)) {
                    $shipping_address_1 = $order->get_billing_address_1();
                    $shipping_address_2 = $order->get_billing_address_2();
                    $shipping_city = $order->get_billing_city();
                    $shipping_state = $order->get_billing_state();
                    $shipping_postcode = $order->get_billing_postcode();
                }
                
                $address_parts = array();
                
                // استان
                $show_state = !isset($default_fields_settings['billing_state']['enabled']) || $default_fields_settings['billing_state']['enabled'];
                if ($show_state && !empty($shipping_state)) $address_parts[] = $shipping_state;
                
                // شهر
                $show_city = !isset($default_fields_settings['billing_city']['enabled']) || $default_fields_settings['billing_city']['enabled'];
                if ($show_city && !empty($shipping_city)) $address_parts[] = $shipping_city;
                
                // آدرس
                $show_address = !isset($default_fields_settings['billing_address_1']['enabled']) || $default_fields_settings['billing_address_1']['enabled'];
                if ($show_address && !empty($shipping_address_1)) $address_parts[] = $shipping_address_1;
                if (!empty($shipping_address_2)) $address_parts[] = $shipping_address_2;
                
                // کد پستی
                $show_postcode = !isset($default_fields_settings['billing_postcode']['enabled']) || $default_fields_settings['billing_postcode']['enabled'];
                $postcode_label = !empty($default_fields_settings['billing_postcode']['label']) ? $default_fields_settings['billing_postcode']['label'] : 'کد پستی';
                if ($show_postcode && !empty($shipping_postcode)) $address_parts[] = $postcode_label . ': ' . convert_numbers_to_persian($shipping_postcode);
                
                $full_address = implode('، ', $address_parts);
                echo !empty($full_address) ? esc_html($full_address) : 'آدرس ثبت نشده است';
                ?>
              </div>
            </div>
          </div>
          
          <?php 
          // نمایش فیلدهای سفارشی
          if (!empty($custom_fields)) :
              $has_custom_data = false;
              foreach ($custom_fields as $field) {
                  if (empty($field['enabled'])) continue;
                  $field_key = 'boom_custom_' . sanitize_key($field['key']);
                  $value = $order->get_meta('_' . $field_key);
                  if (!empty($value)) {
                      $has_custom_data = true;
                      break;
                  }
              }
              
              if ($has_custom_data) :
          ?>
          <!-- فیلدهای سفارشی - اطلاعات تکمیلی -->
          <div class="bg-gray-50 rounded-xl p-4 border border-gray-200 mb-4">
            <h4 class="font-bold text-gray-800 mb-4 flex items-center text-base">
              <svg class="w-5 h-5 text-gray-600 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
              </svg>
              اطلاعات تکمیلی
            </h4>
            <div class="bg-white rounded-lg p-4 border border-gray-100">
              <div class="grid md:grid-cols-2 gap-4">
                <?php 
                foreach ($custom_fields as $field) :
                    if (empty($field['enabled'])) continue;
                    $field_key = 'boom_custom_' . sanitize_key($field['key']);
                    $value = $order->get_meta('_' . $field_key);
                    $label = $order->get_meta('_' . $field_key . '_label') ?: $field['label'];
                    $field_type = $field['type'] ?? 'text';
                    
                    if (!empty($value)) :
                        // نمایش مقدار چک‌باکس
                        if ($field_type === 'checkbox') {
                            $display_value = ($value === '1' || $value === 'yes') ? 'بله' : 'خیر';
                        } else {
                            $display_value = $value;
                        }
                ?>
                <div class="flex items-start gap-2">
                  <span class="text-gray-500 text-sm whitespace-nowrap"><?php echo esc_html($label); ?>:</span>
                  <span class="text-gray-900 text-sm font-medium"><?php echo esc_html($display_value); ?></span>
                </div>
                <?php 
                    endif;
                endforeach; 
                ?>
              </div>
            </div>
          </div>
          <?php 
              endif;
          endif; 
          ?>
          
          <?php 
          // نمایش نقشه اگر لوکیشن ذخیره شده باشد
          $location_lat = $order->get_meta('_boom_location_lat');
          $location_lng = $order->get_meta('_boom_location_lng');
          
          if ($location_lat && $location_lng) :
          ?>
          <!-- نقشه موقعیت -->
          <div class="bg-gray-50 rounded-xl p-4 border border-gray-200 mb-4">
            <h4 class="font-bold text-gray-800 mb-4 flex items-center text-base">
              <svg class="w-5 h-5 text-gray-600 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
              </svg>
              موقعیت روی نقشه
            </h4>
            <div class="bg-white rounded-lg p-2 border border-gray-100">
              <div id="thankyou-map" class="w-full h-52 rounded-lg overflow-hidden"></div>
            </div>
            <script>
              window.boomThankyouConfig = {
                hasMap: true,
                lat: <?php echo floatval($location_lat); ?>,
                lng: <?php echo floatval($location_lng); ?>
              };
            </script>
            <script src="<?php echo get_template_directory_uri(); ?>/assets/js/thankyou.js?ver=<?php echo time(); ?>"></script>
          </div>
          <?php endif; ?>

          <!-- محصولات سفارش -->
          <div class="bg-white rounded-lg p-3 md:p-4 border border-gray-200">
            <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
              <i class="ri-shopping-cart-line text-gray-700 ml-2"></i>
              محصولات سفارش
            </h4>
            
            <div class="space-y-2.5">
              <?php foreach ( $order->get_items() as $item_id => $item ) : 
                $product = $item->get_product();
                $product_name = $item->get_name();
                $quantity = $item->get_quantity();
                $total = $item->get_total();
              ?>
              <div class="flex justify-between items-center py-2.5 border-b border-gray-200 last:border-b-0">
                <div class="flex-1">
                  <p class="font-medium text-gray-900 text-sm md:text-base max-w-[81%]"><?php echo esc_html( $product_name ); ?></p>
                  <p class="text-xs text-gray-500">تعداد: <?php echo convert_numbers_to_persian( esc_html( $quantity ) ); ?></p>
                </div>
                <div class="text-left">
                  <p class="font-semibold text-gray-900 text-sm md:text-base"><?php echo format_persian_price( $total ); ?></p>
                </div>
              </div>
              <?php endforeach; ?>
            </div>

            <!-- مجموع -->
            <div class="mt-4 pt-3 border-t border-gray-200">
              <div class="space-y-1.5">
                <div class="flex justify-between">
                  <span class="text-gray-700 text-sm">جمع محصولات:</span>
                  <span class="font-medium text-gray-900 text-sm md:text-base"><?php echo format_persian_price( $order->get_subtotal() ); ?></span>
                </div>
                <?php if ( $order->get_shipping_total() > 0 ) : ?>
                <div class="flex justify-between">
                  <span class="text-gray-700 text-sm">هزینه ارسال:</span>
                  <span class="font-medium text-gray-900 text-sm md:text-base"><?php echo format_persian_price( $order->get_shipping_total() ); ?></span>
                </div>
                <?php endif; ?>
                <?php if ( $order->get_total_tax() > 0 ) : ?>
                <div class="flex justify-between">
                  <span class="text-gray-700 text-sm">مالیات:</span>
                  <span class="font-medium text-gray-900 text-sm md:text-base"><?php echo format_persian_price( $order->get_total_tax() ); ?></span>
                </div>
                <?php endif; ?>
                <div class="flex justify-between text-base md:text-lg font-semibold text-gray-900 pt-2 border-t border-gray-200">
                  <span>مجموع نهایی:</span>
                  <span class="text-gray-900"><?php echo format_persian_price( $order->get_total() ); ?></span>
                </div>
              </div>
            </div>
          </div>

          <!-- اطلاعات پرداخت -->
          <div class="mt-4 bg-gray-50 rounded-lg p-3 border border-gray-200">
            <h4 class="font-semibold text-gray-800 mb-2 flex items-center">
              <i class="ri-secure-payment-line text-gray-700 ml-2"></i>
              اطلاعات پرداخت
            </h4>
            <div class="grid md:grid-cols-2 gap-3 text-sm">
              <div>
                <p><span class="text-gray-500">روش پرداخت:</span> <span class="text-gray-900"><?php echo esc_html( $order->get_payment_method_title() ); ?></span></p>
                <p><span class="text-gray-500">تاریخ سفارش:</span> <span class="text-gray-900"><?php echo format_jalali_date( $order->get_date_created()->getTimestamp(), 'Y/m/d - H:i' ); ?></span></p>
              </div>
              <div>
                <p><span class="text-gray-500">وضعیت:</span> <span class="text-gray-900 font-medium"><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></span></p>
                <p><span class="text-gray-500">کد پیگیری:</span> <span class="text-gray-900"><?php 
                $transaction_id = $order->get_transaction_id();
                echo $transaction_id ? convert_numbers_to_persian( esc_html( $transaction_id ) ) : 'در انتظار'; 
                ?></span></p>
              </div>
            </div>
          </div>

          <!-- پیام تأیید -->
          <div class="mt-6 text-center">
            <div class="inline-flex items-center bg-gray-100 text-gray-800 px-3 py-1.5 rounded-md border border-gray-200">
              <i class="ri-mail-check-line ml-2 text-gray-700"></i>
              <span class="text-xs md:text-sm font-medium">جزئیات سفارش به ایمیل شما ارسال شد</span>
            </div>
          </div>
        </div>
      </div>

      <!-- دکمه‌ها -->
      <div class="grid gap-3 md:grid-cols-2 slide-up">
        <a href="<?php echo esc_url( home_url() ); ?>" class="w-full bg-black text-white py-3 rounded-lg font-semibold text-sm md:text-base transition hover:opacity-90 flex items-center justify-center space-x-2 space-x-reverse">
          <i class="ri-home-line text-lg md:text-xl"></i>
          <span>بازگشت به صفحه اصلی</span>
        </a>
        <a href="<?php echo esc_url( home_url( '/account?tab=orders' ) ); ?>" class="w-full bg-white border border-gray-200 text-gray-800 py-3 rounded-lg font-semibold text-sm md:text-base transition hover:bg-gray-50 flex items-center justify-center space-x-2 space-x-reverse">
          <i class="ri-shopping-bag-line text-lg md:text-xl"></i>
          <span>مشاهده سفارشات</span>
        </a>
      </div>

      <?php else : ?>
      <!-- خطا -->
      <div class="text-center slide-up">
        <div class="bg-gray-50 rounded-xl p-6 border border-gray-200">
          <i class="ri-error-warning-line text-gray-700 text-3xl mb-3 block"></i>
          <h2 class="text-lg font-semibold text-gray-900 mb-1">خطا در یافتن سفارش</h2>
          <p class="text-gray-700 mb-4 text-sm">متأسفانه سفارش مورد نظر پیدا نشد</p>
          <a href="<?php echo esc_url( home_url() ); ?>" class="inline-flex items-center justify-center space-x-2 space-x-reverse bg-black text-white py-2.5 px-5 rounded-lg font-semibold text-sm transition hover:opacity-90">
            <i class="ri-home-line text-lg"></i>
            <span>بازگشت به صفحه اصلی</span>
          </a>
        </div>
      </div>
      <?php endif; ?>

    </div>

    <!-- فوتر -->
    <div class="text-center mt-4 fade-in">
      <p class="text-gray-500 text-xs">© <?php echo convert_numbers_to_persian( date('Y') ); ?> تمامی حقوق محفوظ است</p>
    </div>
  </main>

</body>
</html>
