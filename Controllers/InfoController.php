<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Helpers\Normalizer;
use Helpers\Validator;

final class InfoController
{
    public static function update(Request $request): void
    {
        $rawBody = $request->body();
        if (isset($rawBody['phone']) && is_string($rawBody['phone'])) {
            $rawBody['phone'] = Normalizer::digits($rawBody['phone']);
        }

        $data = Validator::validate($rawBody, [
            'about' => ['max:5000'],
            'phone' => ['max:30'],
            'email' => ['max:120', 'email'],
            'address' => ['max:255'],
        ]);
        if ($data === []) {
            throw new HttpException('اطلاعاتی برای ذخیره ارسال نشده است', 422);
        }

        $pdo = Database::connection();
        $infoId = $pdo->query(
            'SELECT info_id FROM info ORDER BY info_id LIMIT 1'
        )->fetchColumn();

        $allowedFields = ['about', 'phone', 'email', 'address'];
        if ($infoId === false) {
            $insert = $pdo->prepare(
                'INSERT INTO info (about, phone, email, address) VALUES (:about, :phone, :email, :address)'
            );
            $insert->execute([
                'about' => $data['about'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
            ]);
            $infoId = $pdo->lastInsertId();
        } else {
            $updates = [];
            $params = ['info_id' => $infoId];
            foreach ($allowedFields as $field) {
                if (array_key_exists($field, $rawBody)) {
                    $updates[] = "$field = :$field";
                    $params[$field] = $data[$field] ?? null;
                }
            }

            if ($updates === []) {
                throw new HttpException('اطلاعاتی برای ذخیره ارسال نشده است', 422);
            }

            $statement = $pdo->prepare(
                'UPDATE info SET ' . implode(', ', $updates) . ' WHERE info_id = :info_id'
            );
            $statement->execute($params);
        }

        $current = $pdo->prepare(
            'SELECT about, phone, email, address FROM info WHERE info_id = :info_id'
        );
        $current->execute(['info_id' => $infoId]);

        Response::success($current->fetch(), 'اطلاعات سایت ذخیره شد');
    }
}