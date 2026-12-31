<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Helpers\AssignmentUpload;
use Helpers\Pagination;
use Helpers\SmtpMailer;
use Helpers\SupportInput;
use Helpers\SupportUpload;
use Models\Score;
use Models\SupportTicket;
use Throwable;

/**
 * Admin-only support ticket endpoints.
 * Attachment download is the protective ninth endpoint for file_url.
 */
final class SupportTicketController
{
    /** POST /api/admin/support/tickets */
    public static function store(Request $request): void
    {
        $data = SupportInput::validate($request->body());
        $files = array_merge(
            AssignmentUpload::normalize($request->file('attachments')),
            AssignmentUpload::normalize($request->file('file'))
        );
        $prepared = SupportUpload::prepare($files);

        $pdo = Database::connection();
        $adminId = (int) ($request->user['user_id'] ?? 0);
        $ticket = SupportTicket::create($pdo, $adminId, $data);
        $stored = [];
        $attachmentRows = [];

        try {
            $stored = SupportUpload::store($ticket['ticket_id'], $prepared);

            foreach ($stored as $file) {
                $attachmentId = SupportTicket::addAttachment($ticket['ticket_id'], $file);
                $attachmentRows[] = $file + ['attachment_id' => $attachmentId];
            }
        } catch (Throwable $exception) {
            foreach ($stored as $file) {
                SupportUpload::deleteStored($file['file_url']);
            }

            SupportTicket::remove($ticket['ticket_id']);

            if ($exception instanceof HttpException) {
                throw $exception;
            }

            throw new HttpException('ثبت تیکت پشتیبانی ناموفق بود', 500);
        }

        $mailAttachments = [];

        foreach ($attachmentRows as $row) {
            $path = SupportUpload::diskPath($row['file_url']);

            if ($path === null) {
                continue;
            }

            $content = file_get_contents($path);

            if ($content === false) {
                continue;
            }

            $mailAttachments[] = [
                'file_name' => $row['file_name'],
                'mime_type' => $row['mime_type'],
                'content' => $content,
            ];
        }

        $mailData = $data + ['ticket_code' => $ticket['ticket_code']];

        try {
            SmtpMailer::sendTicket($mailData, $mailAttachments);
        } catch (Throwable $exception) {
            SupportTicket::markFailed($ticket['ticket_id'], $exception->getMessage());

            throw new HttpException(
                'تیکت ذخیره شد اما ارسال ایمیل در این لحظه ناموفق بود. لطفاً دقایقی دیگر مجدداً تلاش کنید.',
                502,
                [
                    'ticket_code' => $ticket['ticket_code'],
                    'mail' => 'خطا در برقراری ارتباط با سرور SMTP',
                ]
            );
        }

        SupportTicket::markSent($ticket['ticket_id']);

        Response::success([
            'ticket_code' => $ticket['ticket_code'],
            'subject' => $data['subject'],
            'status' => 'sent',
            'attachments_count' => count($attachmentRows),
            'created_at' => Score::iso($ticket['created_at']),
            'created_at_jalali' => SupportTicket::jalaliStamp($ticket['created_at']),
        ], 'تیکت پشتیبانی با موفقیت ارسال شد', 201);
    }

    /** GET /api/admin/support/tickets */
    public static function index(Request $request): void
    {
        $pagination = Pagination::fromRequest($request);
        $status = SupportInput::statusFilter($request->query('status'));
        $result = SupportTicket::list($status, (int) $pagination['per_page'], (int) $pagination['offset']);

        Response::success([
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => (int) $pagination['page'],
            'per_page' => (int) $pagination['per_page'],
        ], 'لیست تیکت‌های پشتیبانی');
    }

    /** GET /api/admin/support/tickets/{ticketCode} */
    public static function show(Request $request, string $ticketCode): void
    {
        if (preg_match('/^[0-9]{6}$/', $ticketCode) !== 1) {
            throw new HttpException('تیکت پشتیبانی یافت نشد', 404);
        }

        $ticket = SupportTicket::detail($ticketCode);

        if ($ticket === null) {
            throw new HttpException('تیکت پشتیبانی یافت نشد', 404);
        }

        Response::success($ticket, 'جزئیات تیکت پشتیبانی');
    }

    /** GET /api/admin/support/tickets/{ticketCode}/attachments/{attachmentId} */
    public static function attachment(Request $request, string $ticketCode, string $attachmentId): void
    {
        if (preg_match('/^[0-9]{6}$/', $ticketCode) !== 1) {
            throw new HttpException('فایل پیوست یافت نشد', 404);
        }

        if (preg_match('/^[1-9][0-9]*$/', $attachmentId) !== 1) {
            throw new HttpException('فایل پیوست یافت نشد', 404);
        }

        $row = SupportTicket::attachmentForTicket($ticketCode, (int) $attachmentId);

        if ($row === null) {
            throw new HttpException('فایل پیوست یافت نشد', 404);
        }

        $path = SupportUpload::diskPath((string) $row['file_url']);

        if ($path === null) {
            throw new HttpException('فایل پیوست یافت نشد', 404);
        }

        $content = file_get_contents($path);

        if ($content === false) {
            throw new HttpException('خواندن فایل ممکن نشد', 500);
        }

        header('X-Content-Type-Options: nosniff');

        Response::download(
            $content,
            SupportUpload::headerFilename((string) $row['file_name']),
            (string) $row['mime_type']
        );
    }
}
