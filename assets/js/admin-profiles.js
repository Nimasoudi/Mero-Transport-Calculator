(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        var root = document.querySelector('.mero-tc-admin');
        if (!root) return;
        var list = root.querySelector('[data-mero-profiles]');
        var add = root.querySelector('[data-mero-add-profile]');
        var template = root.querySelector('#tmpl-mero-tc-profile');
        if (!list || !add || !template) return;

        function updateAddState() {
            add.disabled = list.querySelectorAll('[data-mero-profile]').length >= 30;
        }

        function addField(row, title, name, type, value, required) {
            var label = document.createElement('label');
            label.appendChild(document.createTextNode(title));
            var input = document.createElement('input');
            input.type = type;
            input.name = name;
            input.value = value || '';
            if (type === 'number') { input.min = '0'; input.step = '0.01'; }
            if (required) input.required = true;
            label.appendChild(input);
            row.appendChild(label);
        }

        function addAddonRow(card) {
            var addonList = card.querySelector('[data-mero-addon-list]');
            if (!addonList) return;
            var index = parseInt(addonList.dataset.nextIndex || addonList.querySelectorAll('[data-mero-addon]').length, 10);
            addonList.dataset.nextIndex = String(index + 1);
            var prefix = addonList.dataset.name + '[' + index + ']';
            var row = document.createElement('div');
            row.className = 'mero-tc-addon-row';
            row.setAttribute('data-mero-addon', '');
            var labels = window.MeroTCAdmin && MeroTCAdmin.addonLabels ? MeroTCAdmin.addonLabels : { key: 'Key', label: 'Label', price: 'Price', remove: 'Remove' };
            addField(row, labels.key, prefix + '[key]', 'text', '', true);
            addField(row, labels.label, prefix + '[label]', 'text', '', true);
            addField(row, labels.caption || 'Caption / short description', prefix + '[caption]', 'text', '', false);
            addField(row, labels.price, prefix + '[price]', 'number', '0', true);
            var remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'button-link-delete';
            remove.textContent = labels.remove;
            remove.setAttribute('data-mero-remove-addon', '');
            row.appendChild(remove);
            addonList.appendChild(row);
            var first = row.querySelector('input');
            if (first) first.focus();
        }

        function addOptionRow(group, trigger) {
            var editor = trigger && trigger.closest('[data-mero-option-editor]');
            var listEl = editor && editor.querySelector('[data-mero-option-list="' + group + '"]');
            if (!listEl) return;
            var index = 'new' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6);
            var prefix = listEl.dataset.name + '[' + index + ']';
            var row = document.createElement('div');
            row.className = 'mero-tc-option-row';
            row.setAttribute('data-mero-option', '');
            var labels = window.MeroTCAdmin && MeroTCAdmin.optionLabels ? MeroTCAdmin.optionLabels : {};
            if (group === 'move_types') {
                addField(row, labels.key || 'Key', prefix + '[key]', 'text', '', true);
                addField(row, labels.label || 'Label', prefix + '[label]', 'text', '', true);
                addField(row, labels.multiplier || 'Multiplier', prefix + '[multiplier]', 'number', '1', true);
                addField(row, labels.fixedFee || 'Fixed fee', prefix + '[fixed_fee]', 'number', '0', true);
            } else {
                addField(row, labels.keySize || 'Size key (numeric)', prefix + '[key]', 'number', '', true);
                var sizeKey = row.querySelector('input[name="' + prefix + '[key]"]');
                if (sizeKey) { sizeKey.min = '1'; sizeKey.max = '100000'; sizeKey.step = '1'; }
                addField(row, labels.label || 'Label', prefix + '[label]', 'text', '', true);
                addField(row, labels.fixedFee || 'Fixed fee', prefix + '[fixed_fee]', 'number', '0', true);
                addField(row, labels.movers || 'Recommended movers', prefix + '[recommended_movers]', 'number', '2', true);
                var movers = row.querySelector('input[name="' + prefix + '[recommended_movers]"]');
                if (movers) { movers.min = '1'; movers.max = '20'; movers.step = '1'; }
            }
            addField(row, labels.order || 'Order', prefix + '[order]', 'number', String((listEl.querySelectorAll('[data-mero-option]').length + 1) * 10), false);
            var enabled = document.createElement('label');
            enabled.className = 'mero-tc-option-row__enabled';
            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = prefix + '[enabled]';
            hidden.value = '0';
            var checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = prefix + '[enabled]';
            checkbox.value = '1';
            checkbox.checked = true;
            enabled.appendChild(hidden);
            enabled.appendChild(checkbox);
            enabled.appendChild(document.createTextNode(' ' + (labels.enabled || 'Enabled')));
            row.appendChild(enabled);
            var remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'button-link-delete';
            remove.textContent = labels.remove || 'Remove';
            remove.setAttribute('data-mero-remove-option', '');
            row.appendChild(remove);
            listEl.appendChild(row);
            var first = row.querySelector('input');
            if (first) first.focus();
        }

        root.addEventListener('click', function (event) {
            var addOption = event.target.closest('[data-mero-add-option]');
            if (addOption) {
                addOptionRow(addOption.getAttribute('data-mero-add-option'), addOption);
                return;
            }
            var removeOption = event.target.closest('[data-mero-remove-option]');
            if (removeOption) {
                var optionRow = removeOption.closest('[data-mero-option]');
                if (optionRow) optionRow.remove();
            }
        });

        add.addEventListener('click', function () {
            if (list.querySelectorAll('[data-mero-profile]').length >= 30) return;
            var index = 'new' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6);
            var wrapper = document.createElement('div');
            wrapper.innerHTML = template.innerHTML.replace(/__INDEX__/g, index).trim();
            var card = wrapper.firstElementChild;
            if (!card) return;
            list.appendChild(card);
            var first = card.querySelector('input[type="text"]');
            if (first) first.focus();
            updateAddState();
        });

        list.addEventListener('click', function (event) {
            var addAddon = event.target.closest('[data-mero-add-addon]');
            if (addAddon) {
                addAddonRow(addAddon.closest('[data-mero-profile]'));
                return;
            }
            var removeAddon = event.target.closest('[data-mero-remove-addon]');
            if (removeAddon) {
                var addonRow = removeAddon.closest('[data-mero-addon]');
                if (addonRow) addonRow.remove();
                return;
            }
            var remove = event.target.closest('[data-mero-remove-profile]');
            if (!remove) return;
            if (!window.confirm(window.MeroTCAdmin && MeroTCAdmin.confirmRemove ? MeroTCAdmin.confirmRemove : 'Remove this pricing profile?')) return;
            var card = remove.closest('[data-mero-profile]');
            if (card) card.remove();
            updateAddState();
        });

        updateAddState();
    });
}());
