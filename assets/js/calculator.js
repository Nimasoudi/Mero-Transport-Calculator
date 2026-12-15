(function () {
    'use strict';
    function formatRequest(form) {
        var data = new FormData(form);
        data.append('action', 'mero_tc_quote');
        data.append('nonce', MeroTC.nonce);
        return data;
    }
    function update(form) {
        var root = form.closest('.mero-tc');
        if (!root) return;
        var status = root.querySelector('[data-mero-status]');
        if (status) status.textContent = MeroTC.strings.calculating;
        fetch(MeroTC.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: formatRequest(form) })
            .then(function (response) { return response.json(); })
            .then(function (response) {
                if (!response || !response.success) throw new Error('quote');
                var d = response.data;
                ['total', 'total-line'].forEach(function (key) {
                    var el = root.querySelector('[data-mero-' + key + ']');
                    if (el) el.textContent = d.total;
                });
                [['base', d.base], ['extra', d.extra], ['adjustment', d.adjustment], ['discount', d.discount], ['tax', d.tax]].forEach(function (pair) {
                    var el = root.querySelector('[data-mero-' + pair[0] + ']');
                    if (el) el.textContent = pair[1];
                });
                if (status) status.textContent = '';
            })
            .catch(function () { if (status) status.textContent = MeroTC.strings.error; });
    }
    function sendRequest(form, button) {
        var root = form.closest('.mero-tc');
        var status = root && root.querySelector('[data-mero-status]');
        if (!form.reportValidity()) return;
        var data = new FormData(form);
        data.append('action', 'mero_tc_submit_request');
        data.append('nonce', MeroTC.nonce);
        button.disabled = true;
        var originalText = button.textContent;
        button.textContent = MeroTC.strings.sending;
        if (status) status.textContent = MeroTC.strings.sending;
        fetch(MeroTC.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
            .then(function (response) { return response.json(); })
            .then(function (response) {
                if (!response || !response.success) {
                    var message = response && response.data && response.data.message ? response.data.message : MeroTC.strings.requestError;
                    throw new Error(message);
                }
                if (status) status.textContent = response.data.message;
                button.textContent = originalText;
                form.reset();
                var range = form.querySelector('[data-distance-range]');
                var distance = form.querySelector('[name="distance"]');
                if (range && distance) range.value = distance.value;
            })
            .catch(function (error) {
                if (status) status.textContent = error.message || MeroTC.strings.requestError;
                button.textContent = originalText;
            })
            .finally(function () { button.disabled = false; });
    }
    document.addEventListener('click', function (event) {
        var requestButton = event.target.closest('[data-mero-request]');
        if (requestButton) {
            var requestForm = requestButton.closest('form');
            if (requestForm) sendRequest(requestForm, requestButton);
            return;
        }
        var button = event.target.closest('[data-mero-submit]');
        if (!button) return;
        var form = button.closest('form');
        if (form) update(form);
    });
    document.addEventListener('change', function (event) {
        var form = event.target.closest('.mero-tc__form');
        if (form && event.target.matches('input, select, textarea')) {
            var range = form.querySelector('[data-distance-range]');
            var distance = form.querySelector('[name="distance"]');
            if (event.target === range && distance) distance.value = range.value;
            if (event.target === distance && range) range.value = distance.value;
            if (event.target.name === 'space_size') {
                var selectedSize = event.target.options[event.target.selectedIndex];
                var moversInput = form.querySelector('[name="movers"]');
                if (selectedSize && moversInput && selectedSize.getAttribute('data-recommended-movers')) {
                    moversInput.value = selectedSize.getAttribute('data-recommended-movers');
                }
            }
            update(form);
        }
    });
    document.addEventListener('input', function (event) {
        if (event.target.matches('[data-distance-range]')) {
            var form = event.target.closest('form');
            var distance = form && form.querySelector('[name="distance"]');
            if (distance) distance.value = event.target.value;
            if (form) update(form);
        }
    });
}());