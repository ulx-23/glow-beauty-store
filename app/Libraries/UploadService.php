<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

class UploadService
{
    public const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public const ALLOWED_EXTS = ['jpg', 'jpeg', 'png', 'webp'];

    public static function uploadImage(?UploadedFile $file, string $subFolder, int $maxSizeKb = 3072): array
    {
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return ['status' => false, 'message' => 'File gambar tidak valid atau gagal diunggah.'];
        }

        if ($file->getSizeByUnit('kb') > $maxSizeKb) {
            return ['status' => false, 'message' => 'Ukuran file terlalu besar. Maksimal ' . round($maxSizeKb / 1024, 1) . ' MB.'];
        }

        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, self::ALLOWED_EXTS, true)) {
            return ['status' => false, 'message' => 'Format gambar harus JPG, PNG, atau WEBP.'];
        }

        $mime = $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            return ['status' => false, 'message' => 'Tipe MIME file gambar tidak diizinkan.'];
        }

        // Verify actual image header via getimagesize
        $info = @getimagesize($file->getTempName());
        if ($info === false) {
            return ['status' => false, 'message' => 'File yang diunggah bukan file gambar yang sah.'];
        }

        $cleanFolder = preg_replace('/[^a-zA-Z0-9_\-]/', '', $subFolder);
        $targetDir   = FCPATH . 'assets/uploads/' . $cleanFolder;
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $safeName = $cleanFolder . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $file->move($targetDir, $safeName);

        return [
            'status' => true,
            'path'   => 'assets/uploads/' . $cleanFolder . '/' . $safeName,
        ];
    }
}
