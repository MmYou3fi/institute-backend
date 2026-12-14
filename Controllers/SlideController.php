<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Helpers\Upload;
use Helpers\Validator;
use Throwable;

final class SlideController
{
    public static function index(): void
    {
        $slides = Database::connection()
            ->query('SELECT slide_id, title, description, alt_text, badge, img_url, is_active FROM slide_shows ORDER BY slide_id')
            ->fetchAll();

        foreach ($slides as &$slide) {
            $slide['img_url'] = Upload::publicPath($slide['img_url'] ?? null);
            $slide['is_active'] = (int) ($slide['is_active'] ?? 1) === 1;
        }
        unset($slide);

        Response::success($slides, 'لیست اسلایدها');
    }

    public static function store(Request $request): void
    {
        $rawBody = $request->body();
        $data = Validator::validate($rawBody, [
            'title' => ['required', 'max:150'],
            'description' => ['max:1000'],
            'alt_text' => ['max:200'],
            'badge' => ['max:80'],
            'img_url' => ['max:255'],
        ]);

        $file = $request->file('image');
        $uploadedPath = Upload::hasFile($file) ? Upload::image($file, 'slides') : null;
        $providedPath = $uploadedPath ?? Upload::normalizeUrl($data['img_url'] ?? null);
        if ($providedPath === null) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'image' => 'تصویر اسلاید الزامی است',
            ]);
        }

        $isActive = self::toFlag($rawBody['is_active'] ?? true);
        $pdo = Database::connection();
        try {
            $statement = $pdo->prepare(
                'INSERT INTO slide_shows (title, description, alt_text, badge, img_url, is_active)
                 VALUES (:title, :description, :alt_text, :badge, :img_url, :is_active)'
            );
            $statement->execute([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'alt_text' => $data['alt_text'] ?? null,
                'badge' => $data['badge'] ?? null,
                'img_url' => $providedPath,
                'is_active' => $isActive,
            ]);
        } catch (Throwable $exception) {
            Upload::delete($uploadedPath);
            throw $exception;
        }

        Response::success(self::find((int) $pdo->lastInsertId()), 'اسلاید با موفقیت اضافه شد', 201);
    }

    public static function update(Request $request, string $id): void
    {
        $slideId = Validator::id($id);
        $slide = self::find($slideId);
        $rawBody = $request->body();
        $data = Validator::validate($rawBody, [
            'title' => ['required', 'max:150'],
            'description' => ['max:1000'],
            'alt_text' => ['max:200'],
            'badge' => ['max:80'],
            'img_url' => ['max:255'],
        ]);

        $file = $request->file('image');
        $uploadedPath = Upload::hasFile($file) ? Upload::image($file, 'slides') : null;
        $providedUrl = $uploadedPath === null ? Upload::normalizeUrl($data['img_url'] ?? null) : null;
        if (
            $uploadedPath === null
            && isset($data['img_url'])
            && trim((string) $data['img_url']) !== ''
            && $providedUrl === null
        ) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'img_url' => 'نشانی تصویر معتبر نیست',
            ]);
        }

        $nextPath = $uploadedPath ?? $providedUrl ?? $slide['img_url'];
        $isActive = array_key_exists('is_active', $rawBody)
            ? self::toFlag($rawBody['is_active'])
            : ((int) $slide['is_active'] === 1 ? 1 : 0);

        try {
            $statement = Database::connection()->prepare(
                'UPDATE slide_shows
                 SET title = :title, description = :description, alt_text = :alt_text, badge = :badge, img_url = :img_url, is_active = :is_active
                 WHERE slide_id = :slide_id'
            );
            $statement->execute([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'alt_text' => $data['alt_text'] ?? null,
                'badge' => $data['badge'] ?? null,
                'img_url' => $nextPath,
                'is_active' => $isActive,
                'slide_id' => $slideId,
            ]);
        } catch (Throwable $exception) {
            Upload::delete($uploadedPath);
            throw $exception;
        }

        if ($nextPath !== $slide['img_url'] && ($uploadedPath !== null || $providedUrl !== null)) {
            Upload::delete($slide['img_url']);
        }

        Response::success(self::find($slideId), 'اسلاید با موفقیت ویرایش شد');
    }

    public static function destroy(Request $request, string $id): void
    {
        $slideId = Validator::id($id);
        $slide = self::find($slideId);

        $statement = Database::connection()->prepare('DELETE FROM slide_shows WHERE slide_id = :slide_id');
        $statement->execute(['slide_id' => $slideId]);
        Upload::delete($slide['img_url']);

        Response::success(null, 'اسلاید حذف شد');
    }

    private static function toFlag(mixed $value): int
    {
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($parsed === null) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'is_active' => 'مقدار فعال بودن باید true یا false باشد',
            ]);
        }

        return $parsed ? 1 : 0;
    }

    private static function find(int $id): array
    {
        $statement = Database::connection()->prepare(
            'SELECT slide_id, title, description, alt_text, badge, img_url, is_active
             FROM slide_shows
             WHERE slide_id = :slide_id'
        );
        $statement->execute(['slide_id' => $id]);
        $slide = $statement->fetch();

        if ($slide === false) {
            throw new HttpException('اسلاید یافت نشد', 404);
        }

        $slide['img_url'] = Upload::publicPath($slide['img_url'] ?? null);
        $slide['is_active'] = (int) ($slide['is_active'] ?? 1) === 1;

        return $slide;
    }
}
