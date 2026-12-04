# HOTFIX NOTIFIKASI TELEGRAM SILANGKAR

Untuk aplikasi SILANGKAR yang sudah memasang HOTFIX PENYIMPANAN V2. Fokus: pengiriman notifikasi Telegram admin saat laporan selesai, termasuk draft yang diselesaikan oleh petugas pembantu. Bukan patch webhook.

## Pemasangan
1. Backup file yang akan diganti. Ekstrak ZIP ini ke folder aplikasi SILANGKAR (misalnya `C:\xampp\htdocs\SILANGKAR`), menimpa file dengan struktur folder yang sama. Jangan ekstrak ke dalam subfolder baru.
2. Pertahankan `config/local.php` Anda yang sudah aktif. Pastikan token bot yang valid dan Chat ID admin berada pada `telegram_bot_token` dan `telegram_admin_chat_id`. Tidak perlu mengubah konfigurasi database atau webhook. Jangan menaruh token di GitHub. Token yang sudah terekspos harus diganti melalui BotFather.
3. Dari PowerShell pada komputer server XAMPP, jalankan (sesuaikan path):

```powershell
& 'C:\xampp\php\php.exe' 'C:\xampp\htdocs\SILANGKAR\tools\tes_telegram.php'
```

   Hasil `ok: true`, `reason: terkirim`, `http: 200` menunjukkan Telegram menerima pesan tes yang dikirim oleh PHP server. Tes tidak menggunakan database atau webhook. Periksa Telegram admin untuk melihat pesannya.
4. Buat satu laporan baru yang benar-benar lengkap. Pastikan notifikasi masuk tepat satu kali. Menyimpan draft saja tidak mengirim notifikasi; menyelesaikan draft mengirim satu notifikasi. Mengganti file pada laporan selesai tidak dianggap laporan baru.

## Diagnosis jika tes gagal

| Kode | Arti / langkah |
|---|---|
| konfigurasi_telegram_kosong | Periksa `config/local.php` dan variabel lingkungan `SILANGKAR_TELEGRAM_*` yang dapat menimpa konfigurasi. |
| format_token_atau_chat_id_salah | Periksa token dan Chat ID; spasi di awal/akhir sudah dibersihkan otomatis. |
| ekstensi_php_curl_tidak_aktif | Aktifkan ekstensi cURL pada PHP yang digunakan. |
| curl_errno 60 atau 77 | CA TLS belum valid. Periksa `curl.cainfo` di php.ini; arahkan ke bundle CA tepercaya yang dapat dibaca, restart Apache. Atau tambahkan `'telegram_ca_file' => 'C:/xampp/php/extras/ssl/cacert.pem',` di local.php hanya jika berkas tersebut benar-benar tersedia dan valid. Bundle CA resmi: https://curl.se/docs/caextract.html. Jangan mematikan verifikasi SSL. |
| curl_errno 6, 7, 28 | Periksa DNS, koneksi internet server, firewall keluar HTTPS, proxy, atau timeout. |
| http / api_error_code 401 | Token salah atau sudah dicabut. |
| http / api_error_code 400 | Chat ID salah, bot belum di-start oleh admin, atau permintaan ditolak. |
| http / api_error_code 403 | Bot diblokir atau tidak memiliki akses chat. |
| http / api_error_code 429 | Batas pengiriman Telegram tercapai. |

Kegagalan tercatat pada PHP/Apache error log dengan prefix `[SILANGKAR][TELEGRAM]` tanpa token, Chat ID, atau isi laporan. Pada XAMPP, cek `C:\xampp\apache\logs\error.log` atau log yang diatur di php.ini. Hasil CLI dan Apache mungkin berbeda bila memakai php.ini berbeda. Jangan salin token atau URL API berisi token saat berbagi log.

## Perubahan
- Pengiriman langsung HTTPS ke Bot API sendMessage, independen dari webhook/ngrok.
- Chat ID/token di-trim, format pesan teks biasa (karakter Markdown pada nama kapal tidak menyebabkan kegagalan).
- Validasi respons HTTP dan JSON Telegram; kegagalan tercatat, bukan disembunyikan.
- Verifikasi TLS tetap aktif. Memakai CA yang dikonfigurasi, atau bundle CA bawaan XAMPP yang tersedia; tidak ada fallback SSL tidak aman.
- Pemanggil lama didelegasikan ke satu implementasi. Notifikasi setelah transaksi laporan commit; draft belum selesai tidak mengirim notif. Kegagalan pengiriman tidak membatalkan laporan. Tidak ada perubahan schema, data, alur input, atau isi file webhook.
- Notifikasi best-effort dan tidak ada pengiriman ulang otomatis untuk menghindari duplikasi ketika status pengiriman tidak diketahui. Laporan tetap tersimpan bila Telegram tidak tersedia.

## Pengujian
PHP 8.4: 5 berkas lolos lint, 12 assertion simulasi cURL lolos (konfigurasi, trimming, karakter khusus, TLS, respons sukses, HTTP/API gagal, sertifikat gagal, respons invalid, CA tidak tersedia, endpoint keluar dan penutupan sesi). Diperiksa juga bahwa pemanggilan terjadi setelah commit dan hanya untuk status selesai. Koneksi Telegram nyata dan lingkungan Apache Anda harus diuji melalui langkah di atas; tidak ada token nyata atau pesan yang dikirim selama pengujian lokal.
