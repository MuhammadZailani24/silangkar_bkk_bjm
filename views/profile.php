<?php
// File: views/profile.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$back_link = (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin') 
             ? BASE_URL . '/dashboard-admin' 
             : BASE_URL . '/dashboard-pegawai';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Profil - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f1f5f9; min-height: 100vh; padding: 20px; color: #334155; display: flex; align-items: center; justify-content: center; }
        
        .profile-container { width: 100%; max-width: 550px; background: white; padding: 40px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); border-top: 6px solid #023e8a; }
        
        .profile-header { text-align: center; margin-bottom: 30px; }
        .profile-header h2 { color: #023e8a; margin: 0 0 5px 0; font-size: 24px; }
        .profile-header p { color: #64748b; margin: 0; font-size: 14px; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px; color: #1e293b; }
        
        .form-control { width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; outline: none; background: #ffffff; transition: border-color 0.2s; }
        .form-control:focus { border-color: #0077b6; box-shadow: 0 0 0 3px rgba(0, 119, 182, 0.1); }
        
        .form-control[readonly] { background: #e2e8f0; color: #64748b; border-color: #cbd5e1; cursor: not-allowed; }
        
        .help-text { font-size: 12px; color: #94a3b8; margin-top: 6px; display: block; }
        
        .btn-submit { width: 100%; background: linear-gradient(135deg, #023e8a, #0077b6); color: white; border: none; padding: 14px; border-radius: 8px; font-size: 15px; font-weight: bold; cursor: pointer; margin-top: 15px; transition: opacity 0.2s; }
        .btn-submit:hover { opacity: 0.9; }
        
        .btn-back { display: block; text-align: center; margin-top: 20px; color: #64748b; text-decoration: none; font-size: 14px; font-weight: 500; }
        .btn-back:hover { text-decoration: underline; color: #0077b6; }
        
        .alert-success { background: #d1fae5; color: #065f46; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; text-align: center; border: 1px solid #34d399; }
        .alert-error { background: #fee2e2; color: #b91c1c; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; text-align: center; border: 1px solid #f87171; }
    </style>
</head>
<body>

    <div class="profile-container">
        <div class="profile-header">
            <h2>Pengaturan Profil</h2>
            <p>Perbarui informasi akun Anda.</p>
        </div>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert-success"><?= htmlspecialchars((string)$_SESSION['success'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert-error"><?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/process-profile" method="POST">
                <?= csrf_input() ?>
            
            <div class="form-group">
                <label>Username </label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($user->username ?? '') ?>" readonly>
            </div>

            <div class="form-group">
                <label>Wilayah Kerja </label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($user->nama_wilayah ?? 'Belum Ditentukan') ?>" readonly>
            </div>

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($user->nama_lengkap ?? '') ?>" required autofocus>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user->email ?? '') ?>" placeholder="contoh@email.com">
            </div>

            <div class="form-group">
                <label>Nomor HP / Telepon</label>
                <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($user->no_hp ?? '') ?>" placeholder="08xxxxxxxxxx">
            </div>

            <div class="form-group">
                <label>Password Baru (Opsional)</label>
                <input type="password" name="password" class="form-control" placeholder="Biarkan kosong jika tidak ingin mengubah password">
                <span class="help-text">Ketik password baru hanya jika Anda ingin mengganti password Anda saat ini.</span>
            </div>

            <button type="submit" class="btn-submit">Simpan Perubahan Profil</button>
            <a href="<?= $back_link ?>" class="btn-back">&larr; Kembali ke Dashboard</a>
        </form>
    </div>

</body>
</html>