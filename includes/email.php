<?php
// Pengirim email SIPENKOS: klien SMTP kecil (tanpa pustaka luar) + mode uji yang hanya mencatat ke tabel email_log.
// Prinsip: pengiriman email TIDAK PERNAH boleh menggagalkan proses utama (verifikasi, pemesanan, dst.), jadi
// semua fungsi di sini menangkap kesalahan, mencatatnya, dan mengembalikan true/false.

/** Alamat email valid dan layak dikirimi (alamat contoh .local/.invalid/.test/.example dilewati). */
function email_bisa_dikirim(?string $email): bool
{
    if (!$email || strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    return !preg_match('/\.(local|invalid|test|example)$/i', $email);
}

/** Buang CR/LF agar tidak bisa menyisipkan header tambahan (header injection). */
function _email_bersih(string $s): string
{
    return trim(preg_replace('/[\r\n]+/', ' ', $s));
}

function _email_judul(string $s): string
{
    return '=?UTF-8?B?' . base64_encode(_email_bersih($s)) . '?=';
}

function _email_catat(PDO $pdo, string $kepada, string $subjek, string $status, ?string $galat = null): void
{
    try {
        $pdo->prepare('INSERT INTO email_log (kepada, subjek, status, galat) VALUES (:k, :s, :st, :g)')
            ->execute(['k' => mb_substr($kepada, 0, 120), 's' => mb_substr($subjek, 0, 200), 'st' => $status, 'g' => $galat !== null ? mb_substr($galat, 0, 500) : null]);
    } catch (Throwable $e) {
        error_log('SIPENKOS email_log: ' . $e->getMessage());
    }
}

/**
 * Kirim satu email (teks + HTML). Mengembalikan true bila diterima server SMTP (atau dicatat pada mode uji).
 */
function email_kirim(PDO $pdo, string $kepada, string $subjek, string $teks, string $html): bool
{
    $kepada = _email_bersih($kepada);
    if (!email_bisa_dikirim($kepada)) {
        return false;
    }
    $cfg = require __DIR__ . '/config.php';
    if ($cfg['smtp_host'] === '') {                       // MODE UJI: SMTP belum diatur
        _email_catat($pdo, $kepada, $subjek, 'dicatat', 'SMTP belum diatur (mode uji), email tidak dikirim.');
        return false;
    }
    try {
        _smtp_kirim($cfg, $kepada, $subjek, $teks, $html);
        _email_catat($pdo, $kepada, $subjek, 'terkirim');
        return true;
    } catch (Throwable $e) {
        error_log('SIPENKOS email gagal: ' . $e->getMessage());
        _email_catat($pdo, $kepada, $subjek, 'gagal', $e->getMessage());
        return false;
    }
}

/** Baca balasan SMTP (mendukung balasan multibaris "250-..."); lempar bila kode tidak sesuai. */
function _smtp_baca($fp, array $kodeBoleh): string
{
    $balasan = '';
    while (($baris = fgets($fp, 1024)) !== false) {
        $balasan .= $baris;
        if (strlen($baris) < 4 || $baris[3] === ' ') {
            break;
        }
    }
    $kode = (int) substr($balasan, 0, 3);
    if (!in_array($kode, $kodeBoleh, true)) {
        throw new RuntimeException('SMTP: ' . trim($balasan ?: 'tidak ada balasan (timeout)'));
    }
    return $balasan;
}

function _smtp_perintah($fp, string $perintah, array $kodeBoleh): string
{
    fwrite($fp, $perintah . "\r\n");
    return _smtp_baca($fp, $kodeBoleh);
}

function _smtp_kirim(array $cfg, string $kepada, string $subjek, string $teks, string $html): void
{
    $host = $cfg['smtp_host'];
    $ssl = $cfg['smtp_secure'] === 'ssl';
    $fp = @stream_socket_client(($ssl ? 'ssl://' : 'tcp://') . $host . ':' . $cfg['smtp_port'], $no, $str, 10);
    if (!$fp) {
        throw new RuntimeException("Tidak dapat terhubung ke SMTP $host:{$cfg['smtp_port']} ($str)");
    }
    stream_set_timeout($fp, 10);
    try {
        _smtp_baca($fp, [220]);
        $ehlo = 'sipenkos.local';
        _smtp_perintah($fp, "EHLO $ehlo", [250]);
        if ($cfg['smtp_secure'] === 'tls') {
            _smtp_perintah($fp, 'STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Gagal memulai enkripsi TLS.');
            }
            _smtp_perintah($fp, "EHLO $ehlo", [250]);
        }
        if ($cfg['smtp_user'] !== '') {
            _smtp_perintah($fp, 'AUTH LOGIN', [334]);
            _smtp_perintah($fp, base64_encode($cfg['smtp_user']), [334]);
            _smtp_perintah($fp, base64_encode($cfg['smtp_pass']), [235]);
        }
        $dari = _email_bersih($cfg['email_dari']);
        _smtp_perintah($fp, "MAIL FROM:<$dari>", [250]);
        _smtp_perintah($fp, "RCPT TO:<$kepada>", [250, 251]);
        _smtp_perintah($fp, 'DATA', [354]);

        $batas = 'b' . bin2hex(random_bytes(12));
        $domain = substr(strrchr($dari, '@') ?: '@sipenkos.local', 1);
        $pesan = 'Date: ' . date('r') . "\r\n"
            . 'From: ' . _email_judul($cfg['email_nama']) . " <$dari>\r\n"
            . "To: <$kepada>\r\n"
            . 'Subject: ' . _email_judul($subjek) . "\r\n"
            . 'Message-ID: <' . bin2hex(random_bytes(10)) . "@$domain>\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: multipart/alternative; boundary=\"$batas\"\r\n\r\n"
            . "--$batas\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($teks)) . "\r\n"
            . "--$batas\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "\r\n"
            . "--$batas--\r\n";
        // Badan sudah base64 (tidak ada baris yang diawali titik), jadi dot-stuffing tidak diperlukan; tetap dijaga.
        $pesan = preg_replace('/^\./m', '..', $pesan);
        fwrite($fp, $pesan . "\r\n.\r\n");
        _smtp_baca($fp, [250]);
        @_smtp_perintah($fp, 'QUIT', [221]);
    } finally {
        fclose($fp);
    }
}

/** Alamat dasar situs untuk tautan dalam email. Utamakan APP_URL; bila kosong, turunkan dari permintaan saat ini. */
function email_url_dasar(): string
{
    $cfg = require __DIR__ . '/config.php';
    if ($cfg['app_url'] !== '') {
        return $cfg['app_url'];
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/^[A-Za-z0-9.-]+(:\d+)?$/', $host)) {
        $host = 'localhost';
    }
    $akar = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $proyek = str_replace('\\', '/', (string) realpath(dirname(__DIR__)));
    $path = ($akar !== '' && strpos($proyek, $akar) === 0) ? substr($proyek, strlen($akar)) : '';
    $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $skema . '://' . $host . $path;
}
