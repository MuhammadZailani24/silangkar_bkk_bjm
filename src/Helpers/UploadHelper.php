<?php
final class UploadHelper {
    public static function validate(array $file): void {
        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        $allowed = [
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword','application/x-ole-storage','application/vnd.ms-office','application/CDFV2'],
            'xls' => ['application/vnd.ms-excel','application/x-ole-storage','application/vnd.ms-office','application/CDFV2'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','application/zip'],
            'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
            'webp' => ['image/webp'], 'gif' => ['image/gif'], 'bmp' => ['image/bmp','image/x-ms-bmp'],
            'tif' => ['image/tiff'], 'tiff' => ['image/tiff'],
            'heic' => ['image/heic','image/heif'], 'heif' => ['image/heif','image/heic'],
        ];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])
            || (int)($file['size'] ?? 0) <= 0 || !isset($allowed[$ext])) {
            throw new RuntimeException('Berkas gagal diterima atau jenis berkas tidak didukung.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, $allowed[$ext], true)) {
            throw new RuntimeException('Isi berkas tidak sesuai dengan jenis ekstensi.');
        }
        if (in_array($ext, ['docx','xlsx'], true) && $mime === 'application/zip') {
            $zip = new ZipArchive();
            if ($zip->open($file['tmp_name']) !== true) throw new RuntimeException('Dokumen Office tidak valid.');
            $valid = $zip->locateName('[Content_Types].xml') !== false &&
                $zip->locateName($ext === 'docx' ? 'word/document.xml' : 'xl/workbook.xml') !== false;
            $zip->close();
            if (!$valid) throw new RuntimeException('Dokumen Office tidak valid.');
        }
    }
    public static function move(array $file, string $dir, string $prefix): string {
        self::validate($file);
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('Folder penyimpanan tidak tersedia.');
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $name = $prefix . bin2hex(random_bytes(18)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
            throw new RuntimeException('Berkas tidak dapat disimpan.');
        }
        return $name;
    }
    public static function serve(string $dir, string $name, string $original, bool $inline = false): void {
        if ($name === '' || basename($name) !== $name || !is_file($dir . $name)) {
            http_response_code(404); exit('Berkas tidak ditemukan.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($dir . $name);
        // Hanya PDF dan gambar raster dapat dilihat inline; lainnya unduhan.
        $inline = $inline && in_array($mime, ['application/pdf','image/jpeg','image/png','image/webp','image/gif','image/bmp','image/tiff'], true);
        $safe = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($original)) ?: 'dokumen';
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Security-Policy: sandbox');
        header('Content-Type: ' . ($inline ? $mime : 'application/octet-stream'));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $safe . '"; filename*=UTF-8\'\'' . rawurlencode(basename($original)));
        header('Content-Length: ' . filesize($dir . $name));
        readfile($dir . $name);
        exit;
    }
}
