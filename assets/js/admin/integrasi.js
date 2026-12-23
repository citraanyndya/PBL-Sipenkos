/* Penghubung admin tim <-> backend:
   1. Dialog konfirmasi untuk form berisiko + cegah kirim ganda
   2. Auto-submit filter dropdown cabang kos (tanpa inline JS, patuh CSP)
   3. Pembatasan tombol "Tagih" maksimal 1x klik per hari per tagihan (anti-spam notifikasi)
   4. Simulasi UI Verifikasi Data Pribadi (KTP) terpisah dari Verifikasi Pembayaran
*/
(function () {
    'use strict';

    function hariIniIso() {
        var d = new Date();
        var m = ('0' + (d.getMonth() + 1)).slice(-2);
        var t = ('0' + d.getDate()).slice(-2);
        return d.getFullYear() + '-' + m + '-' + t;
    }

    function bacaJson(kunci, bawaan) {
        try {
            var v = localStorage.getItem('sipenkos:' + kunci);
            return v ? JSON.parse(v) : bawaan;
        } catch (err) {
            return bawaan;
        }
    }

    function simpanJson(kunci, nilai) {
        try {
            localStorage.setItem('sipenkos:' + kunci, JSON.stringify(nilai));
        } catch (err) { /* abaikan mode privat */ }
    }

    // 1. Auto-submit dropdown filter cabang ([data-auto-submit])
    document.addEventListener('change', function (e) {
        var el = e.target;
        if (el && el.matches('[data-auto-submit]') && el.form) {
            el.form.submit();
        }
    });

    function kunciSubmitForm(form) {
        form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = true; });
        if (form.id) {
            document.querySelectorAll('button[type="submit"][form="' + form.id + '"]').forEach(function (b) { b.disabled = true; });
        }
    }

    // 2. Dialog konfirmasi form hapus & form konfirmasi (batal tidak mengunci tombol)
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.dataset.dikonfirmasi === '1') { return; }
        var hapus = form.classList.contains('form-hapus');
        var umum = form.classList.contains('form-konfirmasi');
        if (!hapus && !umum) { return; }
        e.preventDefault();
        var nama = 'data ini';
        if (hapus) {
            var sel = form.closest('tr') ? form.closest('tr').querySelector('td') : null;
            if (sel) { nama = sel.textContent.trim().replace(/\s+/g, ' '); }
        }
        var opsi = hapus
            ? { title: 'Hapus data?', text: 'Yakin ingin menghapus "' + nama + '"? Tindakan ini tidak dapat dibatalkan.', tone: 'danger', okLabel: 'Ya, Hapus' }
            : { title: form.dataset.judulKonfirmasi || 'Konfirmasi', text: form.dataset.konfirmasi || 'Yakin melanjutkan?', tone: form.dataset.tone || 'primary', okLabel: form.dataset.ok || 'Ya, Lanjutkan' };
        if (window.App && window.App.confirm) {
            window.App.confirm(opsi).then(function (ya) {
                if (!ya) { return; }
                form.dataset.dikonfirmasi = '1';
                kunciSubmitForm(form);
                form.submit();
            });
        } else if (window.confirm(opsi.text)) {
            form.dataset.dikonfirmasi = '1';
            kunciSubmitForm(form);
            form.submit();
        }
    });

    // Cegah klik ganda hanya pada form server-side biasa (bukan form-konfirmasi / form-hapus)
    document.querySelectorAll('form:not([data-ktp-form]):not(.form-konfirmasi):not(.form-hapus)').forEach(function (f) {
        f.addEventListener('submit', function (ev) {
            if (ev.defaultPrevented) { return; }
            window.setTimeout(function () {
                kunciSubmitForm(f);
            }, 0);
        });
    });

    // 3. Pembatasan Tombol "Tagih" maksimal 1 kali per hari (Cegah Spam Notifikasi)
    function kunciTombolTagih(btn) {
        btn.disabled = true;
        btn.classList.add('is-locked');
        btn.textContent = 'Ditagih Hari Ini';
        btn.title = 'Pengingat tagihan sudah dikirim hari ini. Baru dapat diklik kembali besok.';
    }

    function initTombolTagih() {
        var logTagih = bacaJson('tagih_harian', {});
        var hariIni = hariIniIso();
        document.querySelectorAll('[data-tagih-btn]').forEach(function (btn) {
            var id = btn.getAttribute('data-tagih-id');
            var sudahServer = btn.getAttribute('data-sudah-ditagih') === '1';
            if (sudahServer || (id && logTagih[id] === hariIni)) {
                kunciTombolTagih(btn);
            }
        });
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-tagih-btn]');
        if (!btn || btn.disabled) { return; }
        e.preventDefault();
        var id = btn.getAttribute('data-tagih-id') || '';
        var nama = btn.getAttribute('data-tagih-nama') || 'penghuni';
        var sisa = btn.getAttribute('data-tagih-nominal') || '';
        var hariIni = hariIniIso();
        var logTagih = bacaJson('tagih_harian', {});
        if (id && logTagih[id] === hariIni) {
            kunciTombolTagih(btn);
            return;
        }
        var pesan = 'Kirim notifikasi pengingat tagihan' + (sisa ? ' sebesar ' + sisa : '') + ' ke ' + nama + '? Tombol Tagih hanya bisa ditekan 1 kali sehari agar tidak memicu spam.';
        var eksekusi = function (ya) {
            if (!ya) { return; }
            if (id) {
                var terbaru = bacaJson('tagih_harian', {});
                terbaru[id] = hariIni;
                simpanJson('tagih_harian', terbaru);
            }
            kunciTombolTagih(btn);
            if (window.App && window.App.toast) {
                window.App.toast('Notifikasi tagihan dikirim ke ' + nama + '. Tombol dikunci hingga besok.');
            }
            // Jika nanti backend menambahkan form POST penagihan, otomatis submit formnya:
            var formTagih = btn.closest('form[data-backend-tagih="1"]');
            if (formTagih) { formTagih.submit(); }
        };
        if (window.App && window.App.confirm) {
            window.App.confirm({ title: 'Kirim Pengingat Tagihan?', text: pesan, tone: 'primary', okLabel: 'Kirim Tagihan' }).then(eksekusi);
        } else {
            eksekusi(window.confirm(pesan));
        }
    });

    // 4. Verifikasi Data Pribadi / KTP (terpisah dari Verifikasi Bukti Pembayaran)
    function renderBadgeKtp(el, data) {
        if (!el || !data) { return; }
        var valid = data.status === 'valid';
        var kelas = valid ? 'badge-success' : 'badge-danger';
        var teks = valid ? 'KTP Valid' : 'KTP Ditolak (Perlu Perbaikan)';
        el.innerHTML = '<span class="badge ' + kelas + '"><span class="badge-dot"></span><span class="badge-label">' + teks + '</span></span>';
    }

    function initStatusKtp() {
        var petaKtp = bacaJson('status_ktp', {});
        document.querySelectorAll('[data-ktp-slot]').forEach(function (slot) {
            var idPenghuni = slot.getAttribute('data-ktp-slot');
            if (idPenghuni && petaKtp[idPenghuni]) {
                renderBadgeKtp(slot, petaKtp[idPenghuni]);
            }
        });
        var catatanBox = document.querySelector('[data-ktp-alasan-box]');
        if (catatanBox) {
            var idP = catatanBox.getAttribute('data-ktp-alasan-box');
            if (idP && petaKtp[idP] && petaKtp[idP].status === 'ditolak' && petaKtp[idP].alasan) {
                catatanBox.hidden = false;
                var teksAlasan = catatanBox.querySelector('[data-ktp-alasan-teks]');
                if (teksAlasan) { teksAlasan.textContent = petaKtp[idP].alasan; }
            }
        }
    }

    document.addEventListener('submit', function (e) {
        var form = e.target.closest('form[data-ktp-form]');
        if (!form) { return; }
        // Jika backend sudah memasang atribut action nyata (bukan "#"), biarkan server memproses
        var actionAttr = form.getAttribute('action') || '#';
        if (actionAttr !== '#' && actionAttr !== '') { return; }
        e.preventDefault();
        var idPenghuni = form.getAttribute('data-id-penghuni') || '';
        var keputusan = form.getAttribute('data-ktp-keputusan') || 'valid';
        var inputAlasan = form.querySelector('input[name="alasan_tolak_ktp"]');
        var alasan = inputAlasan ? inputAlasan.value.trim() : '';
        if (keputusan === 'ditolak' && !alasan) {
            if (inputAlasan) { inputAlasan.focus(); }
            return;
        }
        var petaKtp = bacaJson('status_ktp', {});
        petaKtp[idPenghuni] = { status: keputusan, alasan: alasan, waktu: hariIniIso() };
        simpanJson('status_ktp', petaKtp);

        document.querySelectorAll('[data-ktp-slot="' + idPenghuni + '"]').forEach(function (slot) {
            renderBadgeKtp(slot, petaKtp[idPenghuni]);
        });
        var catatanBox = document.querySelector('[data-ktp-alasan-box="' + idPenghuni + '"]');
        if (catatanBox) {
            if (keputusan === 'ditolak') {
                catatanBox.hidden = false;
                var t = catatanBox.querySelector('[data-ktp-alasan-teks]');
                if (t) { t.textContent = alasan; }
            } else {
                catatanBox.hidden = true;
            }
        }
        if (window.App && window.App.toast) {
            if (keputusan === 'valid') {
                window.App.toast('Data pribadi & KTP ditandai Valid untuk arsip pelaporan kelurahan.');
            } else {
                window.App.toast('KTP ditandai perlu perbaikan. Penghuni tetap bisa menempati kamar & menerima alert unggah ulang KTP.', 'info');
            }
        }
    });

    initTombolTagih();
    initStatusKtp();

    // 5. Dropdown Status Kamar pada Kelola Data Kamar (Tersedia / Renovasi / Menunggak)
    function initDropdownStatusKamar() {
        var petaStatus = bacaJson('status_kamar_kelola', {});
        document.querySelectorAll('select[data-kamar-status-id]').forEach(function (sel) {
            var id = sel.getAttribute('data-kamar-status-id');
            if (id && petaStatus[id] && ['tersedia', 'renovasi', 'menunggak'].indexOf(petaStatus[id]) !== -1) {
                sel.value = petaStatus[id];
            }
            sel.setAttribute('data-tone', sel.value);
            sel.addEventListener('change', function () {
                var val = sel.value;
                sel.setAttribute('data-tone', val);
                if (id) {
                    var terbaru = bacaJson('status_kamar_kelola', {});
                    terbaru[id] = val;
                    simpanJson('status_kamar_kelola', terbaru);
                }
                var noLabel = sel.getAttribute('data-kamar-label') || 'Kamar';
                var teks = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : val;
                if (window.App && window.App.toast) {
                    window.App.toast('Status ' + noLabel + ' diubah menjadi ' + teks + '.');
                }
            });
        });
    }
    initDropdownStatusKamar();

    // 6. Auto-fill Nomor Kamar, Harga Sewa & Fasilitas saat memilih Tipe Kamar di Tambah Kamar
    function initFormTambahKamar() {
        var form = document.querySelector('form[data-form-tambah-kamar]');
        if (!form) { return; }
        var rawMap = form.getAttribute('data-tipe-map');
        if (!rawMap) { return; }
        var petaTipe = {};
        try {
            petaTipe = JSON.parse(rawMap);
        } catch (err) {
            return;
        }
        var selTipe = form.querySelector('#kelas_kamar');
        var inpNomor = form.querySelector('#nomor_kamar');
        var inpHarga = form.querySelector('#harga_sewa');
        var checkboxes = form.querySelectorAll('input[name="fasilitas[]"]');
        if (!selTipe) { return; }

        selTipe.addEventListener('change', function () {
            var info = petaTipe[selTipe.value];
            if (!info) { return; }
            if (inpNomor && info.nomor) {
                inpNomor.value = info.nomor;
            }
            if (inpHarga && info.harga) {
                inpHarga.value = info.harga;
            }
            var daftarFas = Array.isArray(info.fasilitas) ? info.fasilitas.map(Number) : [];
            checkboxes.forEach(function (cb) {
                cb.checked = daftarFas.indexOf(Number(cb.value)) !== -1;
            });
        });
    }
    initFormTambahKamar();

    // 7. Fallback gambar otomatis (patuh CSP tanpa inline onerror) bila berkas upload tidak tersedia
    document.addEventListener('error', function (e) {
        var img = e.target;
        if (!img || img.tagName !== 'IMG') { return; }
        var fb = img.getAttribute('data-fallback-src');
        if (!fb || img.getAttribute('data-fallback-applied') === '1') { return; }
        img.setAttribute('data-fallback-applied', '1');
        img.src = fb;
        if (img.hasAttribute('data-zoom')) {
            img.setAttribute('data-zoom', fb);
        }
    }, true);

    // 8. Input Nominal Rupiah (format ribuan otomatis mis. 50.000 / 49.999 + validasi > 0)
    function bersihkanDigitRupiah(val) {
        var s = String(val || '').trim().replace(/^(rp|idr)\s*/i, '');
        if (!s || s.charAt(0) === '-') { return ''; }
        s = s.replace(/[.,]\d{1,2}$/, '');
        return s.replace(/\D+/g, '').replace(/^0+/, '');
    }

    function formatRibuanIndo(digits) {
        if (!digits) { return ''; }
        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function initInputRupiah() {
        document.querySelectorAll('input[data-input-rupiah]').forEach(function (inp) {
            var awal = bersihkanDigitRupiah(inp.value);
            if (awal) {
                inp.value = formatRibuanIndo(awal);
            }

            inp.addEventListener('input', function () {
                var digits = inp.value.replace(/\D+/g, '').replace(/^0+/, '');
                inp.value = formatRibuanIndo(digits);
                if (!digits || Number(digits) < 1) {
                    inp.setCustomValidity('Nominal harus lebih besar dari 0.');
                } else {
                    inp.setCustomValidity('');
                }
            });

            var form = inp.form;
            if (form) {
                form.addEventListener('submit', function (e) {
                    var digits = bersihkanDigitRupiah(inp.value);
                    if (!digits || Number(digits) < 1) {
                        inp.setCustomValidity('Nominal harus lebih besar dari 0.');
                        inp.reportValidity();
                        e.preventDefault();
                        return;
                    }
                    inp.setCustomValidity('');
                    inp.value = digits;
                });
            }
        });
    }
    initInputRupiah();

    // 9. Verifikasi Satu-per-Satu pada Calon Penghuni (Box Bukti Bayar & Box KTP terpisah dari tombol ACC Semua)
    function tandaiBoxBuktiTerverifikasi(idPemesanan) {
        var badgeSlot = document.querySelector('[data-badge-bukti-slot]');
        if (badgeSlot) {
            badgeSlot.innerHTML = '<span class="badge badge-success"><span class="badge-dot"></span><span class="badge-label">Terverifikasi</span></span>';
        }
        var aksiSlot = document.querySelector('[data-aksi-bukti-slot]');
        if (aksiSlot) {
            aksiSlot.innerHTML = '<div class="banner banner-success"><div class="banner-body">'
                + '<span>Bukti pembayaran telah disetujui. Silakan verifikasi KTP pada kotak di sebelah kanan, atau klik <strong>ACC Semua</strong> di atas.</span>'
                + '</div></div>';
        }
    }

    function initVerifikasiSatuanCalon() {
        var grid = document.querySelector('.verify-split-grid[data-id-pemesanan]');
        if (!grid || grid.getAttribute('data-calon-penghuni') !== '1') { return; }
        var idPemesanan = grid.getAttribute('data-id-pemesanan');
        var statusKtp = grid.getAttribute('data-ktp-status') || '';
        var mapBukti = bacaJson('verif_bukti_calon', {});

        if (idPemesanan && mapBukti[idPemesanan]) {
            if (statusKtp === 'diterima') {
                // Kedua dokumen sudah disetujui satu per satu -> langsung selesaikan ACC reservasi
                delete mapBukti[idPemesanan];
                simpanJson('verif_bukti_calon', mapBukti);
                var formAcc = document.getElementById('form-acc-semua');
                if (formAcc) {
                    formAcc.dataset.dikonfirmasi = '1';
                    formAcc.submit();
                    return;
                }
            } else {
                tandaiBoxBuktiTerverifikasi(idPemesanan);
            }
        }

        var btnBukti = grid.querySelector('[data-terima-bukti-satuan]');
        if (btnBukti) {
            btnBukti.addEventListener('click', function () {
                var nama = btnBukti.getAttribute('data-nama-penghuni') || 'calon penghuni';
                var lanjut = function (ya) {
                    if (!ya) { return; }
                    var terbaru = bacaJson('verif_bukti_calon', {});
                    terbaru[idPemesanan] = true;
                    simpanJson('verif_bukti_calon', terbaru);
                    tandaiBoxBuktiTerverifikasi(idPemesanan);
                    if (window.App && window.App.toast) {
                        window.App.toast('Bukti bayar ' + nama + ' disetujui. Lanjutkan verifikasi KTP di sebelah kanan.');
                    }
                };
                if (window.App && window.App.confirm) {
                    window.App.confirm({
                        title: 'Terima Bukti Bayar?',
                        text: 'Setujui bukti pembayaran dari ' + nama + '? Setelah ini kamu tetap dapat memeriksa KTP di kotak sebelah kanan.',
                        tone: 'primary',
                        okLabel: 'Ya, Terima Bukti Bayar'
                    }).then(lanjut);
                } else {
                    lanjut(window.confirm('Setujui bukti pembayaran dari ' + nama + '?'));
                }
            });
        }

        // Bila bukti bayar sudah disetujui lebih dulu lalu admin menekan Terima KTP, otomatis selesaikan ACC reservasi
        var formTerimaKtp = grid.querySelector('form[data-form-terima-ktp]');
        if (formTerimaKtp) {
            formTerimaKtp.addEventListener('submit', function (e) {
                var terbaru = bacaJson('verif_bukti_calon', {});
                if (idPemesanan && terbaru[idPemesanan]) {
                    var formAcc = document.getElementById('form-acc-semua');
                    if (formAcc) {
                        e.preventDefault();
                        delete terbaru[idPemesanan];
                        simpanJson('verif_bukti_calon', terbaru);
                        formAcc.dataset.dikonfirmasi = '1';
                        formAcc.submit();
                    }
                }
            });
        }
    }
    initVerifikasiSatuanCalon();
})();

/* Kolom nominal Rupiah: tampilkan pemisah ribuan saat mengetik (50000 -> 50.000).
   Server tetap memvalidasi ulang lewat input_rupiah(), jadi 50000 / 50.000 / 50,000 sama-sama diterima. */
(function () {
    'use strict';
    document.querySelectorAll('input[data-rupiah]').forEach(function (el) {
        el.addEventListener('input', function () {
            var digit = el.value.replace(/\D/g, '').slice(0, 12);
            el.value = digit ? digit.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
        });
    });
})();
