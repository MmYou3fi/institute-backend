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

final class ProfessorController
{
    private const RULES = [
        'teacher_id' => ['int_between:1,4294967295'],
        'name' => ['required', 'max:100'],
        'skill' => ['max:100'],
        'about' => ['max:5000'],
        'img_url' => ['max:255'],
    ];

    public static function index(): void
    {
        $items = Database::connection()
            ->query('SELECT professor_id, teacher_id, name, skill, about, img_url, is_active FROM professors ORDER BY professor_id')
            ->fetchAll();

        foreach ($items as &$item) {
            $item['img_url'] = Upload::publicPath($item['img_url'] ?? null);
            $item['is_active'] = (int) ($item['is_active'] ?? 1) === 1;
        }
        unset($item);

        Response::success(['items' => $items, 'total' => count($items)], 'لیست اساتید');
    }

    public static function store(Request $request): void
    {
        $rawBody = $request->body();
        $data = Validator::validate($rawBody, self::RULES);
        $file = $request->file('image');
        $uploadedPath = Upload::hasFile($file) ? Upload::image($file, 'professors') : null;
        $providedUrl = Upload::normalizeUrl($data['img_url'] ?? null);
        self::assertValidImageUrl($data['img_url'] ?? null, $providedUrl, $uploadedPath);
        $path = $uploadedPath ?? $providedUrl;
        $isActive = self::toFlag($rawBody['is_active'] ?? true);
        $pdo = Database::connection();

        try {
            $statement = $pdo->prepare(
                'INSERT INTO professors (teacher_id, name, skill, about, img_url, is_active)
                 VALUES (:teacher_id, :name, :skill, :about, :img_url, :is_active)'
            );
            $statement->execute([
                'teacher_id' => isset($data['teacher_id']) ? (int) $data['teacher_id'] : null,
                'name' => $data['name'],
                'skill' => $data['skill'] ?? null,
                'about' => $data['about'] ?? null,
                'img_url' => $path,
                'is_active' => $isActive,
            ]);
        } catch (Throwable $exception) {
            Upload::delete($uploadedPath);
            throw $exception;
        }

        Response::success(self::find((int) $pdo->lastInsertId()), 'استاد با موفقیت اضافه شد', 201);
    }

    public static function update(Request $request, string $id): void
    {
        $professorId = Validator::id($id);
        $professor = self::find($professorId);
        $rawBody = $request->body();
        $data = Validator::validate($rawBody, self::RULES);

        $file = $request->file('image');
        $uploadedPath = Upload::hasFile($file) ? Upload::image($file, 'professors') : null;
        $providedUrl = $uploadedPath === null ? Upload::normalizeUrl($data['img_url'] ?? null) : null;
        self::assertValidImageUrl($data['img_url'] ?? null, $providedUrl, $uploadedPath);
        $nextPath = $uploadedPath ?? $providedUrl ?? $professor['img_url'];
        $isActive = array_key_exists('is_active', $rawBody)
            ? self::toFlag($rawBody['is_active'])
            : ((int) $professor['is_active'] === 1 ? 1 : 0);

        try {
            $statement = Database::connection()->prepare(
                'UPDATE professors
                 SET teacher_id = :teacher_id, name = :name, skill = :skill, about = :about, img_url = :img_url, is_active = :is_active
                 WHERE professor_id = :professor_id'
            );
            $statement->execute([
                'teacher_id' => isset($data['teacher_id']) ? (int) $data['teacher_id'] : $professor['teacher_id'],
                'name' => $data['name'],
                'skill' => $data['skill'] ?? null,
                'about' => $data['about'] ?? null,
                'img_url' => $nextPath,
                'is_active' => $isActive,
                'professor_id' => $professorId,
            ]);
        } catch (Throwable $exception) {
            Upload::delete($uploadedPath);
            throw $exception;
        }

        if ($nextPath !== $professor['img_url'] && ($uploadedPath !== null || $providedUrl !== null)) {
            Upload::delete($professor['img_url']);
        }

        Response::success(self::find($professorId), 'استاد با موفقیت ویرایش شد');
    }

    public static function destroy(Request $request, string $id): void
    {
        $professorId = Validator::id($id);
        $professor = self::find($professorId);

        $statement = Database::connection()->prepare('DELETE FROM professors WHERE professor_id = :professor_id');
        $statement->execute(['professor_id' => $professorId]);
        Upload::delete($professor['img_url']);

        Response::success(null, 'استاد حذف شد');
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

    private static function find(int $id): array
    {
        $statement = Database::connection()->prepare(
            'SELECT professor_id, teacher_id, name, skill, about, img_url, is_active
             FROM professors
             WHERE professor_id = :professor_id'
        );
        $statement->execute(['professor_id' => $id]);
        $professor = $statement->fetch();

        if ($professor === false) {
            throw new HttpException('استاد یافت نشد', 404);
        }

        $professor['img_url'] = Upload::publicPath($professor['img_url'] ?? null);
        $professor['is_active'] = (int) ($professor['is_active'] ?? 1) === 1;

        return $professor;
    }
}
