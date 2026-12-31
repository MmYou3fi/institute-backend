<?php

declare(strict_types=1);

namespace Models;

use Core\Database;
use Helpers\JalaliDate;
use PDO;
use PDOException;
use RuntimeException;

final class SupportTicket
{
    // ------------------------------------------------------------------
    // Codes and URLs
    // ------------------------------------------------------------------

    public static function generateCode(PDO $pdo): string
    {
        $check = $pdo->prepare('SELECT COUNT(*) FROM support_tickets WHERE ticket_code = :code');

        for ($i = 0; $i < 10; $i++) {
            $code = (string) random_int(100000, 999999);
            $check->execute(['code' => $code]);

            if ((int) $check->fetchColumn() === 0) {
                return $code;
            }
        }

        throw new RuntimeException('Cannot generate unique ticket code');
    }

    public static function attachmentUrl(string $ticketCode, int $attachmentId): string
    {
        return '/api/admin/support/tickets/' . $ticketCode . '/attachments/' . $attachmentId;
    }

    /** "YYYY/MM/DD · HH:MM" (Tehran time). */
    public static function jalaliStamp(?string $timestamp): ?string
    {
        if ($timestamp === null || $timestamp === '') {
            return null;
        }

        $time = strtotime($timestamp);

        if ($time === false) {
            return null;
        }

        $jalali = JalaliDate::fromGregorian(date('Y-m-d', $time));

        return $jalali === null ? null : $jalali . ' · ' . date('H:i', $time);
    }

    // ------------------------------------------------------------------
    // Writes
    // ------------------------------------------------------------------

    /**
     * Inserts a pending ticket. Retries with a new code up to 5 times on a
     * UNIQUE(ticket_code) collision.
     *
     * @return array{ticket_id: int, ticket_code: string, created_at: string}
     */
    public static function create(PDO $pdo, int $adminId, array $data): array
    {
        $attempts = 0;

        while (true) {
            $attempts++;
            $code = self::generateCode($pdo);

            try {
                $statement = $pdo->prepare(
                    "INSERT INTO support_tickets
                        (ticket_code, admin_user_id, subject, full_name, institute_name, email, message, status)
                     VALUES
                        (:ticket_code, :admin_user_id, :subject, :full_name, :institute_name, :email, :message, 'pending')"
                );
                $statement->execute([
                    'ticket_code' => $code,
                    'admin_user_id' => $adminId,
                    'subject' => $data['subject'],
                    'full_name' => $data['full_name'],
                    'institute_name' => $data['institute_name'],
                    'email' => $data['email'],
                    'message' => $data['message'],
                ]);
                $ticketId = (int) $pdo->lastInsertId();
                $created = $pdo->prepare('SELECT created_at FROM support_tickets WHERE ticket_id = :id');
                $created->execute(['id' => $ticketId]);

                return [
                    'ticket_id' => $ticketId,
                    'ticket_code' => $code,
                    'created_at' => (string) $created->fetchColumn(),
                ];
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() === '23000' && $attempts < 5) {
                    continue;
                }

                throw $exception;
            }
        }
    }

    public static function addAttachment(int $ticketId, array $file): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'INSERT INTO support_ticket_attachments (ticket_id, file_url, file_name, mime_type, file_size)
             VALUES (:ticket_id, :file_url, :file_name, :mime_type, :file_size)'
        );
        $statement->execute([
            'ticket_id' => $ticketId,
            'file_url' => $file['file_url'],
            'file_name' => $file['file_name'],
            'mime_type' => $file['mime_type'],
            'file_size' => $file['file_size'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function markSent(int $ticketId): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE support_tickets SET status = 'sent', sent_at = NOW(), smtp_error = NULL WHERE ticket_id = :id"
        );
        $statement->execute(['id' => $ticketId]);
    }

    public static function markFailed(int $ticketId, string $error): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE support_tickets SET status = 'failed', smtp_error = :error WHERE ticket_id = :id"
        );
        $statement->execute([
            'error' => mb_substr($error, 0, 1000, 'UTF-8'),
            'id' => $ticketId,
        ]);
    }

    public static function remove(int $ticketId): void
    {
        $statement = Database::connection()->prepare('DELETE FROM support_tickets WHERE ticket_id = :id');
        $statement->execute(['id' => $ticketId]);
    }

    // ------------------------------------------------------------------
    // Reads
    // ------------------------------------------------------------------

    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public static function list(?string $status, int $limit, int $offset): array
    {
        $pdo = Database::connection();
        $where = $status === null ? '' : ' WHERE t.status = :status';
        $params = $status === null ? [] : ['status' => $status];

        $count = $pdo->prepare('SELECT COUNT(*) FROM support_tickets t' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $pdo->prepare(
            'SELECT t.ticket_code, t.subject, t.full_name, t.institute_name, t.email, t.status,
                    t.created_at,
                    (SELECT COUNT(*) FROM support_ticket_attachments a WHERE a.ticket_id = t.ticket_id) AS attachments_count
             FROM support_tickets t'
            . $where
            . ' ORDER BY t.created_at DESC, t.ticket_id DESC LIMIT :limit OFFSET :offset'
        );

        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value);
        }

        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $items = [];

        foreach ($statement->fetchAll() as $row) {
            $items[] = [
                'ticket_code' => (string) $row['ticket_code'],
                'subject' => (string) $row['subject'],
                'full_name' => (string) $row['full_name'],
                'institute_name' => (string) $row['institute_name'],
                'email' => (string) $row['email'],
                'status' => (string) $row['status'],
                'attachments_count' => (int) $row['attachments_count'],
                'created_at' => Score::iso($row['created_at']),
                'created_at_jalali' => self::jalaliStamp($row['created_at']),
            ];
        }

        return ['items' => $items, 'total' => $total];
    }

    public static function detail(string $ticketCode): ?array
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'SELECT ticket_id, ticket_code, subject, full_name, institute_name, email, message, status, created_at
             FROM support_tickets WHERE ticket_code = :code'
        );
        $statement->execute(['code' => $ticketCode]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        $attachments = $pdo->prepare(
            'SELECT attachment_id, file_name, mime_type, file_size
             FROM support_ticket_attachments
             WHERE ticket_id = :ticket_id
             ORDER BY attachment_id'
        );
        $attachments->execute(['ticket_id' => (int) $row['ticket_id']]);
        $files = [];

        foreach ($attachments->fetchAll() as $file) {
            $attachmentId = (int) $file['attachment_id'];
            $files[] = [
                'attachment_id' => $attachmentId,
                'file_name' => (string) $file['file_name'],
                'mime_type' => (string) $file['mime_type'],
                'file_size' => (int) $file['file_size'],
                'file_url' => self::attachmentUrl((string) $row['ticket_code'], $attachmentId),
            ];
        }

        return [
            'ticket_code' => (string) $row['ticket_code'],
            'subject' => (string) $row['subject'],
            'full_name' => (string) $row['full_name'],
            'institute_name' => (string) $row['institute_name'],
            'email' => (string) $row['email'],
            'message' => (string) $row['message'],
            'status' => (string) $row['status'],
            'created_at' => Score::iso($row['created_at']),
            'created_at_jalali' => self::jalaliStamp($row['created_at']),
            'attachments' => $files,
        ];
    }

    /** Attachment row only when it belongs to the given ticket code. */
    public static function attachmentForTicket(string $ticketCode, int $attachmentId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT a.attachment_id, a.ticket_id, a.file_url, a.file_name, a.mime_type, a.file_size, t.ticket_code
             FROM support_ticket_attachments a
             JOIN support_tickets t ON t.ticket_id = a.ticket_id
             WHERE a.attachment_id = :attachment_id AND t.ticket_code = :ticket_code'
        );
        $statement->execute([
            'attachment_id' => $attachmentId,
            'ticket_code' => $ticketCode,
        ]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }
}
