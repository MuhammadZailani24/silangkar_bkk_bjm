# SILANGKAR – Patch Audit dan Perbaikan
**Tanggal:** 4 Desember 2026 (WITA)  
**Basis repository:** MuhammadZailani24/silangkar_bkk_bjm, branch main, commit 136e4760c43cb4102ef082482d10fda396582d54.

## 1. Ringkasan masalah utama

Pada versi awal, `views/admin/category_reports.php` memakai `ekstrakDaftarPetugas()` untuk mengambil pembuat dan seluruh pembantu. Pada tingkat navigasi tanggal, setiap nama dijadikan folder pengelompokan. Saat folder pegawai dibuka, kondisi `in_array($pegawai, $petugasList, true)` menampilkan laporan yang sama pada setiap nama tersebut.

Dengan demikian satu ID laporan dapat muncul di dua atau lebih folder admin walaupun `reports_master` hanya memiliki satu baris.

| Sebelum | Sesudah |
|---|---|
| Folder di bawah pembuat dan setiap pembantu | Folder hanya di bawah pembuat/pemilik |
| Satu laporan terlihat dua atau lebih kali | Satu ID laporan tampil sekali di arsip dan ekspor |
| Pembantu disimpan terutama sebagai teks nama | Relasi unik per ID laporan dan ID pegawai; teks dan log lama tetap dibaca |
| Peran pembantu tidak selalu konsisten di pencarian | User/admin menampilkan pembuat dan pembantu secara konsisten |

Contoh: ID laporan 125 dibuat Alice, dibantu Budi dan Citra. Admin membuka arsip Alice dan melihat satu laporan dengan keterangan “Dibantu oleh: Budi, Citra”. Bukan tiga arsip. Pencarian nama pembantu tetap dapat membantu menemukan laporan. Tidak ada penghapusan atau penggabungan otomatis terhadap ID laporan lain.

**Penugasan admin:** mengikuti perilaku bisnis sebelumnya: ketika admin membuat draft penugasan, pegawai pertama di wilayah yang ditugaskan menjadi pemilik operasional draft tersebut. Setelah itu pegawai berikutnya menjadi pembantu, bukan pemilik baru. Folder biasa yang dibuat pegawai tidak berubah pemilik, termasuk ketika pembuat dipromosikan.

## 2. Audit lanjutan dan perbaikan

| Prioritas | Temuan kode awal | Perbaikan paket |
|---|---|---|
| Kritis | Reset password admin dapat dijalankan lewat endpoint lama tanpa autentikasi | Endpoint lama dinonaktifkan (410/403) |
| Kritis | Token bot Telegram tertanam pada source dan webhook tidak memverifikasi pengirim | Token dipindahkan ke konfigurasi lokal/env, webhook memerlukan secret dan chat yang diizinkan, verifikasi TLS dinyalakan |
| Kritis | Berkas upload bisa dipanggil langsung, termasuk format yang dapat dieksekusi | Validasi ekstensi dan MIME, nama acak, direct access diblokir pada konfigurasi Apache, unduhan melalui controller |
| Kritis | Repository publik menyimpan upload, backup, dan log | Paket tidak menyalin data tersebut; .gitignore mencegah file baru yang tidak terlacak masuk. **Pemilik wajib menjadikan repo privat dan menyelesaikan pembersihan riwayat secara terpisah.** |
| Tinggi | Menyimpan draft dengan ID sembarang tanpa validasi wilayah/status | Server memverifikasi draft, wilayah, kategori dan status; row lock sebelum menyimpan |
| Tinggi | Syarat wajib dianggap ada dari nama file saja meski upload gagal | Validasi file fisik, syarat asli folder, transaksi dan rollback; notifikasi hanya setelah commit |
| Tinggi | Pengiriman ganda bisa membuat laporan berulang | Draft selesai tidak dapat disubmit kembali; nonce sekali-pakai untuk formulir folder baru |
| Tinggi | Penghapusan menggunakan GET, tindakan tulis tanpa token CSRF | POST dan token sesi untuk aksi tulis; tombol lama tetap berfungsi melalui form POST |
| Tinggi | Pembantu ditentukan dari nama yang dapat sama/berubah | Relasi ID unik + log lama; fallback nama lama hanya untuk izin bila nama unik dan wilayah sesuai |
| Tinggi | Penghapusan pengguna berisiko menghapus arsip melalui foreign key cascade | Penghapusan ditolak selama akun mempunyai arsip |
| Tinggi | Login captcha kosong dapat lolos, sesi/role lama tidak selalu diverifikasi | Captcha wajib dan sekali pakai, verifikasi token, role dan wilayah aktual pada request, cookie HttpOnly/SameSite |
| Tinggi | Pendaftaran pegawai terbuka | Kode undangan pribadi wajib; akun lama tetap bisa login |
| Sedang | Rekap wilayah mengikuti wilayah akun saat ini | Statistik menghitung DISTINCT id_report menurut wilayah laporan |
| Sedang | Ekspor menimpa nama file jika beberapa file memiliki jenis syarat sama | Semua nama file pada jenis syarat yang sama disertakan |
| Sedang | Jadwal pos pelayanan memakai nama kolom jenis_dokumen, padahal skema menggunakan jenis_doc | Kolom diperbaiki di unduhan dan statistik dokumen |
| Sedang | Pencarian memasukkan nama dari server ke innerHTML tanpa escaping | Escape input pencarian, pesan flash, dan data chart; error database tidak ditampilkan ke browser |
| Sedang | Backup tidak punya pemetaan nama sistem ke struktur arsip | ID laporan di jalur ZIP dan restore_manifest.json untuk mengembalikan nama fisik dengan benar |
| Sedang | File dihapus sebelum operasi database sukses | Hapus rekaman dalam transaksi terlebih dahulu, lanjut menghapus file fisik; notifikasi tertaut ID yang benar |

## 3. Cara memasang (PENTING: gunakan staging dahulu)

Paket ini adalah overlay source, **bukan instalasi aplikasi baru**. Tidak ada database operasional, file upload, log, atau backup pegawai di paket.

1. Backup seluruh folder aplikasi dan database server Anda. Simpan di lokasi privat, bukan repository publik.
2. Siapkan salinan staging dari aplikasi dan database. Jangan gunakan database produksi untuk uji.
3. Ekstrak ZIP. Salin seluruh file dari ZIP ke direktori SILANGKAR lama (direktori yang mempunyai `config`, `public`, `src`, `views`). Izinkan overwrite file source yang sama, **jangan menghapus direktori lama**. Pastikan file tersembunyi `.htaccess` perlu ikut tersalin. Direktori `public/uploads/reports`, `public/uploads/admin_docs`, dan `storage/backups` berisi data lama dan harus dipertahankan.
4. Salin `config/local.example.php` menjadi `config/local.php`, isi konfigurasi database yang sebenarnya, BASE_URL jika jalur instalasi berbeda, dan kode undangan pegawai. Jangan commit local.php. Jika XAMPP lokal memakai database silangkar/root tanpa password, fallback tetap kompatibel; untuk produksi gunakan pengguna DB khusus dengan password kuat.
5. Bila memakai Telegram, rotasi token bot yang lama; masukkan token baru, chat ID yang sah, dan webhook secret baru di local.php atau environment. Daftarkan ulang webhook dengan secret_token yang sama. Tanpa konfigurasi bot, notifikasi Telegram tidak akan dikirim dan webhook menolak request. Aplikasi utama tetap berfungsi.
6. Buka halaman login pada staging. Auto patch akan memeriksa/menambahkan struktur yang dibutuhkan. Akun yang sedang login mungkin perlu login ulang. Tidak perlu mengimpor database baru.
7. Uji pembuat → pembantu → penyelesaian → admin → ekspor, jadwal, notifikasi, unduhan, login dan logout. Setelah lulus pada staging, lakukan overlay yang sama pada produksi.
8. Server: PHP 8.x dengan pdo_mysql, mbstring, fileinfo, zip, curl dan MariaDB/MySQL. Direktori storage/upload harus dapat ditulis oleh proses PHP. Apache harus menghormati .htaccess (AllowOverride sesuai konfigurasi). Jika Nginx/NAS tidak membaca .htaccess, buat aturan server untuk **menolak akses langsung seluruh public/uploads, storage, config, src, views, tests, .git, log, dan endpoint reset admin**. Jangan aktifkan eksekusi PHP di folder upload. Gunakan HTTPS.
9. Periksa log error server. Bila migrasi gagal karena izin DDL, minta admin database menjalankan patch pada staging/maintenance dengan izin CREATE/ALTER. Jangan menonaktifkan validasi untuk mengakali masalah struktur.

## 4. Auto patch dan kompatibilitas data

- `users.session_token` ditambahkan bila belum tersedia.
- `reports_master.petugas_pembantu` dan `is_penugasan` ditambahkan bila belum tersedia.
- `report_contributors` ditambahkan dengan primary key gabungan (id_report, id_user), sehingga satu pembantu tidak tercatat berulang pada laporan yang sama.
- Tabel aktivitas dibuat jika belum ada.
- Kolom kategori lama ENUM/SET dan jenis_syarat yang terlalu pendek diperluas ke VARCHAR yang memadai. Tidak ada perintah DROP/DELETE data pada auto patch. Migrasi VARCHAR mengubah tipe kolom, tetapi mempertahankan nilai yang ada.
- Riwayat helper lama dari kolom teks dan log aktivitas tetap digunakan; relasi ID untuk aktivitas baru mencegah duplikasi saat nama berubah. Data lama yang hanya berupa teks dan tidak mempunyai ID tidak otomatis dipasangkan secara spekulatif.
- Tidak ada merger otomatis untuk dua ID laporan berbeda: keduanya bisa merupakan pemeriksaan sah.

Query diagnostik read-only jika ingin memeriksa kemungkinan duplikat fisik:
```sql
SELECT id_user, id_wilayah, kategori_laporan, sub_kategori,
       nama_kapal, tanggal_pemeriksaan, COUNT(*) AS jumlah,
       GROUP_CONCAT(id_report ORDER BY id_report) AS daftar_id
FROM reports_master
WHERE status = 'selesai'
GROUP BY id_user, id_wilayah, kategori_laporan, sub_kategori,
         nama_kapal, tanggal_pemeriksaan
HAVING COUNT(*) > 1;
```
Hasil query di atas hanyalah kandidat untuk pemeriksaan manual, bukan bukti duplikat. Jangan menghapus berdasarkan kesamaan nama dan tanggal saja.

## 5. Pengujian ulang

- PHP 8.4.28: lint seluruh 42 file PHP (termasuk tes), tanpa kesalahan sintaks.
- MariaDB 11.8.9: 18 pemeriksaan model lulus.
- Server HTTP lokal: 41 pemeriksaan end-to-end lulus.
- Seluruh pengujian menggunakan struktur database dari backup lama **tanpa mengimpor data asli**, akun fiktif, file PDF uji dan database terisolasi.
- Hasil lengkap disertakan di `tests/HASIL_UJI.txt`. Fixture dan skrip uji disertakan, bukan untuk dijalankan terhadap database operasional.

## 6. Hal yang belum dapat dikonfirmasi

Patch telah diuji pada lingkungan uji, bukan NAS/hosting/DB produksi. Pengujian Apache/Nginx aktual, browser visual berbagai ukuran, integrasi Telegram dengan token baru, restore backup penuh, beban pengguna nyata, retensi log, dan kebijakan akses baca arsip lintas wilayah masih perlu validasi lingkungan produksi. Perilaku lama yang memperbolehkan pegawai login membaca arsip selesai lintas wilayah dipertahankan; perubahan hanya membatasi draft dan hak modifikasi. Bila kebijakan lembaga ingin membatasi baca lintas wilayah, tetapkan aturannya sebelum mengubah akses.

Audit tidak dapat memastikan tidak ada kompromi keamanan sebelumnya atau menyatakan aplikasi 100% bebas celah. Prioritas operasional: jadikan repository privat, cabut/rotasi token yang terekspos, ganti semua kata sandi yang mungkin terpengaruh, tinjau log akses dan riwayat Git, serta keluarkan upload/backup dari pelacakan Git. .gitignore tidak otomatis menghapus data yang telah di-commit atau menghilangkan riwayat lama. Jangan mempublikasikan kembali ZIP berisi data operasional.

Repository GitHub belum diubah. Paket ini dapat diterapkan secara lokal dan ditinjau sebelum commit/push.
