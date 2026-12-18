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
    var quoteTimers = new WeakMap();
    var quoteSequence = new WeakMap();
    function scheduleUpdate(form) {
        if (quoteTimers.has(form)) window.clearTimeout(quoteTimers.get(form));
        quoteTimers.set(form, window.setTimeout(function () {
            quoteTimers.delete(form);
            update(form);
        }, 220));
    }
    function renderMoveDetails(form) {
        var root = form.closest('.mero-tc');
        var summary = root && root.querySelector('.mero-tc__summary');
        if (!summary) return;
        var liveMovers = summary.querySelector('[data-mero-movers]');
        if (liveMovers) {
            var moversField = form.querySelector('[name="movers"]');
            if (moversField) liveMovers.textContent = moversField.value || '2';
            return;
        }
        var language = root.dataset.language || 'en';
        var words = {
            en: ['Move details', 'Distance', 'Movers', 'Stairs', 'Services'],
            de: ['Umzugsdetails', 'Entfernung', 'Helfer', 'Etagen', 'Leistungen'],
            fa: ['جزئیات جابه‌جایی', 'مسافت', 'نیروها', 'طبقات', 'خدمات']
        };
        var labels = words[language] || words.en;
        var getValue = function (name, fallback) {
            var field = form.querySelector('[name="' + name + '"]');
            return field && field.value !== '' ? field.value : fallback;
        };
        var distance = getValue('distance', '0');
        var movers = getValue('movers', '0');
        var stairsFrom = getValue('stairs_from', '0');
        var stairsTo = getValue('stairs_to', '0');
        var selectedServices = form.querySelectorAll('input[name="addons[]"]:checked').length;
        var panel = summary.querySelector('.mero-tc__move-details');
        if (!panel) {
            panel = document.createElement('div');
            panel.className = 'mero-tc__move-details';
            panel.setAttribute('aria-label', labels[0]);
            var title = document.createElement('strong');
            title.className = 'mero-tc__move-details-title';
            title.textContent = labels[0];
            panel.appendChild(title);
            var list = document.createElement('div');
            list.className = 'mero-tc__move-details-grid';
            ['distance', 'movers', 'stairs', 'services'].forEach(function (key) {
                var item = document.createElement('div');
                item.className = 'mero-tc__move-detail';
                var label = document.createElement('span');
                label.setAttribute('data-detail-label', key);
                var value = document.createElement('b');
                value.setAttribute('data-detail-value', key);
                item.appendChild(label);
                item.appendChild(value);
                list.appendChild(item);
            });
            panel.appendChild(list);
            var firstLine = summary.querySelector('.mero-tc__line');
            summary.insertBefore(panel, firstLine || summary.querySelector('[data-mero-status]'));
        }
        panel.querySelector('.mero-tc__move-details-title').textContent = labels[0];
        var keys = ['distance', 'movers', 'stairs', 'services'];
        var values = [distance + ' km', movers, stairsFrom + ' + ' + stairsTo, String(selectedServices)];
        keys.forEach(function (key, index) {
            var label = panel.querySelector('[data-detail-label="' + key + '"]');
            var value = panel.querySelector('[data-detail-value="' + key + '"]');
            if (label) label.textContent = labels[index + 1];
            if (value) value.textContent = values[index];
        });
        var range = form.querySelector('[data-distance-range]');
        if (range) range.setAttribute('aria-valuetext', distance + ' km');
        var output = form.querySelector('[data-distance-output]');
        if (output) output.textContent = distance + ' km';
    }
    function update(form) {
        var root = form.closest('.mero-tc');
        if (!root) return;
        var status = root.querySelector('[data-mero-status]');
        var sequence = (quoteSequence.get(form) || 0) + 1;
        quoteSequence.set(form, sequence);
        if (status) status.textContent = getStrings(root).calculating;
        fetch(MeroTC.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: formatRequest(form) })
            .then(function (response) { return response.json(); })
            .then(function (response) {
                if (quoteSequence.get(form) !== sequence) return;
                if (!response || !response.success) throw new Error('quote');
                var d = response.data;
                ['total', 'total-line'].forEach(function (key) {
                    var el = root.querySelector('[data-mero-' + key + ']');
                    if (el) el.textContent = d.total;
                });
                [['base', d.base], ['extra', d.extra], ['adjustment', d.adjustment], ['discount', d.discount], ['tax', d.tax], ['subtotal', d.subtotal], ['total-line', d.total], ['deposit', d.deposit], ['movers', d.movers], ['duration', d.duration], ['truck', d.truck]].forEach(function (pair) {
                    var el = root.querySelector('[data-mero-' + pair[0] + ']');
                    if (el) el.textContent = pair[1];
                });
                var taxRate = root.querySelector('[data-mero-tax-rate]');
                if (taxRate) taxRate.textContent = d.tax_percent > 0 ? '(' + d.tax_percent + '%)' : '';
                var breakdown = root.querySelector('[data-mero-breakdown-items]');
                if (breakdown) {
                    breakdown.textContent = '';
                    var addItem = function (title, caption, amount) {
                        var row = document.createElement('div');
                        row.className = 'mero-tc__estimate-item';
                        var copy = document.createElement('span');
                        var heading = document.createElement('b');
                        var detail = document.createElement('small');
                        var price = document.createElement('strong');
                        heading.textContent = title || '';
                        detail.textContent = caption || '';
                        price.textContent = amount || '';
                        copy.appendChild(heading);
                        if (caption) copy.appendChild(detail);
                        row.appendChild(copy);
                        row.appendChild(price);
                        breakdown.appendChild(row);
                    };
                    var crew = d.movers + '-person crew · ' + d.duration + ' estimate · ' + d.truck + ' truck';
                    var moveTitle = [d.size_label, d.move_label].filter(Boolean).join(' ');
                    addItem(moveTitle || 'Moving service', crew, d.base);
                    (d.addons || []).forEach(function (addon) { addItem(addon.label, addon.caption, addon.price); });
                    if (d.non_addon_extra && d.non_addon_extra !== '—') {
                        addItem('Distance & crew services', d.distance + ' km · stairs and crew charges', d.non_addon_extra);
                    }
                    if (Number(d.adjustment_raw) !== 0) addItem('Service adjustment', '', d.adjustment);
                    if (Number(d.discount_raw) > 0) addItem('Discount', '', '−' + d.discount);
                }
                var depositSection = root.querySelector('[data-mero-deposit-section]');
                if (depositSection) depositSection.hidden = !d.deposit_percent || Number(d.total_raw) <= 0;
                if (status) status.textContent = '';
            })
            .catch(function () { if (quoteSequence.get(form) === sequence && status) status.textContent = getStrings(root).error; });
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
                Array.prototype.forEach.call(form.querySelectorAll('input[name="stairs_from"], input[name="stairs_to"]'), function (field) {
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                });
                renderMoveDetails(form);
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
                if (status) status.textContent = response.data.distance_km + ' km · ' + response.data.duration_text + (response.data.provider_label ? ' · ' + response.data.provider_label : '');
                if (response.data.geometry && root._meroMap && window.L) {
                    if (root._meroRouteLine) root._meroMap.removeLayer(root._meroRouteLine);
                    var latLngs = response.data.geometry.map(function (point) { return [point[1], point[0]]; });
                    root._meroRouteLine = L.polyline(latLngs, { color: '#2563eb', weight: 5, opacity: 0.9 }).addTo(root._meroMap);
                    root._meroMap.fitBounds(root._meroRouteLine.getBounds(), { padding: [24, 24] });
                }
                renderMoveDetails(form);
                update(form);
            })
            .catch(function (error) { form.dataset.routeReady = ''; if (status) status.textContent = error.message; })
            .finally(function () { button.disabled = false; });
    }
    var meroReverseGeocodeQueue = Promise.resolve();
    var meroReverseGeocodeLastRun = 0;
    function reverseGeocode(lat, lng, addressField, status, expectedValue) {
        meroReverseGeocodeQueue = meroReverseGeocodeQueue.then(function () {
            var wait = Math.max(0, 1100 - (Date.now() - meroReverseGeocodeLastRun));
            return new Promise(function (resolve) { window.setTimeout(resolve, wait); });
        }).then(function () {
            meroReverseGeocodeLastRun = Date.now();
            var url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lng);
            return fetch(url, { headers: { 'Accept': 'application/json' } });
        }).then(function (response) {
            if (!response.ok) throw new Error('Address lookup unavailable');
            return response.json();
        }).then(function (data) {
            if (addressField && addressField.value === expectedValue && data && data.display_name) {
                addressField.value = data.display_name;
            }
        }).catch(function () {
            if (status) status.textContent = 'Point selected. Address lookup is unavailable; route calculation can still continue.';
        });
    }
    function initMap(root) {
        if (!window.L || root.dataset.mapReady === '1') return;
        var mapEl = root.querySelector('[data-mero-map]');
        if (!mapEl) return;
        root.dataset.mapReady = '1';
        var map = L.map(mapEl, { scrollWheelZoom: false }).setView([51.1657, 10.4515], 6);
        L.tileLayer((MeroTC.maps && MeroTC.maps.tileUrl) || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap contributors</a>'
        }).addTo(map);
        var markers = [];
        var count = 0;
        map.on('click', function (event) {
            var form = root.querySelector('form');
            var index = count % 2;
            count += 1;
            var lat = event.latlng.lat.toFixed(6);
            var lng = event.latlng.lng.toFixed(6);
            var prefix = index === 0 ? 'from' : 'to';
            var latField = form.querySelector('[name="' + prefix + '_lat"]');
            var lngField = form.querySelector('[name="' + prefix + '_lng"]');
            var addressField = form.querySelector('[name="' + prefix + '_address"]');
            if (latField) latField.value = lat;
            if (lngField) lngField.value = lng;
            var coordinateLabel = (index === 0 ? 'Pickup' : 'Destination') + ' (' + lat + ', ' + lng + ')';
            if (addressField) addressField.value = coordinateLabel;
            if (markers[index]) map.removeLayer(markers[index]);
            markers[index] = L.marker(event.latlng).addTo(map).bindPopup(index === 0 ? 'A · Pickup' : 'B · Destination');
            markers[index].openPopup();
            if (index === 0 && markers[1]) { map.removeLayer(markers[1]); markers[1] = null; }
            form.dataset.routeReady = '';
            var status = root.querySelector('[data-mero-map-status]');
            if (status) status.textContent = markers[0] && markers[1] ? 'Both points selected. Calculate the driving route.' : (index === 0 ? 'Pickup selected. Now select the destination.' : 'Destination selected. Calculate the driving route.');
            if (addressField) reverseGeocode(lat, lng, addressField, status, coordinateLabel);
        });
        root._meroMap = map;
        window.setTimeout(function () { map.invalidateSize(); }, 150);
    }
    function loadMaps() {
        if (!MeroTC.maps || !MeroTC.maps.enabled || !window.L) return;
        document.querySelectorAll('.mero-tc').forEach(initMap);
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
                scheduleUpdate(form); return;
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
            renderMoveDetails(form);
            if (event.target !== range) scheduleUpdate(form);
        }
    });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', loadMaps); else loadMaps();
    document.addEventListener('change', function (event) {
        if (event.target.matches('.mero-tc__distance-mode input[name="distance_mode"]') && event.target.value === 'map') {
            var root = event.target.closest('.mero-tc');
            if (root && root._meroMap) window.setTimeout(function () { root._meroMap.invalidateSize(); }, 120);
        }
    });
    document.addEventListener('input', function (event) {
        if (event.target.matches('[data-distance-range]')) {
            var form = event.target.closest('form');
            var distance = form && form.querySelector('[name="distance"]');
            if (distance) distance.value = event.target.value;
            if (form) {
                renderMoveDetails(form);
                scheduleUpdate(form);
            }
            return;
        }
        var liveForm = event.target.closest('.mero-tc__form');
        if (liveForm && event.target.matches('input, select, textarea') && !event.target.matches('[type="checkbox"],[type="radio"]')) {
            scheduleUpdate(liveForm);
        }
    });

    function syncChoiceCards(select, group) {
        Array.prototype.forEach.call(group.querySelectorAll('[role="radio"]'), function (card, index) {
            var option = select.options[index];
            var selected = !!option && option.value === select.value;
            card.setAttribute('aria-checked', selected ? 'true' : 'false');
            card.tabIndex = selected ? 0 : -1;
        });
    }
    function getChoiceCardDirection(key, isRtl) {
        if (key === 'ArrowDown') return 1;
        if (key === 'ArrowUp') return -1;
        if (key === 'ArrowRight') return isRtl ? -1 : 1;
        if (key === 'ArrowLeft') return isRtl ? 1 : -1;
        return 0;
    }
    function enhanceReferenceUI() {
        var translations = {
            en: ['Tell us about your move', 'Add-ons (optional)', 'Where should we send your quote?'],
            de: ['Erzählen Sie uns von Ihrem Umzug', 'Zusatzleistungen (optional)', 'Wohin dürfen wir Ihr Angebot senden?'],
            fa: ['اطلاعات جابه‌جایی شما', 'خدمات جانبی (اختیاری)', 'اطلاعات تماس شما']
        };
        document.querySelectorAll('.mero-tc').forEach(function (root) {
            var form = root.querySelector('.mero-tc__form');
            if (!form || form.dataset.referenceUiReady === '1') return;
            form.dataset.referenceUiReady = '1';
            var labels = translations[root.dataset.language || 'en'] || translations.en;
            renderMoveDetails(form);

            var summary = root.querySelector('.mero-tc__summary');
            var total = summary && summary.querySelector('[data-mero-total]');
            if (summary && total && !total.classList.contains('mero-tc__estimate-total') && !summary.querySelector('[data-mero-summary-toggle]')) {
                var language = root.dataset.language || 'en';
                var toggleLabels = {
                    en: ['Show price breakdown', 'Hide price breakdown'],
                    de: ['Preisaufschlüsselung anzeigen', 'Preisaufschlüsselung ausblenden'],
                    fa: ['نمایش جزئیات قیمت', 'بستن جزئیات قیمت']
                };
                var words = toggleLabels[language] || toggleLabels.en;
                var toggle = document.createElement('button');
                toggle.type = 'button';
                toggle.className = 'mero-tc__summary-toggle';
                toggle.setAttribute('data-mero-summary-toggle', '');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.textContent = words[0];
                toggle.addEventListener('click', function () {
                    var expanded = summary.classList.toggle('mero-tc__summary--expanded');
                    toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                    toggle.textContent = expanded ? words[1] : words[0];
                });
                total.insertAdjacentElement('afterend', toggle);
            }
            var firstChoice = form.querySelector('select[name="move_type"]');
            if (firstChoice) {
                var heading = document.createElement('div');
                heading.className = 'mero-tc__step-heading';
                heading.setAttribute('data-mero-step', '1');
                var number = document.createElement('span');
                number.className = 'mero-tc__step-number';
                number.textContent = '1';
                var title = document.createElement('span');
                title.textContent = labels[0];
                heading.appendChild(number);
                heading.appendChild(title);
                form.insertBefore(heading, firstChoice.closest('label'));
            }
            ['move_type', 'space_size'].forEach(function (name) {
                var select = form.querySelector('select[name="' + name + '"]');
                if (!select || select.dataset.cardsReady === '1') return;
                var label = select.closest('label');
                var group = document.createElement('div');
                group.className = 'mero-tc__choice-grid' + (name === 'space_size' ? ' mero-tc__choice-grid--space-size' : '');
                group.setAttribute('role', 'radiogroup');
                group.setAttribute('aria-label', label ? label.firstChild.textContent.trim() : name);
                Array.prototype.forEach.call(select.options, function (option) {
                    var card = document.createElement('button');
                    card.type = 'button';
                    card.className = 'mero-tc__choice-card';
                    card.setAttribute('role', 'radio');
                    card.setAttribute('aria-checked', option.selected ? 'true' : 'false');
                    card.tabIndex = option.selected ? 0 : -1;
                    var cardTitle = document.createElement('span');
                    cardTitle.className = 'mero-tc__choice-title';
                    cardTitle.textContent = option.textContent;
                    card.appendChild(cardTitle);
                    if (name === 'space_size') {
                        var recommendedMovers = option.getAttribute('data-recommended-movers') || '';
                        var volume = String(option.value || '').trim();
                        if (/^\\d+$/.test(volume) && recommendedMovers) {
                            var caption = document.createElement('small');
                            caption.className = 'mero-tc__choice-caption';
                            caption.textContent = '~' + Number(volume).toLocaleString() + ' cu ft · ' + recommendedMovers + ' movers';
                            card.appendChild(caption);
                        }
                    }
                    card.addEventListener('click', function () {
                        select.value = option.value;
                        syncChoiceCards(select, group);
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                    card.addEventListener('keydown', function (event) {
                        var cards = Array.prototype.slice.call(group.querySelectorAll('[role="radio"]'));
                        if (!cards.length) return;
                        if (event.key === 'Home' || event.key === 'End') {
                            event.preventDefault();
                            var edgeCard = event.key === 'Home' ? cards[0] : cards[cards.length - 1];
                            edgeCard.focus();
                            edgeCard.click();
                            return;
                        }
                        var direction = getChoiceCardDirection(event.key, root.getAttribute('dir') === 'rtl' || root.dataset.language === 'fa');
                        if (!direction) return;
                        event.preventDefault();
                        var current = cards.indexOf(card);
                        var next = cards[(current + direction + cards.length) % cards.length];
                        next.focus();
                        next.click();
                    });
                    group.appendChild(card);
                });
                select.classList.add('mero-tc__choice-select');
                select.tabIndex = -1;
                select.setAttribute('aria-hidden', 'true');
                label.appendChild(group);
                select.addEventListener('change', function () { syncChoiceCards(select, group); });
                select.dataset.cardsReady = '1';
            });
            var stairControlLabels = {
                en: {
                    stairs_from: ['Decrease pickup floors', 'Increase pickup floors'],
                    stairs_to: ['Decrease drop-off floors', 'Increase drop-off floors']
                },
                de: {
                    stairs_from: ['Etagen am Abholort verringern', 'Etagen am Abholort erhöhen'],
                    stairs_to: ['Etagen am Zielort verringern', 'Etagen am Zielort erhöhen']
                },
                fa: {
                    stairs_from: ['کاهش طبقات مبدأ', 'افزایش طبقات مبدأ'],
                    stairs_to: ['کاهش طبقات مقصد', 'افزایش طبقات مقصد']
                }
            };
            var stepperWords = stairControlLabels[root.dataset.language || 'en'] || stairControlLabels.en;
            Array.prototype.forEach.call(form.querySelectorAll('input[name="stairs_from"], input[name="stairs_to"]'), function (field) {
                if (field.dataset.stepperReady === '1') return;
                var fieldName = field.name;
                var words = stepperWords[fieldName];
                var wrapper = document.createElement('div');
                wrapper.className = 'mero-tc__number-stepper';
                field.parentNode.insertBefore(wrapper, field);
                var decrease = document.createElement('button');
                decrease.type = 'button';
                decrease.className = 'mero-tc__stepper-button';
                decrease.textContent = '−';
                decrease.setAttribute('aria-label', words[0]);
                var increase = document.createElement('button');
                increase.type = 'button';
                increase.className = 'mero-tc__stepper-button';
                increase.textContent = '+';
                increase.setAttribute('aria-label', words[1]);
                wrapper.appendChild(decrease);
                wrapper.appendChild(field);
                wrapper.appendChild(increase);
                var syncButtons = function () {
                    var value = Number(field.value || 0);
                    var minimum = field.min === '' ? -Infinity : Number(field.min);
                    var maximum = field.max === '' ? Infinity : Number(field.max);
                    decrease.disabled = value <= minimum;
                    increase.disabled = value >= maximum;
                };
                var adjust = function (amount) {
                    var minimum = field.min === '' ? 0 : Number(field.min);
                    var maximum = field.max === '' ? 100 : Number(field.max);
                    var current = Number(field.value || 0);
                    var next = Math.min(maximum, Math.max(minimum, current + amount));
                    if (next === current) return;
                    field.value = String(next);
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                    field.dispatchEvent(new Event('change', { bubbles: true }));
                };
                decrease.addEventListener('click', function () { adjust(-1); });
                increase.addEventListener('click', function () { adjust(1); });
                field.addEventListener('input', syncButtons);
                field.addEventListener('change', syncButtons);
                field.dataset.stepperReady = '1';
                syncButtons();
            });
            var distanceRange = form.querySelector('[data-distance-range]');
            if (distanceRange && !form.querySelector('[data-distance-output]')) {
                var distanceOutput = document.createElement('output');
                distanceOutput.setAttribute('data-distance-output', '');
                distanceOutput.setAttribute('aria-hidden', 'true');
                distanceRange.insertAdjacentElement('afterend', distanceOutput);
                distanceOutput.textContent = (form.querySelector('[name="distance"]') || distanceRange).value + ' km';
            }
            var addonFieldset = Array.prototype.find.call(form.querySelectorAll('fieldset'), function (fieldset) {
                return !fieldset.classList.contains('mero-tc__distance-mode') && !fieldset.classList.contains('mero-tc__customer');
            });
            var customerFieldset = form.querySelector('.mero-tc__customer');
            [[addonFieldset, 2, labels[1]], [customerFieldset, 3, labels[2]]].forEach(function (item) {
                if (!item[0]) return;
                var heading = document.createElement('div');
                heading.className = 'mero-tc__step-heading';
                heading.setAttribute('data-mero-step', String(item[1]));
                var number = document.createElement('span');
                number.className = 'mero-tc__step-number';
                number.textContent = String(item[1]);
                var title = document.createElement('span');
                title.textContent = item[2];
                heading.appendChild(number);
                heading.appendChild(title);
                form.insertBefore(heading, item[0]);
            });
            scheduleUpdate(form);
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', enhanceReferenceUI);
    } else {
        enhanceReferenceUI();
    }
}());