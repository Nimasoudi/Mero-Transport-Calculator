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
