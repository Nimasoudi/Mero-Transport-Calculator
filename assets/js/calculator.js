(function () {
    'use strict';
    function getStrings(root) {
        var language = root && root.dataset ? root.dataset.language : 'en';
        return (MeroTC.languages && MeroTC.languages[language]) || MeroTC.strings;
    }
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
        if (status) status.textContent = getStrings(root).calculating;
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
            .catch(function () { if (status) status.textContent = getStrings(root).error; });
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
        button.textContent = getStrings(root).sending;
        if (status) status.textContent = getStrings(root).sending;
        fetch(MeroTC.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
            .then(function (response) { return response.json(); })
            .then(function (response) {
                if (!response || !response.success) {
                    var message = response && response.data && response.data.message ? response.data.message : getStrings(root).requestError;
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
                if (status) status.textContent = error.message || getStrings(root).requestError;
                button.textContent = originalText;
            })
            .finally(function () { button.disabled = false; });
    }
    function calculateRoute(form, button) {
        var root = form.closest('.mero-tc');
        var status = root.querySelector('[data-mero-map-status]');
        var data = new FormData(form);
        data.append('action', 'mero_tc_route');
        data.append('nonce', MeroTC.nonce);
        button.disabled = true;
        if (status) status.textContent = getStrings(root).routeCalculating;
        fetch(MeroTC.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
            .then(function (response) { return response.json(); })
            .then(function (response) {
                if (!response || !response.success) throw new Error(response && response.data && response.data.message ? response.data.message : getStrings(root).routeError);
                var distance = form.querySelector('[name="distance"]');
                if (distance) distance.value = response.data.distance_km;
                form.dataset.routeReady = '1';
                if (status) status.textContent = response.data.distance_km + ' km · ' + response.data.duration_text;
                if (response.data.encoded_polyline && root._meroMap && google.maps.geometry) {
                    if (root._meroRouteLine) root._meroRouteLine.setMap(null);
                    root._meroRouteLine = new google.maps.Polyline({ path: google.maps.geometry.encoding.decodePath(response.data.encoded_polyline), geodesic: true, strokeColor: '#2563eb', strokeOpacity: 0.9, strokeWeight: 5, map: root._meroMap });
                    var bounds = new google.maps.LatLngBounds();
                    root._meroRouteLine.getPath().forEach(function (point) { bounds.extend(point); });
                    root._meroMap.fitBounds(bounds);
                }
                update(form);
            })
            .catch(function (error) { form.dataset.routeReady = ''; if (status) status.textContent = error.message; })
            .finally(function () { button.disabled = false; });
    }
    function initMap(root) {
        if (!window.google || !google.maps || root.dataset.mapReady === '1') return;
        var mapEl = root.querySelector('[data-mero-map]');
        if (!mapEl) return;
        root.dataset.mapReady = '1';
        var map = new google.maps.Map(mapEl, { center: { lat: 51.1657, lng: 10.4515 }, zoom: 6, mapTypeControl: false, streetViewControl: false });
        var geocoder = new google.maps.Geocoder();
        var markers = [];
        var clickCount = 0;
        map.addListener('click', function (event) {
            geocoder.geocode({ location: event.latLng }, function (results, status) {
                if (status !== 'OK' || !results || !results[0]) return;
                var form = root.querySelector('form');
                var fields = [form.querySelector('[name="from_address"]'), form.querySelector('[name="to_address"]')];
                var index = clickCount % 2;
                clickCount += 1;
                if (markers[index]) markers[index].setMap(null);
                markers[index] = new google.maps.Marker({ map: map, position: event.latLng, label: index === 0 ? 'A' : 'B' });
                fields[index].value = results[0].formatted_address;
                form.dataset.routeReady = '';
                if (index === 0) markers[1] && markers[1].setMap(null);
            });
        });
        ['from_address', 'to_address'].forEach(function (name) {
            var field = root.querySelector('[name="' + name + '"]');
            if (!field) return;
            var autocomplete = new google.maps.places.Autocomplete(field, { fields: ['formatted_address', 'place_id', 'geometry'] });
            autocomplete.addListener('place_changed', function () {
                var place = autocomplete.getPlace();
                if (place && place.formatted_address) field.value = place.formatted_address;
                if (place && place.geometry) { map.setCenter(place.geometry.location); map.setZoom(13); }
                var form = root.querySelector('form'); if (form) form.dataset.routeReady = '';
            });
        });
        root._meroMap = map;
    }
    window.meroTcMapsReady = function () { document.querySelectorAll('.mero-tc').forEach(initMap); };
    function loadMaps() {
        if (!MeroTC.maps || !MeroTC.maps.enabled || !MeroTC.maps.browserKey || window.google) return;
        var script = document.createElement('script');
        script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(MeroTC.maps.browserKey) + '&libraries=places,geometry&callback=meroTcMapsReady';
        script.async = true; script.defer = true; document.head.appendChild(script);
    }
    document.addEventListener('click', function (event) {
        var routeButton = event.target.closest('[data-mero-route]');
        if (routeButton) { var routeForm = routeButton.closest('form'); if (routeForm) calculateRoute(routeForm, routeButton); return; }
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
            if (event.target.name === 'distance_mode') {
                var manual = event.target.value === 'manual';
                var root = form.closest('.mero-tc');
                var mapPanel = root.querySelector('[data-mero-map-panel]');
                var distanceField = form.querySelector('[data-mero-manual-distance]');
                var rangePanel = form.querySelector('[data-mero-manual-range]');
                if (mapPanel) mapPanel.hidden = manual;
                if (distanceField) distanceField.hidden = !manual;
                if (rangePanel) rangePanel.hidden = !manual;
                update(form); return;
            }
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
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', loadMaps); else loadMaps();
    document.addEventListener('input', function (event) {
        if (event.target.matches('[data-distance-range]')) {
            var form = event.target.closest('form');
            var distance = form && form.querySelector('[name="distance"]');
            if (distance) distance.value = event.target.value;
            if (form) update(form);
        }
    });
}());