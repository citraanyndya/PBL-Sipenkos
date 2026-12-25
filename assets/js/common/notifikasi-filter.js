/* Filter notifikasi frontend. File eksternal agar sesuai Content Security Policy. */
(function () {
    'use strict';

    function pasangFilter(filter, list, itemSelector, empty) {
        if (!filter || !list) return;
        var items = Array.prototype.slice.call(list.querySelectorAll(itemSelector));

        filter.addEventListener('click', function (event) {
            var button = event.target.closest('[data-filter]');
            if (!button || !filter.contains(button)) return;

            Array.prototype.forEach.call(filter.querySelectorAll('[data-filter]'), function (chip) {
                var aktif = chip === button;
                chip.classList.toggle('aktif', aktif);
                chip.setAttribute('aria-pressed', aktif ? 'true' : 'false');
            });

            var value = button.getAttribute('data-filter');
            var shown = 0;
            items.forEach(function (item) {
                var match = value === 'semua'
                    || (value === 'baru' && item.getAttribute('data-baru') === '1')
                    || item.getAttribute('data-jenis') === value;
                item.hidden = !match;
                if (match) shown++;
            });
            if (empty) empty.hidden = shown > 0;
        });
    }

    pasangFilter(
        document.getElementById('chipFilter'),
        document.getElementById('notifList'),
        '.notif-item',
        document.getElementById('notifFilterKosong')
    );
    pasangFilter(
        document.getElementById('filterNotifikasi'),
        document.getElementById('daftarNotifikasi'),
        '.notif-item',
        document.getElementById('notifFilterKosong')
    );
})();
