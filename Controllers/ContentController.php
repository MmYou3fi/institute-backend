<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\HttpException;
use Core\Request;
use Core\Response;
use DateTimeImmutable;
use DateTimeZone;
use Helpers\Upload;
use Helpers\Validator;
use JsonException;
use Throwable;

final class ContentController
{
    public static function index(): void
    {
        $contents = Database::connection()
            ->query(
                'SELECT content_id, slug, title, category, excerpt, excerpt_mode, description, body_json, keywords, img_url, image_alt, read_time_minutes, is_published, published_at, created_at
                 FROM new_content
                 ORDER BY COALESCE(published_at, created_at) DESC, content_id DESC'
            )
            ->fetchAll();

        foreach ($contents as &$content) {
            $content['img_url'] = Upload::publicPath($content['img_url'] ?? null);
            $content['is_published'] = (int) ($content['is_published'] ?? 1) === 1;
        }
        unset($content);

        Response::success($contents, 'لیست مطالب');
    }

    public static function store(Request $request): void
    {
        $rawBody = $request->body();
        $data = Validator::validate($rawBody, self::scalarRules());
        $bodyJson = self::encodeBodyJson($rawBody);
        $isPublished = self::toFlag($rawBody['is_published'] ?? true);
        $publishedAt = self::parsePublishedAt($rawBody['published_at'] ?? null) ?? date('Y-m-d H:i:s');
        $excerptMode = self::excerptMode($data['excerpt_mode'] ?? 'auto');

        $file = $request->file('image');
        $uploadedPath = Upload::hasFile($file) ? Upload::image($file, 'contents') : null;
        $providedUrl = Upload::normalizeUrl($data['img_url'] ?? null);
        self::assertValidImageUrl($data['img_url'] ?? null, $providedUrl, $uploadedPath);
        $path = $uploadedPath ?? $providedUrl;
        $pdo = Database::connection();

        try {
            $statement = $pdo->prepare(
                'INSERT INTO new_content (slug, title, category, excerpt, excerpt_mode, description, body_json, keywords, img_url, image_alt, read_time_minutes, is_published, published_at)
                 VALUES (:slug, :title, :category, :excerpt, :excerpt_mode, :description, :body_json, :keywords, :img_url, :image_alt, :read_time_minutes, :is_published, :published_at)'
            );
            $statement->execute([
                'slug' => $data['slug'] ?? null,
                'title' => $data['title'],
                'category' => $data['category'] ?? 'عمومی',
                'excerpt' => $data['excerpt'] ?? null,
                'excerpt_mode' => $excerptMode,
                'description' => $data['description'] ?? null,
                'body_json' => $bodyJson,
                'keywords' => $data['keywords'] ?? null,
                'img_url' => $path,
                'image_alt' => $data['image_alt'] ?? null,
                'read_time_minutes' => isset($data['read_time_minutes']) ? (int) $data['read_time_minutes'] : null,
                'is_published' => $isPublished,
                'published_at' => $publishedAt,
            ]);
        } catch (Throwable $exception) {
            Upload::delete($uploadedPath);
            throw $exception;
        }

        Response::success(self::find((int) $pdo->lastInsertId()), 'مطلب با موفقیت اضافه شد', 201);
    }

    public static function update(Request $request, string $id): void
    {
        $contentId = Validator::id($id);
        $content = self::find($contentId);
        $rawBody = $request->body();
        $data = Validator::validate($rawBody, self::scalarRules());

        $bodyJson = array_key_exists('body', $rawBody) || array_key_exists('body_json', $rawBody)
            ? self::encodeBodyJson($rawBody)
            : ($content['body_json'] ?? null);
        $isPublished = array_key_exists('is_published', $rawBody)
            ? self::toFlag($rawBody['is_published'])
            : ((int) $content['is_published'] === 1 ? 1 : 0);
        $publishedAt = array_key_exists('published_at', $rawBody)
            ? (self::parsePublishedAt($rawBody['published_at']) ?? $content['published_at'])
            : ($content['published_at'] ?? null);
        $excerptMode = array_key_exists('excerpt_mode', $rawBody)
            ? self::excerptMode($data['excerpt_mode'] ?? null)
            : ($content['excerpt_mode'] ?? 'auto');

        $file = $request->file('image');
        $uploadedPath = Upload::hasFile($file) ? Upload::image($file, 'contents') : null;
        $providedUrl = $uploadedPath === null ? Upload::normalizeUrl($data['img_url'] ?? null) : null;
        self::assertValidImageUrl($data['img_url'] ?? null, $providedUrl, $uploadedPath);
        $nextPath = $uploadedPath ?? $providedUrl ?? $content['img_url'];

        try {
            $statement = Database::connection()->prepare(
                'UPDATE new_content
                 SET slug = :slug, title = :title, category = :category, excerpt = :excerpt, excerpt_mode = :excerpt_mode,
                     description = :description, body_json = :body_json, keywords = :keywords,
                     img_url = :img_url, image_alt = :image_alt, read_time_minutes = :read_time_minutes,
                     is_published = :is_published, published_at = :published_at
                 WHERE content_id = :content_id'
            );
            $statement->execute([
                'slug' => $data['slug'] ?? $content['slug'],
                'title' => $data['title'],
                'category' => $data['category'] ?? $content['category'] ?? 'عمومی',
                'excerpt' => $data['excerpt'] ?? null,
                'excerpt_mode' => $excerptMode,
                'description' => $data['description'] ?? null,
                'body_json' => $bodyJson,
                'keywords' => $data['keywords'] ?? null,
                'img_url' => $nextPath,
                'image_alt' => $data['image_alt'] ?? null,
                'read_time_minutes' => isset($data['read_time_minutes']) ? (int) $data['read_time_minutes'] : null,
                'is_published' => $isPublished,
                'published_at' => $publishedAt,
                'content_id' => $contentId,
            ]);
        } catch (Throwable $exception) {
            Upload::delete($uploadedPath);
            throw $exception;
        }

        if ($nextPath !== $content['img_url'] && ($uploadedPath !== null || $providedUrl !== null)) {
            Upload::delete($content['img_url']);
        }

        Response::success(self::find($contentId), 'مطلب با موفقیت ویرایش شد');
    }

    public static function destroy(Request $request, string $id): void
    {
        $contentId = Validator::id($id);
        $content = self::find($contentId);

        $statement = Database::connection()->prepare('DELETE FROM new_content WHERE content_id = :content_id');
        $statement->execute(['content_id' => $contentId]);
        Upload::delete($content['img_url']);

        Response::success(null, 'مطلب حذف شد');
    }

    private static function scalarRules(): array
    {
        return [
            'slug' => ['max:160'],
            'title' => ['required', 'max:150'],
            'category' => ['max:100'],
            'excerpt' => ['max:1000'],
            'excerpt_mode' => ['max:10'],
            'description' => ['max:65000'],
            'keywords' => ['max:500'],
            'img_url' => ['max:255'],
            'image_alt' => ['max:200'],
            'read_time_minutes' => ['int_between:1,500'],
        ];
    }

    private static function excerptMode(mixed $value): string
    {
        if (!is_string($value) || !in_array($value, ['auto', 'manual'], true)) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'excerpt_mode' => 'حالت خلاصه باید auto یا manual باشد',
            ]);
        }

        return $value;
    }

    private static function assertValidImageUrl(mixed $value, ?string $normalized, ?string $uploadedPath): void
    {
        if (
            $uploadedPath === null
            && $value !== null
            && (!is_string($value) || trim($value) !== '')
            && $normalized === null
        ) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'img_url' => 'نشانی تصویر معتبر نیست',
            ]);
        }
    }

    private static function encodeBodyJson(array $rawBody): ?string
    {
        if (array_key_exists('body', $rawBody)) {
            if (!is_array($rawBody['body'])) {
                throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                    'body' => 'محتوای بدنه باید یک آرایه یا شیء باشد',
                ]);
            }

            try {
                $encoded = json_encode(
                    $rawBody['body'],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                );
            } catch (JsonException) {
                throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                    'body' => 'ساختار محتوای بدنه قابل ذخیره نیست',
                ]);
            }

            if (strlen($encoded) > 200_000) {
                throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                    'body' => 'حجم محتوای بدنه بیش از حد مجاز است',
                ]);
            }

            return $encoded;
        }

        if (!isset($rawBody['body_json'])) {
            return null;
        }
        if (!is_string($rawBody['body_json'])) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'body_json' => 'محتوای JSON باید رشته باشد',
            ]);
        }

        $trimmed = trim($rawBody['body_json']);
        if ($trimmed === '' || strlen($trimmed) > 200_000) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'body_json' => 'محتوای JSON خالی یا بیش از حد مجاز است',
            ]);
        }

        try {
            $decoded = json_decode($trimmed, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'body_json' => 'محتوای JSON معتبر نیست',
            ]);
        }
        if (!is_array($decoded)) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'body_json' => 'محتوای JSON باید آرایه یا شیء باشد',
            ]);
        }

        return $trimmed;
    }

    private static function parsePublishedAt(mixed $value): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }
        if (!is_string($value)) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'published_at' => 'تاریخ انتشار معتبر نیست',
            ]);
        }

        try {
            $date = new DateTimeImmutable(trim($value));
            return $date->setTimezone(new DateTimeZone('Asia/Tehran'))->format('Y-m-d H:i:s');
        } catch (Throwable) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'published_at' => 'تاریخ انتشار معتبر نیست',
            ]);
        }
    }

    private static function toFlag(mixed $value): int
    {
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($parsed === null) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'is_published' => 'مقدار انتشار باید true یا false باشد',
            ]);
        }

        return $parsed ? 1 : 0;
    }

    private static function find(int $id): array
    {
        $statement = Database::connection()->prepare(
            'SELECT content_id, slug, title, category, excerpt, excerpt_mode, description, body_json, keywords, img_url, image_alt, read_time_minutes, is_published, published_at, created_at
             FROM new_content
             WHERE content_id = :content_id'
        );
        $statement->execute(['content_id' => $id]);
        $content = $statement->fetch();

        if ($content === false) {
            throw new HttpException('مطلب یافت نشد', 404);
        }

        $content['img_url'] = Upload::publicPath($content['img_url'] ?? null);
        $content['is_published'] = (int) ($content['is_published'] ?? 1) === 1;

        return $content;
    }
}
