<?php

namespace Payzito\Installation;

/**
 * @var string $assetsUri
 * @var string $cms
 * @var string $type
 * @var string $panelUrl
 * @var array $phpSupportedVersions
 * @var array $cmsSupportedVersions
 * @var array $options
 * @var array $packageData
 * @var array $styles
 * @var array $scripts
 * @var int $time
 * @var int $error
 * @var int $isIframe
 */

?>
<!doctype html>
<html lang="fa">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow, noarchive">
        <meta http-equiv="Cache-Control" content="no-store">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">

        <title>فرآیند نصب پی زیتو</title>

        <?php foreach ($styles as $style): ?>
            <link href="<?php echo $style.(strpos($style,'?') !== false ? '&' : '?').'t='.$time; ?>" rel="stylesheet" />
        <?php endforeach; ?>

    </head>
    <body dir="rtl" is-iframe="<?php echo intval($isIframe); ?>">

        <div class="pa-ins-area pa-main pa-rtl">

            <div class="pa-ins-main">
                <div class="pa-for-autocomplete">
                    <input type="text" name="username" autocomplete="on">
                    <input type="password" autocomplete="on">
                </div>
                <div class="pa-ins-window">

                    <div class="pa-right pa-ins-banner" active="0">
                        <div class="pa-ins-banner-top"></div>
                        <div class="pa-ins-banner-btm">
                            <div class="pa-ins-changelogs" active="0"></div>
                            <div class="pa-ins-error">
                                <div class="pa-ins-error-img"></div>
                                <div class="pa-ins-error-title">مشکلی در فرآیند نصب رخ داده است</div>
                                <div class="pa-ins-error-desc"></div>
                            </div>
                            <div class="pa-ins-success"></div>
                        </div>
                    </div>
                    <div class="pa-ins-bar"></div>

                    <div class="pa-ins-boxes">

                        <div class="pa-ins-boxes-list">

                            <div class="pa-ins-level pa-clear-after">
                                <span>مرحله</span>
                                <span class="pa-ins-level-from"></span>
                                <span>از</span>
                                <span class="pa-ins-level-to"></span>
                            </div>

                            <div class="pa-ins-box pa-ins-box-active" bid="0">
                                <div class="pa-ins-loader">
                                    <div class="pa-ins-loader-icon"></div>
                                    <div class="pa-ins-loader-text">
                                        <div class="pa-ins-loader-items">
                                            <div class="pa-ins-loader-item">آماده سازی محیط نصب</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="pa-ins-box" bid="1">
                                <div class="pa-ins-head">
                                    <h3>بررسی پیش‌نیازهای پِی زیتو</h3>
                                    <h4>پیش‌نیازهایی که برای نصب پِی زیتو باید روی سایت شما موجود باشد.</h4>
                                </div>
                                <div class="pa-ins-items">
                                    <div class="pa-ins-item">
                                        <div class="pa-ins-item-text">
                                            <div class="pa-ins-item-loader pa-right"></div>
                                            <div class="pa-ins-item-text-t pa-right">وجود افزونه ionCube</div>
                                            <div class="pa-ins-item-text-d pa-right">(جهت خواندن فایل های کد شده)</div>
                                            <div class="pa-clear"></div>
                                        </div>
                                        <div class="pa-ins-item-check">
                                            <div class="pa-ins-item-loader pa-right"></div>
                                            <div class="pa-ins-item-text-c pa-right">این افزونه بر روی سرور شما نصب می باشد.</div>
                                            <div class="pa-clear"></div>
                                        </div>
                                    </div>
                                    <div class="pa-ins-item">
                                        <div class="pa-ins-item-text">
                                            <div class="pa-ins-item-loader pa-right"></div>
                                            <div class="pa-ins-item-text-t pa-right">نسخه <?php echo $cms; ?></div>
                                            <div class="pa-ins-item-text-d pa-right">(پشتیبانی از <?php echo $cms; ?> نسخه <?php echo implode(' و ',$cmsSupportedVersions); ?>)</div>
                                            <div class="pa-clear"></div>
                                        </div>
                                        <div class="pa-ins-item-check">
                                            <div class="pa-ins-item-loader pa-right"></div>
                                            <div class="pa-ins-item-text-c pa-right">نسخه <?php echo $cms; ?> وبسایت شما <?php echo $cmsSupportedVersions[0]; ?> یا بالاتر می باشد.</div>
                                            <div class="pa-clear"></div>
                                        </div>
                                    </div>
                                    <div class="pa-ins-item">
                                        <div class="pa-ins-item-text">
                                            <div class="pa-ins-item-loader pa-right"></div>
                                            <div class="pa-ins-item-text-t pa-right">نسخه php</div>
                                            <div class="pa-ins-item-text-d pa-right">(پشتیبانی از php نسخه <?php echo implode(' و ',$phpSupportedVersions); ?> به بالا)</div>
                                            <div class="pa-clear"></div>
                                        </div>
                                        <div class="pa-ins-item-check">
                                            <div class="pa-ins-item-loader pa-right"></div>
                                            <div class="pa-ins-item-text-c pa-right">نسخه php سرور شما <?php echo $phpSupportedVersions[0]; ?> یا بالاتر می باشد.</div>
                                            <div class="pa-clear"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="pa-ins-footer">
                                    <div class="pa-left">
                                        <button class="pa-ins-btn pa-ins-next">تایید و گام بعدی</button>
                                    </div>
                                    <div class="pa-clear"></div>
                                </div>
                            </div>

                            <div class="pa-ins-box" bid="2">
                                <div class="pa-ins-head">
                                    <h3>انتخاب درگاه‌های موردنیاز‌</h3>
                                    <h4>درگاه‌های آنلاینی که میخواهید به آن متصل شوید را انتخاب نمایید</h4>
                                </div>
                                <div class="pa-ins-warning">می توانید این مرحله از نصب را نادیده بگیرید. <br/>  پس از پایان مراحل نصب نیز امکان نصب و حذف درگاه وجود دارد.</div>
                                <div>
                                    <div class="pa-ins-can-install">باید پس از پایان مراحل نصب پِی زیتو، نسخه آزمایشی را فعال نمایید سپس اقدام به نصب این درگاه نمایید. همینطور می توانید پِی زیتو خود را به نسخه تجاری یا حرفه‌ای ارتقا دهید سپس اقدام به نصب این درگاه نمایید.</div>
                                    <div class="pa-ins-list pa-ins-gateways"></div>
                                </div>

                                <div class="pa-ins-footer">
                                    <div class="pa-left">
                                        <button class="pa-ins-btn pa-ins-prev">مرحله قبل</button>
                                        <button class="pa-ins-btn pa-ins-skip">عبور از مرحله</button>
                                        <button class="pa-ins-btn pa-ins-next">تایید و گام بعدی</button>
                                    </div>
                                    <div class="pa-clear"></div>
                                </div>
                            </div>

                            <div class="pa-ins-box" bid="3">
                                <div class="pa-ins-head">
                                    <h3>انتخاب افزونه‌های موردنیاز‌</h3>
                                    <h4>افزونه هایی که  میخواهید به پِی زیتو متصل شوند را انتخاب نمایید</h4>
                                </div>
                                <div class="pa-ins-warning">می توانید این مرحله از نصب را نادیده بگیرید. <br/> پس از پایان مراحل نصب نیز امکان نصب و حذف افزونه وجود دارد.</div>
                                <div>
                                    <div class="pa-ins-can-install">باید پس از پایان مراحل نصب پِی زیتو، نسخه آزمایشی را فعال نمایید سپس اقدام به نصب این افزونه نمایید. همینطور می توانید پِی زیتو خود را به نسخه تجاری یا حرفه‌ای ارتقا دهید سپس اقدام به نصب این افزونه نمایید.</div>
                                    <div class="pa-ins-list pa-ins-extensions"></div>
                                </div>

                                <div class="pa-ins-footer">
                                    <div class="pa-left">
                                        <button class="pa-ins-btn pa-ins-prev">مرحله قبل</button>
                                        <button class="pa-ins-btn pa-ins-skip">عبور از مرحله</button>
                                        <button class="pa-ins-btn pa-ins-next">تایید و گام بعدی</button>
                                    </div>
                                    <div class="pa-clear"></div>
                                </div>
                            </div>

                            <div class="pa-ins-box" bid="4">
                                <div class="pa-ins-head">
                                    <h3>ورود به حساب کاربری پِی زیتو‌</h3>
                                    <h4>برای دریافت اطلاعات بسته نیاز است که به حساب پِی زیتو خود متصل شوید</h4>
                                </div>

                                <div>
                                    <div class="pa-ins-login-title">برای تولید لایسنس بصورت خودکار و دریافت اطلاعات نصب لازم است به حساب کاربری خود در سایت پِی زیتو متصل شوید.</div>
                                    <div class="pa-ins-warning">اکیدا توصیه می کنیم اطلاعات کاربری خود را وارد نمایید و سپس بر روی دکمه "تایید و گام بعدی" کلیک نمایید.</div>
                                    <div class="pa-ins-login-title">در صورت عبور از این مرحله مواردی که به صورت خودکار انجام می شود را در مرحله بعد باید بصورت دستی انجام دهید که در صورت عدم آشنایی برایتان کمی دشوار خواهد بود.</div>

                                    <div class="pa-ins-login-fields">
                                        <div class="pa-ins-field pa-right">
                                            <label class="pa-label">موبایل یا ایمیل حساب پِی زیتو : </label>
                                            <input class="pa-input" type="text" name="auth_username" value="" autocomplete="off" />
                                        </div>
                                        <div class="pa-ins-field pa-right">
                                            <label class="pa-label">رمز عبور حساب پِی زیتو : </label>
                                            <input class="pa-input" type="password" name="auth_password" value="" autocomplete="off" />
                                        </div>
                                        <div class="pa-clear"></div>
                                    </div>
                                </div>

                                <div class="pa-ins-footer">
                                    <div class="pa-left">
                                        <button class="pa-ins-btn pa-ins-prev">مرحله قبل</button>
                                        <button class="pa-ins-btn pa-ins-skip">عبور از مرحله</button>
                                        <button class="pa-ins-btn pa-ins-next">تایید و گام بعدی</button>
                                    </div>
                                    <div class="pa-clear"></div>
                                </div>
                            </div>

                            <div class="pa-ins-box" bid="5">
                                <div class="pa-ins-head">
                                    <h3>تولید فایل لایسنس</h3>
                                    <h4>برای استفاده از امکانات پِی زیتو باید فایل لایسنس آن برای دامنه ایجاد شود</h4>
                                </div>

                                <div class="pa-ins-license-desc">
                                    برای استفاده از پِی زیتو <?php echo $type; ?> لازم است برای دامنه سایت شما لایسنس تولید شود و در پوشه اصلی سایت آپلود شود.
                                    <br/>
                                    - در صورتی که نام کاربری و رمز حساب کاربری خود را در مرحله قبل وارد نموده باشید این مراحل بصورت خودکار توسط سیستم انجام خواهد شد.
                                    <br/>
                                    - در صورتی که از مرحله قبل عبور کرده باشید یا در تولید خودکار لایسنس با خطا روبرو شدید لازم است مراحل تولید و آپلود لایسنس را به صورت دستی انجام دهید.

                                </div>
                                <div class="pa-ins-license-confirm">
                                    <div class="pa-ins-license-confirm-1" disabled="1">
                                        <input type="radio" name="confirm_license" value="1" id="pa-ins-license-1" disabled="disabled" />
                                        <label class="pa-label" for="pa-ins-license-1">می پذیرم که لایسنس پِی زیتو <?php echo $type; ?> برای دامنه <?php echo $options['domain']; ?> ایجاد شود.</label>
                                    </div>
                                    <div class="pa-ins-license-confirm-2">
                                        <input type="radio" name="confirm_license" value="2" id="pa-ins-license-2" checked="checked" />
                                        <label class="pa-label" for="pa-ins-license-2">لایسنس پِی زیتو <?php echo $type; ?> برای دامنه <?php echo $options['domain']; ?> به صورت دستی ایجاد و آپلود کرده ام.</label>
                                    </div>
                                </div>

                                <div class="pa-ins-footer">
                                    <div class="pa-left">
                                        <button class="pa-ins-btn pa-ins-prev">مرحله قبل</button>
                                        <button class="pa-ins-btn pa-ins-next">تایید و گام بعدی</button>
                                    </div>
                                    <div class="pa-clear"></div>
                                </div>
                            </div>

                            <div class="pa-ins-box" bid="6">
                                <div class="pa-ins-head">
                                    <h3>انجام فرآیند نصب</h3>
                                    <h4>بسته های موردنیاز در حال نصب می باشند. تا انتهای نصب منتظر بمانید.</h4>
                                </div>

                                <div class="pa-ins-actions pa-clear-after"></div>
                            </div>

                            <div class="pa-ins-box" bid="7">
                                <div class="pa-ins-head">
                                    <h3>اتمام فرآیند نصب</h3>
                                    <h4>فرآیند نصب به اتمام رسیده و شما می توانید نتیجه نصب را مشاهده نمایید.</h4>
                                </div>

                                <div class="pa-ins-end-desc">
                                    <p type="success">تبریک! <?php echo $packageData['full_translate']; ?> <?php echo $packageData['version'] ?> باموفقیت نصب شد.</p>
                                    <p>تولید و ارائه شده توسط پِی زیتو (<a href="https://payzito.net" target="_blank">Payzito.Net</a>)</p>
                                    <p>خواهشمندیم در صورت مشاهده هر مشکل و یا پیشنهادی حتما مورد را با واحد پشتیبانی مطرح نمایید تا در اسرع وقت تغییرات لازم اعمال گردد.</p>
                                    <a href="<?php echo $panelUrl.'&pa-install-done=1&_='.$time; ?>" class="pa-ins-close">
                                        <button class="pa-ins-btn" btn-color="red">پایان و خروج از مراحل نصب</button>
                                    </a>
                                </div>
                            </div>

                        </div>

                    </div>
                </div>
            </div>

        </div>

        <?php foreach ($scripts as $script): ?>
            <script src="<?php echo $script.(strpos($script,'?') !== false ? '&' : '?').'t='.$time; ?>" type="text/javascript"></script>
        <?php endforeach; ?>

        <script>
            new payzitoInstallation(
                <?php echo InstallationHelper::jsonEncode($options); ?>,
                <?php echo InstallationHelper::jsonEncode($packageData); ?>,
                "<?php echo $error; ?>"
            );
        </script>

        <?php if(!$isIframe): ?>
            <script type="text/javascript">
                !function(){var i="w2mHQ8",a=window,d=document;function g(){var g=d.createElement("script"),s="https://www.goftino.com/widget/"+i,l=localStorage.getItem("goftino_"+i);g.async=!0,g.src=l?s+"?o="+l:s;d.getElementsByTagName("head")[0].appendChild(g);}"complete"===d.readyState?g():a.attachEvent?a.attachEvent("onload",g):a.addEventListener("load",g,!1);}();
            </script>
        <?php endif; ?>

    </body>
</html>
