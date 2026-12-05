(function () {
    'use strict';

    if (window.boomTaxDisplayInstalled) {
        return;
    }
    window.boomTaxDisplayInstalled = true;

    function displayPriceUrl(input, method) {
        if (String(method || 'GET').toUpperCase() !== 'GET') {
            return input;
        }

        try {
            const url = new URL(String(input), window.location.href);
            const restRoot = new URL(window.boomTaxDisplayConfig.restRoot);

            if (url.origin !== restRoot.origin) {
                return input;
            }

            let route = url.searchParams.get('rest_route');

            if (!route && url.pathname.startsWith(restRoot.pathname)) {
                route = '/' + url.pathname.slice(restRoot.pathname.length);
            }

            if (!/^\/wc\/v[123]\/products(?:\/\d+(?:\/variations(?:\/\d+)?)?)?\/?$/.test(route || '')
                || url.searchParams.get('context') === 'edit') {
                return input;
            }

            url.searchParams.set('boom_display_prices', '1');

            return url.href;
        } catch (error) {
            return input;
        }
    }

    const originalOpen = XMLHttpRequest.prototype.open;

    XMLHttpRequest.prototype.open = function (method, url) {
        const args = Array.from(arguments);
        args[1] = displayPriceUrl(url, method);
        return originalOpen.apply(this, args);
    };

    if (typeof window.fetch === 'function') {
        const originalFetch = window.fetch;

        window.fetch = function (input, options) {
            const isRequest = typeof Request !== 'undefined' && input instanceof Request;
            const method = (options && options.method) || (isRequest ? input.method : 'GET');
            const originalUrl = isRequest ? input.url : input;
            const nextUrl = displayPriceUrl(originalUrl, method);

            if (String(nextUrl) === String(originalUrl)) {
                return originalFetch.call(this, input, options);
            }

            const nextInput = isRequest ? new Request(nextUrl, input) : nextUrl;

            return originalFetch.call(this, nextInput, options);
        };
    }
}());