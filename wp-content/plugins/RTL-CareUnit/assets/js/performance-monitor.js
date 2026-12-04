(function ($) {
    'use strict';

    var chartRedrawCallbacks = [];
    var redrawTimer;

    function parseChartData(canvas) {
        var dataNode = document.getElementById(canvas.dataset.chartData || '');
        if (!dataNode) {
            return [];
        }

        try {
            var records = JSON.parse(dataNode.textContent);
            return Array.isArray(records) ? records : [];
        } catch (error) {
            return [];
        }
    }

    function shortLabel(value, limit) {
        var label = String(value || '—');
        return label.length > limit ? label.slice(0, limit - 1) + '…' : label;
    }

    function createChart(canvas) {
        var records = parseChartData(canvas);
        if (records.length === 0) {
            return null;
        }

        var tooltip = canvas.parentElement.querySelector('.rtl-performance-chart-tooltip');
        var rows = [];
        var chartWidth = 0;
        var chartHeight = 0;

        function draw() {
            if (!canvas.isConnected) {
                return;
            }
            var ratio = window.devicePixelRatio || 1;
            var parentWidth = canvas.parentElement.clientWidth;
            chartWidth = Math.max(620, parentWidth - 2);
            chartHeight = Math.max(170, 76 + records.length * 36);
            canvas.width = Math.round(chartWidth * ratio);
            canvas.height = Math.round(chartHeight * ratio);
            canvas.style.height = chartHeight + 'px';

            var context = canvas.getContext('2d');
            context.scale(ratio, ratio);
            context.clearRect(0, 0, chartWidth, chartHeight);
            context.font = '12px IRANSans, Tahoma, sans-serif';

            var padding = {top: 28, right: 84, bottom: 34, left: Math.min(280, Math.max(190, chartWidth * .32))};
            var plotWidth = chartWidth - padding.left - padding.right;
            var plotHeight = chartHeight - padding.top - padding.bottom;
            var values = records.map(function (record) {
                return record.value === null ? null : Math.max(0, Number(record.value) || 0);
            });
            var available = values.filter(function (value) { return value !== null; });
            var maximum = available.length ? Math.max.apply(null, available) : 1;
            maximum = maximum > 0 ? maximum : 1;

            context.strokeStyle = '#e3e4e6';
            context.fillStyle = '#797f87';
            context.textAlign = 'center';
            for (var step = 0; step <= 4; step++) {
                var x = padding.left + plotWidth * step / 4;
                context.beginPath();
                context.moveTo(x, padding.top - 6);
                context.lineTo(x, chartHeight - padding.bottom);
                context.stroke();
                context.fillText((maximum * step / 4).toFixed(2) + ' ms', x, chartHeight - 10);
            }

            var slot = plotHeight / records.length;
            var barHeight = Math.max(10, Math.min(20, slot * .58));
            rows = [];
            records.forEach(function (record, index) {
                var value = values[index];
                var centerY = padding.top + slot * index + slot / 2;
                var y = centerY - barHeight / 2;

                context.direction = 'rtl';
                context.fillStyle = '#515151';
                context.textAlign = 'right';
                context.fillText(shortLabel(record.label, 34), padding.left - 12, centerY + 4);
                context.direction = 'ltr';

                if (value === null) {
                    context.fillStyle = '#a2a6ab';
                    context.textAlign = 'left';
                    context.fillText('داده کافی نیست', padding.left + 8, centerY + 4);
                } else {
                    var barWidth = Math.max(value > 0 ? 2 : 0, plotWidth * value / maximum);
                    context.fillStyle = '#8ed557';
                    context.fillRect(padding.left, y, barWidth, barHeight);
                    context.fillStyle = '#515151';
                    context.textAlign = 'left';
                    context.fillText(value.toFixed(3) + ' ms', Math.min(padding.left + barWidth + 8, chartWidth - padding.right + 8), centerY + 4);
                }

                rows.push({top: centerY - slot / 2, bottom: centerY + slot / 2, left: padding.left, right: chartWidth - padding.right, record: record, value: value});
            });
        }

        function eventPoint(event) {
            var rect = canvas.getBoundingClientRect();
            return {x: (event.clientX - rect.left) * chartWidth / rect.width, y: (event.clientY - rect.top) * chartHeight / rect.height};
        }

        function rowAt(event) {
            var point = eventPoint(event);
            return rows.find(function (row) {
                return point.x >= row.left && point.x <= row.right && point.y >= row.top && point.y <= row.bottom;
            });
        }

        canvas.addEventListener('mousemove', function (event) {
            var row = rowAt(event);
            var canNavigate = row && canvas.dataset.chartClickable === 'true' && row.record.url;
            canvas.style.cursor = canNavigate ? 'pointer' : 'default';
            if (!row || !tooltip) {
                if (tooltip) {
                    tooltip.style.display = 'none';
                }
                return;
            }

            var valueText = row.value === null ? 'داده کافی نیست' : row.value.toFixed(3) + ' ms';
            tooltip.textContent = String(row.record.label || '—') + ' — ' + valueText + (row.record.meta ? ' — ' + row.record.meta : '');
            tooltip.style.display = 'block';
            tooltip.style.left = Math.min(event.clientX + 12, window.innerWidth - tooltip.offsetWidth - 12) + 'px';
            tooltip.style.top = Math.max(8, event.clientY - tooltip.offsetHeight - 12) + 'px';
        });

        canvas.addEventListener('mouseleave', function () {
            canvas.style.cursor = 'default';
            if (tooltip) {
                tooltip.style.display = 'none';
            }
        });

        canvas.addEventListener('click', function (event) {
            var row = rowAt(event);
            if (row && canvas.dataset.chartClickable === 'true' && row.record.url) {
                window.location.assign(row.record.url);
            }
        });

        draw();
        return draw;
    }

    function showError(root, message) {
        var area = root.querySelector('.rtl-performance-notice-area');
        if (!area) {
            return;
        }
        area.textContent = '';
        var notice = document.createElement('div');
        notice.className = 'notice notice-error inline';
        var paragraph = document.createElement('p');
        paragraph.textContent = message;
        notice.appendChild(paragraph);
        area.appendChild(notice);
    }

    function replaceMonitor(root, html) {
        var template = document.createElement('template');
        template.innerHTML = String(html || '').trim();
        var nextRoot = template.content.querySelector('.rtl-performance-monitor');
        if (!nextRoot) {
            throw new Error('invalid_monitor_html');
        }
        root.replaceWith(nextRoot);
        initializeMonitor(nextRoot);
    }

    function sendAction(root, action, trigger, form) {
        if (!window.rtlPerformanceMonitor || trigger.disabled || trigger.dataset.pending === 'true') {
            return;
        }
        if (trigger.dataset.confirm && !window.confirm(trigger.dataset.confirm)) {
            return;
        }

        var originalText = trigger.textContent;
        trigger.dataset.pending = 'true';
        trigger.disabled = true;
        trigger.classList.add('is-loading');
        trigger.textContent = 'در حال انجام…';

        var data = form ? new FormData(form) : new FormData();
        data.set('action', 'rsmAjaxPerformanceMonitor');
        data.set('nonce', window.rtlPerformanceMonitor.nonce);
        data.set('tab', 'performanceMonitor');
        data.set('monitor_action', action);
        data.set('source', root.dataset.source || 'local');
        data.set('product', root.dataset.selectedProduct || '');

        $.ajax({
            method: 'POST',
            url: window.rtlPerformanceMonitor.ajaxUrl,
            data: data,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function (response) {
            if (!response || response.success !== true || !response.data || !response.data.html) {
                var message = response && response.data && response.data.message ? response.data.message : window.rtlPerformanceMonitor.errorMessage;
                restoreAfterFailure(root, trigger, originalText, message);
                return;
            }
            try {
                replaceMonitor(root, response.data.html);
            } catch (error) {
                restoreAfterFailure(root, trigger, originalText, window.rtlPerformanceMonitor.errorMessage);
            }
        }).fail(function (response) {
            var message = window.rtlPerformanceMonitor.errorMessage;
            if (response.responseJSON && response.responseJSON.data && response.responseJSON.data.message) {
                message = response.responseJSON.data.message;
            }
            restoreAfterFailure(root, trigger, originalText, message);
        });
    }

    function restoreAfterFailure(root, trigger, originalText, message) {
        if (!root.isConnected) {
            return;
        }
        trigger.disabled = false;
        trigger.dataset.pending = 'false';
        trigger.classList.remove('is-loading');
        trigger.textContent = originalText;
        showError(root, message);
    }

    function initializeMonitor(root) {
        chartRedrawCallbacks = [];

        var productSelect = root.querySelector('#rtl-performance-product');
        if (productSelect) {
            productSelect.addEventListener('change', function () {
                root.querySelector('#rtl-performance-product-form').submit();
            });
        }

        root.querySelectorAll('button.rtl-performance-ajax-action').forEach(function (button) {
            button.addEventListener('click', function () {
                sendAction(root, button.dataset.monitorAction || '', button, null);
            });
        });

        root.querySelectorAll('form.rtl-performance-ajax-action').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                var button = form.querySelector('button[type="submit"]');
                if (button) {
                    sendAction(root, form.dataset.monitorAction || '', button, form);
                }
            });
        });

        root.querySelectorAll('.rtl-performance-chart').forEach(function (canvas) {
            var redraw = createChart(canvas);
            if (redraw) {
                chartRedrawCallbacks.push(redraw);
            }
        });
    }

    var root = document.querySelector('.rtl-performance-monitor');
    if (root) {
        initializeMonitor(root);
    }

    window.addEventListener('resize', function () {
        window.clearTimeout(redrawTimer);
        redrawTimer = window.setTimeout(function () {
            chartRedrawCallbacks.forEach(function (redraw) { redraw(); });
        }, 120);
    });
}(jQuery));
