/* Riwayat pembayaran: filter bulan auto-submit + dialog lihat bukti */
(function () {
    'use strict';

    // Auto-submit saat pilih bulan
    var select = document.getElementById('filterBulan');
    if (select) {
        select.addEventListener('change', function () {
            document.getElementById('formFilter').submit();
        });
    }

    // Dialog lihat bukti
    var dialog  = document.getElementById('dialogBukti');
    var gambar  = document.getElementById('gambarBukti');
    var lblTgl  = document.getElementById('dialogTgl');
    if (!dialog) return;

    document.querySelectorAll('.btn-lihat-bukti').forEach(function (btn) {
        btn.addEventListener('click', function () {
            gambar.src   = btn.dataset.bukti || '';
            if (lblTgl) lblTgl.textContent = btn.dataset.tgl || '';
            if (dialog.showModal) {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', '');
            }
        });
    });

    var tutup = document.getElementById('tutupBukti');
    if (tutup) tutup.addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('click', function (e) {
        if (e.target === dialog) dialog.close();
    });
})();
