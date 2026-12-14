<?php

declare(strict_types=1);

namespace Controllers;

use Core\HttpException;
use Core\Request;
use Core\Response;
use Helpers\Upload;

final class UploadController
{
    private const ALLOWED_FOLDERS = ['slides', 'contents', 'professors', 'users'];

    public static function store(Request $request): void
    {
        $file = $request->file('file') ?? $request->file('image');
        if (!Upload::hasFile($file)) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'file' => 'فایل تصویر ارسال نشده است',
            ]);
        }

        $folder = $request->body()['folder'] ?? 'contents';
        if (!is_string($folder) || !in_array($folder, self::ALLOWED_FOLDERS, true)) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'folder' => 'مسیر بارگذاری معتبر نیست',
            ]);
        }

        $path = Upload::image($file, $folder);
        $diskPath = Upload::diskPath($path);
        if (!is_file($diskPath)) {
            throw new \RuntimeException('Uploaded image was not found on disk: ' . $diskPath);
        }

        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($diskPath);
        if (!is_string($mimeType)) {
            throw new \RuntimeException('Could not determine uploaded image MIME type.');
        }

        Response::success([
            'id' => basename($path),
            'url' => $path,
            'mimeType' => $mimeType,
            'size' => (int) filesize($diskPath),
        ], 'تصویر با موفقیت بارگذاری شد', 201);
    }
}
