<?php
// Helper tampilan panel admin (memakai komponen CSS tim: assets/css/admin/style.css).

/** Ikon ber-mask dari assets/icons (nama = ikon Lucide milik tim). */
function a_ikon(string $nama): string
{
    return '<i class="icon icon-' . e($nama) . '" aria-hidden="true"></i>';
}

/** Daftar cabang kos (data dummy multi-lokasi UI; siap disambungkan ke tabel cabang backend). */
function a_daftar_cabang(): array
{
    return [
        'cabang-1' => [
            'nama'    => 'Cabang 1 · Pisang Agung',
            'lengkap' => 'Kos Bu Nining 1 (Pisang Agung)',
            'alamat'  => 'Jl. Pisang Agung III No. 29, Malang',
        ],
        'cabang-2' => [
            'nama'    => 'Cabang 2 · Soekarno Hatta',
            'lengkap' => 'Kos Bu Nining 2 (Soekarno Hatta)',
            'alamat'  => 'Jl. Soekarno Hatta Indah No. 14, Malang',
        ],
        'cabang-3' => [
            'nama'    => 'Cabang 3 · Sigura-gura',
            'lengkap' => 'Kos Bu Nining 3 (Sigura-gura)',
            'alamat'  => 'Jl. Sigura-gura Barat No. 8, Malang',
        ],
    ];
}

/** Ambil kode cabang yang sedang dipilih pada filter URL (?cabang=...). */
function a_cabang_aktif(): string
{
    $c = isset($_GET['cabang']) && is_string($_GET['cabang']) ? trim($_GET['cabang']) : '';
    $daftar = a_daftar_cabang();
    return isset($daftar[$c]) ? $c : '';
}

/** Petakan nomor kamar / data baris ke kode cabang (memakai kolom DB bila sudah tersedia dari backend). */
function a_cabang_kamar(?string $nomorKamar, ?string $cabangDb = null): string
{
    $daftar = a_daftar_cabang();
    if ($cabangDb !== null && isset($daftar[$cabangDb])) {
        return $cabangDb;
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

/** Petakan ID pengeluaran ke cabang dummy bila kolom cabang dari backend belum tersedia. */
function a_cabang_pengeluaran(int $idPengeluaran, ?string $cabangDb = null): string
{
    $daftar = a_daftar_cabang();
    if ($cabangDb !== null && isset($daftar[$cabangDb])) {
        return $cabangDb;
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

/** Dropdown filter cabang kos (mempertahankan query GET lain dan auto-submit via integrasi.js). */
function a_filter_cabang(?string $aktif = null, string $action = ''): string
{
    $aktif = $aktif ?? a_cabang_aktif();
    $daftar = a_daftar_cabang();
    $out = '<form method="get"' . ($action !== '' ? ' action="' . e($action) . '"' : '') . ' class="branch-filter-form">';
    foreach ($_GET as $k => $v) {
        if ($k === 'cabang' || !is_string($v) || $v === '') {
            continue;
        }
        $out .= '<input type="hidden" name="' . e((string) $k) . '" value="' . e($v) . '">';
    }
    $out .= '<label class="branch-select-wrap" aria-label="Filter lokasi cabang kos">';
    $out .= '<span class="branch-select-prefix">' . a_ikon('door-open') . '<span>Lokasi:</span></span>';
    $out .= '<select name="cabang" class="select select-cabang" data-auto-submit>';
    $out .= '<option value=""' . ($aktif === '' ? ' selected' : '') . '>Semua Cabang (3 Lokasi)</option>';
    foreach ($daftar as $kode => $info) {
        $out .= '<option value="' . e($kode) . '"' . ($aktif === $kode ? ' selected' : '') . '>' . e($info['nama']) . '</option>';
    }
    $out .= '</select></label>';
    $out .= '<noscript><button type="submit" class="btn btn-secondary btn-sm">Terapkan</button></noscript>';
    $out .= '</form>';
    return $out;
}

/** Field <select> cabang kos untuk form tambah/edit data (kamar, pengeluaran, dll.). */
function a_field_cabang(string $terpilih = 'cabang-1', string $name = 'id_cabang'): string
{
    $daftar = a_daftar_cabang();
    if (!isset($daftar[$terpilih])) {
        $terpilih = 'cabang-1';
    }
    $out = '<div class="field"><label class="field-label" for="' . e($name) . '">Cabang / Lokasi Kos</label>';
    $out .= '<select class="select" id="' . e($name) . '" name="' . e($name) . '">';
    foreach ($daftar as $kode => $info) {
        $out .= '<option value="' . e($kode) . '"' . ($terpilih === $kode ? ' selected' : '') . '>' . e($info['lengkap'] . ' — ' . $info['alamat']) . '</option>';
    }
    $out .= '</select></div>';
    return $out;
}

/** Sub-navigasi tab antar halaman dalam satu kelompok menu (menghindari menu sidebar ganda). */
function a_subnav(array $items, string $aktifKey): string
{
    $cabang = a_cabang_aktif();
    $out = '<nav class="subnav-tabs" aria-label="Sub-menu halaman">';
    foreach ($items as $key => [$label, $href]) {
        if ($cabang !== '' && strpos($href, 'cabang=') === false) {
            $href .= (strpos($href, '?') === false ? '?' : '&') . 'cabang=' . urlencode($cabang);
        }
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
