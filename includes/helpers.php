<?php
// Helper keamanan & input: session aman, escape output, CSRF, sanitasi input.

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,          // cookie tidak terbaca JavaScript
        'samesite' => 'Lax',         // mitigasi tambahan CSRF
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

/** Escape output ke HTML (cegah XSS). */
function e($nilai): string
{
    return htmlspecialchars((string) ($nilai ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Token CSRF per-session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Hentikan request POST bila token tidak cocok. */
function csrf_verify(): void
{
    $kirim = $_POST['csrf_token'] ?? '';
    if (!is_string($kirim) || !hash_equals($_SESSION['csrf_token'] ?? '', $kirim)) {
        http_response_code(403);
        exit('Permintaan ditolak: token CSRF tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

/** Ambil string dari $_POST/$_GET: trim + batasi panjang. */
function input_str(array $sumber, string $kunci, int $maks = 255): string
{
    $v = $sumber[$kunci] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = trim($v);
    return function_exists('mb_substr') ? mb_substr($v, 0, $maks) : substr($v, 0, $maks);
}

/** Ambil integer, null bila bukan bilangan bulat valid. */
function input_int(array $sumber, string $kunci): ?int
{
    $v = $sumber[$kunci] ?? null;
    $hasil = filter_var($v, FILTER_VALIDATE_INT);
    return $hasil === false ? null : $hasil;
}

/**
 * Ambil nominal Rupiah (bilangan bulat) dari input yang boleh memakai pemisah ribuan.
 * Diterima: 50000, 50.000, 50,000, "Rp 50.000", 1.250.000, 50.000,00 / 50000.00 (pecahan nol).
 * Ditolak (null): kosong, huruf, pecahan bukan nol (50,5), lebih dari 12 digit.
 */
function input_rupiah(array $sumber, string $kunci): ?int
{
    $v = $sumber[$kunci] ?? null;
    if (!is_string($v) && !is_int($v)) {
        return null;
    }
    $v = preg_replace('/^\s*rp\.?\s*/i', '', trim((string) $v));
    $v = str_replace(["\xC2\xA0", ' '], '', $v);
    if ($v === '') {
        return null;
    }
    if (ctype_digit($v)) {
        $angka = $v;                                                   // 50000
    } elseif (preg_match('/^\d{1,3}(?:[.,]\d{3})+$/', $v)) {
        $angka = preg_replace('/[.,]/', '', $v);                       // 50.000 / 1,250,000
    } elseif (preg_match('/^(\d{1,3}(?:[.,]\d{3})*|\d+)[.,]0{1,2}$/', $v, $m)) {
        $angka = preg_replace('/[.,]/', '', $m[1]);                    // 50.000,00 / 50000.00
    } else {
        return null;
    }
    return strlen($angka) > 12 ? null : (int) $angka;
}

/** Nilai awal kolom nominal: 50000 atau "50000.00" (dari DB) -> "50.000"; teks lain apa adanya. */
function nominal_input($v): string
{
    if ($v === null || $v === '') {
        return '';
    }
    if (is_int($v) || is_float($v) || (is_string($v) && preg_match('/^\d+(\.\d{2})?$/', $v))) {
        return number_format((float) $v, 0, ',', '.');
    }
    return (string) $v;
}

/** Pindah halaman lalu hentikan skrip (harus dipanggil sebelum ada output). */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Prefix relatif ke root proyek berdasarkan kedalaman folder skrip yang sedang berjalan. */
function base_path(): string
{
    $root = dirname(__DIR__);
    $scriptDir = dirname($_SERVER['SCRIPT_FILENAME']);
    $rel = ltrim(str_replace('\\', '/', substr($scriptDir, strlen($root))), '/');
    return $rel === '' ? '' : str_repeat('../', substr_count($rel, '/') + 1);
}
