<?php
// Helper tampilan panel admin (memakai komponen CSS tim: assets/css/admin/style.css).

/** Ikon ber-mask dari assets/icons (nama = ikon Lucide milik tim). */
function a_ikon(string $nama): string
{
    return '<i class="icon icon-' . e($nama) . '" aria-hidden="true"></i>';
}

/** Ubah id_cabang database (angka) atau kode ('cabang-2') menjadi kode cabang 'cabang-N'; null bila kosong. */
function a_kode_cabang_db($nilai): ?string
{
    if ($nilai === null || $nilai === '') {
        return null;
    }
    if (is_int($nilai) || (is_string($nilai) && ctype_digit($nilai))) {
        return 'cabang-' . (int) $nilai;
    }
    return is_string($nilai) ? $nilai : null;
}

/** Daftar cabang kos, dibaca dari tabel cabang (kunci: 'cabang-<id_cabang>'). Cadangan statis bila database belum tersedia. */
function a_daftar_cabang(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $pdo = $GLOBALS['pdo'] ?? null;
    if ($pdo instanceof PDO) {
        try {
            $hasil = [];
            foreach ($pdo->query('SELECT id_cabang, nama_cabang, alamat, kota FROM cabang WHERE aktif ORDER BY id_cabang') as $c) {
                $id = (int) $c['id_cabang'];
                $hasil['cabang-' . $id] = [
                    'nama'    => 'Cabang ' . $id . ' · ' . $c['nama_cabang'],
                    'lengkap' => 'Kos Bu Nining ' . $id . ' (' . $c['nama_cabang'] . ')',
                    'alamat'  => $c['alamat'] . ', ' . $c['kota'],
                ];
            }
            if ($hasil) {
                return $cache = $hasil;
            }
        } catch (Throwable $e) {
            error_log('a_daftar_cabang: ' . $e->getMessage());
        }
    }
    // Cadangan (tidak disimpan di cache supaya dicoba lagi bila koneksi baru tersedia).
    return [
        'cabang-1' => ['nama' => 'Cabang 1 · Pisang Agung', 'lengkap' => 'Kos Bu Nining 1 (Pisang Agung)', 'alamat' => 'Jl. Pisang Agung III No. 29, Malang'],
        'cabang-2' => ['nama' => 'Cabang 2 · Bunga Merak',  'lengkap' => 'Kos Bu Nining 2 (Bunga Merak)',  'alamat' => 'Jl. Bunga Merak No. 12, Malang'],
        'cabang-3' => ['nama' => 'Cabang 3 · Sigura-gura',  'lengkap' => 'Kos Bu Nining 3 (Sigura-gura)',  'alamat' => 'Jl. Sigura-gura Barat No. 7, Malang'],
    ];
}

/** Cek apakah akun yang login terikat pada satu cabang khusus (Admin Cabang) atau Super Admin (semua cabang). */
function a_adalah_super_admin(): bool
{
    // Jika nanti backend mengisi $_SESSION['id_cabang'] untuk admin cabang tertentu, otomatis terkunci ke cabang tsb.
    return empty($_SESSION['id_cabang']);
}

/**
 * Ambil kode cabang aktif secara global di panel Admin.
 * Sesuai revisi: filter cabang HANYA ditaruh di Dashboard. Saat dipilih di Dashboard (?cabang=...),
 * pilihan disimpan ke $_SESSION['admin_cabang_aktif'] dan diikuti otomatis oleh seluruh menu Admin.
 */
function a_cabang_aktif(): string
{
    $daftar = a_daftar_cabang();

    // 1. Bila akun merupakan Admin Cabang (bukan Super Admin), kunci ke cabang akunnya.
    if (!empty($_SESSION['id_cabang']) && isset($daftar[$_SESSION['id_cabang']])) {
        $_SESSION['admin_cabang_aktif'] = $_SESSION['id_cabang'];
        return $_SESSION['id_cabang'];
    }

    // 2. Bila Super Admin mengganti filter cabang (dari Dashboard), perbarui session global.
    if (isset($_GET['cabang']) && is_string($_GET['cabang'])) {
        $req = trim($_GET['cabang']);
        if ($req === '' || $req === 'semua') {
            $_SESSION['admin_cabang_aktif'] = '';
        } elseif (isset($daftar[$req])) {
            $_SESSION['admin_cabang_aktif'] = $req;
        }
    }

    $tersimpan = $_SESSION['admin_cabang_aktif'] ?? '';
    return isset($daftar[$tersimpan]) ? $tersimpan : '';
}

/** Kode cabang sebuah kamar: dari id_cabang database bila ada; bila tidak, tebakan lama dari nomor kamar. */
function a_cabang_kamar(?string $nomorKamar, $cabangDb = null): string
{
    $daftar = a_daftar_cabang();
    $kode = a_kode_cabang_db($cabangDb);
    if ($kode !== null && isset($daftar[$kode])) {
        return $kode;
    }
    $no = (int) preg_replace('/\D+/', '', (string) $nomorKamar);
    if ($no >= 1 && $no <= 8) {
        return 'cabang-1';
    }
    if ($no >= 9 && $no <= 14) {
        return 'cabang-2';
    }
    if ($no >= 15) {
        return 'cabang-3';
    }
    return 'cabang-1';
}

/** Nomor kamar untuk tampilan. Nomor sudah unik per cabang di database, jadi ditampilkan apa adanya (tanpa dikurangi). */
function a_nomor_kamar_tampil(?string $nomorKamar, $cabangDb = null): string
{
    $no = (int) preg_replace('/\D+/', '', (string) $nomorKamar);
    return $no > 0 ? (string) $no : (string) $nomorKamar;
}

/** Kode cabang sebuah pengeluaran: dari id_cabang database bila ada; bila tidak, pembagian dummy lama. */
function a_cabang_pengeluaran(int $idPengeluaran, $cabangDb = null): string
{
    $daftar = a_daftar_cabang();
    $kode = a_kode_cabang_db($cabangDb);
    if ($kode !== null && isset($daftar[$kode])) {
        return $kode;
    }
    $kunci = array_keys($daftar);
    return $kunci[$idPengeluaran % count($kunci)];
}

/** Ambil nama pendek cabang dari kode cabang. */
function a_nama_cabang(string $kodeCabang): string
{
    $daftar = a_daftar_cabang();
    return $daftar[$kodeCabang]['nama'] ?? 'Cabang 1 · Pisang Agung';
}

/** Cek apakah baris cocok dengan filter cabang aktif. */
function a_cocok_cabang(string $kodeCabangBaris, ?string $cabangAktif = null): bool
{
    $aktif = $cabangAktif ?? a_cabang_aktif();
    return $aktif === '' || $aktif === $kodeCabangBaris;
}

/** Format kode booking / invoice standar untuk pencocokan serah terima kunci. */
function a_kode_booking(int $idPemesanan, ?string $kodeDb = null): string
{
    if ($kodeDb !== null && trim($kodeDb) !== '') {
        return trim($kodeDb);
    }
    return sprintf('INV-BN-%04d', $idPemesanan);
}

/**
 * Dropdown filter cabang kos KHUSUS di Dashboard.
 * Untuk Super Admin: bisa memilih Semua Cabang atau cabang tertentu (tersimpan ke session untuk seluruh menu).
 * Untuk Admin Cabang: terkunci pada cabangnya sendiri.
 */
function a_filter_cabang(?string $aktif = null, string $action = 'index.php'): string
{
    $aktif = $aktif ?? a_cabang_aktif();
    $daftar = a_daftar_cabang();

    if (!a_adalah_super_admin()) {
        $nama = isset($daftar[$aktif]) ? $daftar[$aktif]['nama'] : 'Cabang Terkunci';
        return '<div class="branch-select-wrap is-locked-branch" title="Akun Admin Cabang terkunci pada lokasi ini">'
            . '<span class="branch-select-prefix">' . a_ikon('door-open') . '<span>Admin Cabang:</span></span>'
            . '<strong style="font-size:14px;padding-right:6px">' . e($nama) . '</strong></div>';
    }

    $out = '<form method="get"' . ($action !== '' ? ' action="' . e($action) . '"' : '') . ' class="branch-filter-form">';
    $out .= '<label class="branch-select-wrap" aria-label="Pilih lokasi cabang kos untuk seluruh menu">';
    $out .= '<span class="branch-select-prefix">' . a_ikon('door-open') . '<span>Cabang Aktif:</span></span>';
    $out .= '<select name="cabang" class="select select-cabang" data-auto-submit>';
    $out .= '<option value="semua"' . ($aktif === '' ? ' selected' : '') . '>Semua Cabang (Super Admin)</option>';
    foreach ($daftar as $kode => $info) {
        $out .= '<option value="' . e($kode) . '"' . ($aktif === $kode ? ' selected' : '') . '>' . e($info['nama']) . '</option>';
    }
    $out .= '</select></label>';
    $out .= '<noscript><button type="submit" class="btn btn-secondary btn-sm">Terapkan</button></noscript>';
    $out .= '</form>';
    return $out;
}

/** Field cabang kos yang DIKUNCI (readonly/disabled) mengikuti cabang aktif Dashboard (mis. untuk Tambah Pengeluaran). */
function a_field_cabang_terkunci(?string $kodeCabang = null, string $name = 'id_cabang'): string
{
    $daftar = a_daftar_cabang();
    $aktif = $kodeCabang !== null && $kodeCabang !== '' ? $kodeCabang : a_cabang_aktif();
    $kunciKode = isset($daftar[$aktif]) ? $aktif : 'cabang-1';
    $labelTampil = isset($daftar[$aktif])
        ? ($daftar[$aktif]['lengkap'] . ' — ' . $daftar[$aktif]['alamat'])
        : ($daftar['cabang-1']['lengkap'] . ' (Mengikuti Cabang Dashboard)');

    $out = '<div class="field">';
    $out .= '<label class="field-label" for="' . e($name) . '_tampil">Cabang / Lokasi Kos (Terkunci mengikuti Dashboard)</label>';
    $out .= '<input type="hidden" name="' . e($name) . '" value="' . e($kunciKode) . '">';
    $out .= '<input class="input input-locked" type="text" id="' . e($name) . '_tampil" value="' . e($labelTampil) . '" readonly tabindex="-1">';
    $out .= '<span class="field-hint">Untuk mengganti cabang, ubah pilihan cabang pada halaman Dashboard.</span>';
    $out .= '</div>';
    return $out;
}

/** Sub-navigasi tab antar halaman dalam satu kelompok menu (cabang aktif sudah tersimpan di session). */
function a_subnav(array $items, string $aktifKey): string
{
    $out = '<nav class="subnav-tabs" aria-label="Sub-menu halaman">';
    foreach ($items as $key => [$label, $href]) {
        $aktif = $key === $aktifKey;
        $out .= '<a href="' . e($href) . '" class="subnav-tab' . ($aktif ? ' is-active' : '') . '"' . ($aktif ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    }
    $out .= '</nav>';
    return $out;
}

/** Badge status gaya tim (titik + label). */
function a_badge(string $status, ?string $label = null): string
{
    $peta = [
        'tersedia' => ['success', 'Tersedia'], 'ditahan' => ['warning', 'Ditahan'], 'terisi' => ['info', 'Terisi'],
        'menunggu_verifikasi' => ['warning', 'Menunggu'], 'menunggu' => ['warning', 'Menunggu'],
        'menunggu_bayar' => ['neutral', 'Belum Unggah Bukti'], 'siap_verifikasi' => ['warning', 'Bukti Siap Dicek'],
        'diterima' => ['success', 'Disetujui'], 'ditolak' => ['danger', 'Ditolak'], 'kedaluwarsa' => ['neutral', 'Kedaluwarsa'],
        'baru' => ['danger', 'Belum Dikerjakan'], 'diproses' => ['info', 'Diproses'], 'selesai' => ['success', 'Selesai'],
        'aktif' => ['success', 'Aktif'], 'calon' => ['info', 'Calon'], 'lunas' => ['success', 'Lunas'],
        'belum_lunas' => ['warning', 'Belum Lunas'],
        'ktp_valid' => ['success', 'KTP Valid'], 'ktp_ditolak' => ['danger', 'KTP Perlu Perbaikan'], 'ktp_menunggu' => ['neutral', 'KTP Penunjang'],
        'penghuni_baru' => ['info', 'Penghuni Baru'], 'perpanjangan' => ['amber', 'Perpanjangan'], 'pindah_kamar' => ['amber', 'Pindah Kamar'],
    ];
    [$tone, $teks] = $peta[$status] ?? ['neutral', $status];
    return '<span class="badge badge-' . $tone . '"><span class="badge-dot"></span><span class="badge-label">' . e($label ?? $teks) . '</span></span>';
}

/** Chip filter (tautan). $tabs: [nilai => label]. Parameter GET lain (termasuk cabang) ikut dipertahankan. */
function a_chips(array $tabs, string $aktif, string $param = 'status'): string
{
    $out = '<div class="chips">';
    foreach ($tabs as $nilai => $label) {
        $q = $_GET;
        unset($q[$param]);
        if ((string) $nilai !== '') {
            $q[$param] = $nilai;
        }
        $url = $q ? '?' . http_build_query($q) : '?';
        $out .= '<a class="chip' . ((string) $nilai === $aktif ? ' is-active' : '') . '" href="' . e($url) . '">' . e($label) . '</a>';
    }
    return $out . '</div>';
}

/** Ambil URL berkas privat dengan fallback gambar contoh bila file unggahan tidak ditemukan di disk (mis. data dummy / container baru). */
function a_url_berkas(string $jenis, ?string $nama): ?string
{
    if ($nama === null || trim($nama) === '') {
        return null;
    }
    $folder = ['ktp' => 'ktp', 'bukti' => 'bukti', 'kerusakan' => 'kerusakan'][$jenis] ?? null;
    if ($folder === null) {
        return null;
    }
    $bersih = basename($nama);
    $fisik = dirname(__DIR__) . '/uploads/' . $folder . '/' . $bersih;
    if (is_file($fisik)) {
        return url_berkas($jenis, $bersih);
    }
    return a_fallback_berkas($jenis);
}

/** URL gambar cadangan per jenis berkas di panel Admin. */
function a_fallback_berkas(string $jenis): string
{
    $peta = [
        'ktp'       => 'assets/images/admin/ktp-siti-nurhaliza.jpg',
        'bukti'     => 'assets/images/admin/bukti-transfer-bca.jpg',
        'kerusakan' => 'assets/images/admin/foto-keran-bocor.jpg',
    ];
    return base_path() . ($peta[$jenis] ?? $peta['bukti']);
}

/** Baris orang (avatar + nama + sub). */
function a_orang(string $nama, string $sub = ''): string
{
    return '<div class="person"><span class="avatar">' . e(inisial($nama)) . '</span><div><p class="person-name">' . e($nama) . '</p>'
        . ($sub !== '' ? '<p class="person-sub">' . e($sub) . '</p>' : '') . '</div></div>';
}

/** Flash message sebagai banner tim. */
function a_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $peta = ['sukses' => ['success', 'circle-check'], 'error' => ['danger', 'triangle-alert'], 'info' => ['info', 'info']];
    [$tone, $ik] = $peta[$f['tipe']] ?? $peta['info'];
    echo '<div class="banner banner-' . $tone . '" role="alert"><div class="banner-body">' . a_ikon($ik) . '<div>';
    foreach ((array) $f['pesan'] as $p) {
        echo '<div>' . e($p) . '</div>';
    }
    echo '</div></div></div>';
}
