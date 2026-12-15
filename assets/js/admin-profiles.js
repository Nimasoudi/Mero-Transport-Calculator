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
            var count = list.querySelectorAll('[data-mero-profile]').length;
            add.disabled = count >= (window.MeroTCAdmin && MeroTCAdmin.maxProfiles ? MeroTCAdmin.maxProfiles : 30);
        }

        add.addEventListener('click', function () {
            var count = list.querySelectorAll('[data-mero-profile]').length;
            if (count >= 30) return;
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
