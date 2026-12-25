# SIPENKOS

Sistem Pengelolaan dan Reservasi Kos berbasis web untuk Kos Bu Nining.
PBL Tim Pengkos, SIB 2E, Politeknik Negeri Malang.

**Teknologi:** HTML, CSS, JavaScript, PHP Native, PostgreSQL
**Versi daring:** https://pbl-sipenkos-production.up.railway.app

## Cara Menjalankan (Lokal)

### 1. Persiapan
- Laragon (PHP 8 atau lebih baru)
- PostgreSQL (port 5432)
- Ekstensi PHP `pdo_pgsql` dan `pgsql` aktif (Laragon: **Menu > PHP > Extensions**)

### 2. Ambil kode
Di folder `www` milik Laragon:

```bash
git clone https://github.com/citraanyndya/PBL-Sipenkos.git
cd PBL-Sipenkos
```

### 3. Buat basis data
Buat basis data bernama `pblsipenkos`, lalu jalankan skrip di folder `sql/` **dengan urutan ini**:

`01` → `02` → `03` → `04` → `05` → `06` → `07` → `08` → `09` → `10` → `11` → `13` → `14` → `16` → `12` → `15`

Jangan jalankan `12b_hapus_data_dummy.sql` (menghapus data uji) dan `migrasi_dari_versi_lama.sql`.

Lewat PowerShell (pastikan `psql` dan `createdb` ada di PATH):

```powershell
createdb -U postgres -h localhost pblsipenkos
foreach ($n in "01","02","03","04","05","06","07","08","09","10","11","13","14","16","12","15") {
  $f = Get-ChildItem "sql\${n}_*.sql"
  psql -U postgres -h localhost -d pblsipenkos -v ON_ERROR_STOP=1 -f $f.FullName
}
```

Jika memakai DBeaver, buka tiap berkas sesuai urutan dan pilih **Execute SQL Script** (Alt+X).

### 4. Atur koneksi
Nilai bawaan di `includes/koneksi.php`:

| Variabel | Bawaan |
|---|---|
| `DB_HOST` | `localhost` |
| `DB_PORT` | `5432` |
| `DB_NAME` | `pblsipenkos` |
| `DB_USER` | `postgres` |
| `DB_PASS` | kosong |

Jika PostgreSQL Anda memakai kata sandi, atur variabel `DB_PASS`, atau ubah nilai bawaannya di komputer lokal. Jangan commit kata sandi ke repositori.

### 5. Jalankan
Nyalakan Laragon, lalu buka http://localhost/PBL-Sipenkos

## Akun Uji

Semua akun masuk lewat satu halaman login memakai **email**.

### Pengelola

| Email | Kata sandi |
|---|---|
| `admin@sipenkos.local` | `admin12345` |

### Penghuni
Kata sandi semua akun: `penghuni123`

| Email | Skenario data uji |
|---|---|
| `rina.wulandari@contoh.test` | Sewa 6 bulan, lunas |
| `budi.santoso@contoh.test` | Sewa 12 bulan, bayar tunai, lunas |
| `dewi.lestari@contoh.test` | DP diterima, pelunasan dan KTP menunggu verifikasi |
| `ahmad.fauzi@contoh.test` | Sewa hampir habis, perpanjangan menunggu verifikasi |
| `siti.nurhaliza@contoh.test` | DP diterima, sisa belum dibayar, KTP ditolak |
| `fajar.pratama@contoh.test` | Sudah pernah memperpanjang sewa |

Akun ini untuk pengujian lokal dengan data dummy. Tanggal sewanya dihitung dari tanggal skrip dijalankan.

## Catatan
- Email tidak benar-benar dikirim jika `SMTP_HOST` kosong; hanya dicatat di tabel `email_log`.
- Data cabang Bunga Merak dan Sigura-gura adalah data simulasi.