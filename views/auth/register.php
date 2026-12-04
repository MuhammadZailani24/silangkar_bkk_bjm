<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
    body {
        background-color: #f4f9f6; /* Hijau pastel yang sangat smooth dan clean */
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        margin: 0;
    }
    .auth-card {
        background-color: #ffffff;
        padding: 40px 30px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(6, 95, 70, 0.08); /* Bayangan hijau yang sangat soft */
        width: 100%;
        max-width: 400px;
        border-top: 5px solid #065f46; /* Aksen garis atas hijau */
    }
    .auth-card h2 {
        color: #064e3b; /* Hijau gelap */
        text-align: center;
        margin-bottom: 25px;
        margin-top: 0;
    }
    .auth-card p.subtitle {
        text-align: center;
        color: #0d9488;
        font-weight: bold;
        margin-bottom: 25px;
        font-size: 14px;
    }
    .form-group {
        margin-bottom: 18px;
    }
    .form-group label {
        display: block;
        color: #064e3b;
        margin-bottom: 7px;
        font-size: 14px;
        font-weight: 600;
    }
    .form-group input, .form-group select {
        width: 100%;
        padding: 12px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        box-sizing: border-box;
        background-color: #f9fafb;
        transition: all 0.3s ease;
    }
    .form-group input:focus, .form-group select:focus {
        outline: none;
        border-color: #0d9488;
        background-color: #ffffff;
        box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15); /* Glow efek hijau */
    }
    button {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, #065f46, #047857); /* Tombol gradien hijau solid */
        color: #ffffff;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-top: 10px;
        box-shadow: 0 4px 12px rgba(4, 120, 87, 0.2);
    }
    button:hover {
        background: linear-gradient(135deg, #047857, #059669); /* Warna lebih terang saat hover */
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(4, 120, 87, 0.3);
    }
    .link-text {
        text-align: center;
        margin-top: 20px;
        font-size: 14px;
        color: #64748b;
    }
    .link-text a {
        color: #0d9488;
        text-decoration: none;
        font-weight: bold;
        transition: color 0.2s;
    }
    .link-text a:hover {
        color: #0f766e;
        text-decoration: underline;
    }
    .alert-error {
        background-color: #fee2e2;
        color: #b91c1c;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
        text-align: center;
        border: 1px solid #f87171;
    }
    </style>
</head>
<body>
    <div class="auth-card">
        <h2>Registrasi Pegawai</h2>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert-error"><?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/process-register" method="POST">
                <?= csrf_input() ?>
                <div class="form-group">
                    <label for="registration_code">Kode Undangan Pegawai</label>
                    <input id="registration_code" name="registration_code" type="password" autocomplete="off" required placeholder="Minta kode kepada administrator">
                </div>
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" required placeholder="Masukkan nama lengkap">
            </div>
            
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Buat username">
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Buat password">
            </div>
            
            <div class="form-group">
                <label>Wilayah Kerja</label>
                <select name="id_wilayah" required>
                    <option value="">-- Pilih Wilayah Kerja --</option>
                    <?php
                        global $pdo;
                        $stmt = $pdo->query("SELECT * FROM wilayah_kerja");
                        while($row = $stmt->fetch()):
                    ?>
                        <option value="<?= $row->id_wilayah ?>"><?= htmlspecialchars($row->nama_wilayah) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <button type="submit">Daftar Sekarang</button>
        </form>
        <div class="link-text">
            Sudah punya akun? <a href="<?= BASE_URL ?>/login">Login di sini</a>
        </div>
    </div>
</body>
</html>