<?php
final class SchemaPatch {
    public static function hasColumn($pdo, string $table, string $column): bool {
        // Names are internal schema constants, never request data.
        $stmt = $pdo->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute([$table, $column]);
        return (bool)$stmt->fetchColumn();
    }

    private static function addColumn($pdo, string $table, string $column, string $definition): void {
        if (self::hasColumn($pdo, $table, $column)) return;
        try {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        } catch (PDOException $e) {
            if (!self::hasColumn($pdo, $table, $column)) throw $e;
        }
    }

    // Additive patches only; existing rows and files are not deleted or merged.
    public static function ensure($pdo): void {
        $columns = [
            ['users', 'session_token', 'VARCHAR(64) NULL'],
            ['users', 'deleted_at', 'DATETIME NULL DEFAULT NULL'],
            ['reports_master', 'petugas_pembantu', 'TEXT NULL'],
            ['reports_master', 'is_penugasan', 'TINYINT(1) NOT NULL DEFAULT 0'],
        ];
        foreach ($columns as [$table, $column, $definition]) {
            self::addColumn($pdo, $table, $column, $definition);
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS report_contributors (
            id_report INT NOT NULL,
            id_user INT NOT NULL,
            nama_snapshot VARCHAR(255) NOT NULL,
            waktu_aktivitas DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id_report, id_user),
            INDEX idx_contributor_user (id_user)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        // Database operasional lama sudah mempunyai report_contributors dengan
        // id_contrib, uniq_report_user dan waktu_kontribusi. CREATE IF NOT EXISTS
        // tidak memigrasikan tabel tersebut. Tambahkan hanya kolom yang kurang.
        self::addColumn($pdo, 'report_contributors', 'nama_snapshot', 'VARCHAR(255) NULL');
        self::addColumn($pdo, 'report_contributors', 'waktu_aktivitas', 'DATETIME NULL DEFAULT NULL');
        if (self::hasColumn($pdo, 'report_contributors', 'waktu_kontribusi')) {
            // Pertahankan waktu historis yang asli, jangan isi dengan waktu migrasi.
            $pdo->exec("UPDATE report_contributors SET waktu_aktivitas = waktu_kontribusi WHERE waktu_aktivitas IS NULL AND waktu_kontribusi IS NOT NULL");
        }
        $pdo->exec("UPDATE report_contributors c JOIN users u ON c.id_user = u.id_user SET c.nama_snapshot = u.nama_lengkap WHERE c.nama_snapshot IS NULL OR c.nama_snapshot = ''");
        // Kedua skema memiliki UNIQUE(id_report,id_user) atau primary key gabungan.
        // Jangan mengganti primary key, menghapus kontributor atau menggabungkan data.
        // Backward compatibility for old ENUM categories, including GENDEC/OMKABA.
        foreach ([['reports_master','kategori_laporan',100], ['report_files','jenis_syarat',150]] as [$table,$field,$size]) {
            $col = $pdo->query("SHOW COLUMNS FROM `$table` LIKE '$field'")->fetch(PDO::FETCH_ASSOC);
            if (!$col) continue;
            if (preg_match('/^(enum|set)\(/i', $col['Type']) || (preg_match('/^(varchar|char)\((\d+)\)/i', $col['Type'], $m) && (int)$m[2] < $size)) {
                $nullable = $col['Null'] === 'YES' ? 'NULL' : 'NOT NULL';
                $default = $col['Default'] !== null ? ' DEFAULT ' . $pdo->quote($col['Default']) : '';
                $pdo->exec("ALTER TABLE `$table` MODIFY `$field` VARCHAR($size) $nullable$default");
            }
        }
    }
}
