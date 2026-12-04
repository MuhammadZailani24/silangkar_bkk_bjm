# Pengujian regression (khusus lingkungan terisolasi)
1. Buat database kosong dengan nama berakhiran _test (misalnya silangkar_test).
2. Import legacy_schema.sql ke database kosong tersebut. File hanya berisi struktur tabel, tidak berisi data pengguna.
3. Set SILANGKAR_DB_HOST, SILANGKAR_DB_PORT, SILANGKAR_DB_NAME, SILANGKAR_DB_USER, SILANGKAR_DB_PASSWORD.
4. Jalankan php tests/model_regression.php. Skrip ini membuat akun dan laporan fiktif, menolak database yang namanya tidak diakhiri _test.
5. Jalankan server HTTP staging yang mengarah ke salinan source dan direktori upload kosong, set SILANGKAR_BASE_URL, lalu set SILANGKAR_TEST_URL dan jalankan python tests/http_regression.py (memerlukan requests). Gunakan fixture akun yang diciptakan skrip model. Jangan jalankan pada database produksi.
6. Sebelum menjalankan rangkaian ulang, gunakan database test baru/kosong dan folder upload staging kosong.
