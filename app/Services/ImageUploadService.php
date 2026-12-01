<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

class ImageUploadService
{
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Kiểm tra định dạng thực (finfo + getimagesize) và lưu ảnh an toàn vào public/uploads/courts.
     */
    public function storeCourtImage(UploadedFile $file, string $subDir = 'courts'): string
    {
        if (!$file->isValid()) {
            throw new RuntimeException('Tệp tải lên không hợp lệ hoặc bị lỗi.');
        }

        if ($file->getSize() > 2 * 1024 * 1024) {
            throw new RuntimeException('Kích thước ảnh không được vượt quá 2MB.');
        }

        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw new RuntimeException('Không thể đọc tệp tải lên.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($realPath);
        if (!is_string($mime) || !isset(self::ALLOWED_MIMES[$mime])) {
            throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP hợp lệ.');
        }

        $imageInfo = @getimagesize($realPath);
        if ($imageInfo === false) {
            throw new RuntimeException('Nội dung tệp không phải hình ảnh hợp lệ.');
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $safeDir = preg_replace('/[^a-z0-9_-]/i', '', $subDir) ?: 'courts';
        $targetDir = public_path('uploads/' . $safeDir);

        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
        }

        $fileName = now()->format('YmdHis') . '_' . Str::random(12) . '.' . $ext;
        $file->move($targetDir, $fileName);

        return 'uploads/' . $safeDir . '/' . $fileName;
    }
}
