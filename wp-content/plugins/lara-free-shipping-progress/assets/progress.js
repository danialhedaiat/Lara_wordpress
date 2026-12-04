(function () {
    'use strict';
    var cfg = window.laraFsp || {}, busy = false, again = false;

    function cookie(name) {
        var m = document.cookie.match('(?:^|; )' + name + '=([^;]*)');
        return m ? decodeURIComponent(m[1]) : '';
    }

    function refresh() {
        if (!cfg.url) { return; }
        if (busy) { again = true; return; }
        busy = true;
        fetch(cfg.url, { method: 'POST', credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                var bar = document.getElementById('lara-free-shipping-bar');
                if (d && d.html && bar) { bar.outerHTML = d.html; }
            })
            .catch(function () {})
            .then(function () { busy = false; if (again) { again = false; refresh(); } });
    }

    // Only hit the server when the (possibly cached) HTML doesn't match the visitor's cart.
    function sync() {
        var bar = document.getElementById('lara-free-shipping-bar');
        if (bar && (bar.getAttribute('data-hash') || '') !== cookie('woocommerce_cart_hash')) { refresh(); }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', sync);
    } else {
        sync();
    }
    window.addEventListener('pageshow', function (e) { if (e.persisted) { sync(); } });

    // Cart/checkout totals can change without the add-to-cart fragment response.
    if (window.jQuery) {
        window.jQuery(document.body).on('updated_cart_totals updated_checkout removed_from_cart wc_cart_emptied', refresh);
    }
})();
