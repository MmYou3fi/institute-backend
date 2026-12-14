<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Helpers\Validator;

final class StatisticController
{
    private const RULES = [
        'title' => ['required', 'max:150'],
        'value' => ['required', 'max:100'],
    ];

    public static function index(): void
    {
        $items = self::all();

        Response::success(['items' => $items, 'total' => count($items)], 'لیست آمارها');
    }

    public static function publicIndex(): void
    {
        Response::success(self::all(), 'آمارهای صفحه‌ی اصلی');
    }

    public static function store(Request $request): void
    {
        $data = Validator::validate($request->body(), self::RULES);
        $pdo = Database::connection();

        $statement = $pdo->prepare(
            'INSERT INTO statistics (title, value) VALUES (:title, :value)'
        );
        $statement->execute([
            'title' => $data['title'],
            'value' => (string) $data['value'],
        ]);

        Response::success(self::find((int) $pdo->lastInsertId()), 'آمار با موفقیت اضافه شد', 201);
    }

    public static function update(Request $request, string $id): void
    {
        $statisticId = Validator::id($id);
        self::find($statisticId);

        $data = Validator::validate($request->body(), self::RULES);

        $statement = Database::connection()->prepare(
            'UPDATE statistics SET title = :title, value = :value WHERE statistic_id = :statistic_id'
        );
        $statement->execute([
            'title' => $data['title'],
            'value' => (string) $data['value'],
            'statistic_id' => $statisticId,
        ]);

        Response::success(self::find($statisticId), 'آمار با موفقیت ویرایش شد');
    }

    public static function destroy(Request $request, string $id): void
    {
        $statisticId = Validator::id($id);
        self::find($statisticId);

        $statement = Database::connection()->prepare(
            'DELETE FROM statistics WHERE statistic_id = :statistic_id'
        );
        $statement->execute(['statistic_id' => $statisticId]);

        Response::success(null, 'آمار حذف شد');
    }

    private static function all(): array
    {
        return Database::connection()
            ->query('SELECT statistic_id AS id, title, value FROM statistics ORDER BY statistic_id')
            ->fetchAll();
    }

    private static function find(int $id): array
    {
        $statement = Database::connection()->prepare(
            'SELECT statistic_id AS id, title, value FROM statistics WHERE statistic_id = :statistic_id'
        );
        $statement->execute(['statistic_id' => $id]);
        $statistic = $statement->fetch();

        if ($statistic === false) {
            throw new HttpException('آمار یافت نشد', 404);
        }

        return $statistic;
    }
}
