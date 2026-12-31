<?php

declare(strict_types=1);

namespace Helpers;

use Core\Env;
use RuntimeException;

/**
 * Lightweight SMTP mailer (no Composer dependency).
 * Supports SMTPS (465), STARTTLS (587), AUTH LOGIN, UTF-8, RTL HTML,
 * text/plain alternative and MIME attachments.
 *
 * All settings come from the server .env; no secret is ever placed in the
 * message body or logs.
 */
final class SmtpMailer
{
    private const CONNECT_TIMEOUT = 15;

    private const READ_TIMEOUT = 20;

    private const MAX_RESPONSE_LINES = 50;

    /**
     * Reads SMTP settings from .env. Throws when required values are missing.
     *
     * @return array{host:string, port:int, encryption:string, username:string, password:string, from_email:string, from_name:string, to_email:string}
     */
    public static function config(): array
    {
        $host = trim((string) Env::get('SMTP_HOST', ''));
        $portRaw = trim((string) Env::get('SMTP_PORT', ''));
        $encryption = strtolower(trim((string) Env::get('SMTP_ENCRYPTION', '')));
        $username = (string) Env::get('SMTP_USERNAME', '');
        $password = (string) Env::get('SMTP_PASSWORD', '');
        $fromEmail = trim((string) Env::get('SMTP_FROM_EMAIL', ''));
        $fromName = trim((string) Env::get('SMTP_FROM_NAME', ''));
        $toEmail = trim((string) Env::get('SUPPORT_TO_EMAIL', ''));

        if ($host === '') {
            throw new RuntimeException('SMTP_HOST is not configured');
        }

        if (preg_match('/^[0-9]{1,5}$/', $portRaw) !== 1 || (int) $portRaw < 1 || (int) $portRaw > 65535) {
            throw new RuntimeException('SMTP_PORT is not configured');
        }

        if (!in_array($encryption, ['', 'tls', 'ssl'], true)) {
            throw new RuntimeException('SMTP_ENCRYPTION is invalid');
        }

        if ($fromEmail === '' || filter_var($fromEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('SMTP_FROM_EMAIL is not configured');
        }

        if ($toEmail === '' || filter_var($toEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('SUPPORT_TO_EMAIL is not configured');
        }

        return [
            'host' => $host,
            'port' => (int) $portRaw,
            'encryption' => $encryption,
            'username' => $username,
            'password' => $password,
            'from_email' => $fromEmail,
            'from_name' => $fromName === '' ? 'EIM Support' : $fromName,
            'to_email' => $toEmail,
        ];
    }

    /**
     * Builds the complete RFC 5322 / MIME message. Pure function, testable without network.
     *
     * @param array{ticket_code:string, subject:string, full_name:string, institute_name:string, email:string, message:string} $ticket
     * @param array<int, array{file_name:string, mime_type:string, content:string}> $attachments
     * @param array<string, mixed> $config
     */
    public static function buildMessage(array $ticket, array $attachments, array $config): string
    {
        $eol = "\r\n";
        $subject = '[EIM Support #' . $ticket['ticket_code'] . '] ' . $ticket['subject'];
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedFromName = '=?UTF-8?B?' . base64_encode((string) $config['from_name']) . '?=';
        $at = strrchr((string) $config['from_email'], '@');
        $domain = $at === false ? 'localhost' : preg_replace('/[^A-Za-z0-9.-]/', '', substr($at, 1));
        $messageId = '<' . $ticket['ticket_code'] . '.' . bin2hex(random_bytes(6)) . '@' . $domain . '>';
        $mixedBoundary = '=_eim_mixed_' . bin2hex(random_bytes(12));
        $altBoundary = '=_eim_alt_' . bin2hex(random_bytes(12));

        $headers = [
            'Date: ' . date('r'),
            'From: ' . $encodedFromName . ' <' . $config['from_email'] . '>',
            'To: <' . $config['to_email'] . '>',
            'Reply-To: <' . $ticket['email'] . '>',
            'Subject: ' . $encodedSubject,
            'Message-ID: ' . $messageId,
            'MIME-Version: 1.0',
            'X-Mailer: EIM Support',
            'X-Ticket-Code: ' . $ticket['ticket_code'],
        ];

        $text = self::textBody($ticket);
        $html = self::htmlBody($ticket);

        $alternative = '--' . $altBoundary . $eol
            . 'Content-Type: text/plain; charset=UTF-8' . $eol
            . 'Content-Transfer-Encoding: base64' . $eol . $eol
            . chunk_split(base64_encode($text), 76, $eol)
            . '--' . $altBoundary . $eol
            . 'Content-Type: text/html; charset=UTF-8' . $eol
            . 'Content-Transfer-Encoding: base64' . $eol . $eol
            . chunk_split(base64_encode($html), 76, $eol)
            . '--' . $altBoundary . '--' . $eol;

        if ($attachments === []) {
            $headers[] = 'Content-Type: multipart/alternative; boundary="' . $altBoundary . '"';

            return implode($eol, $headers) . $eol . $eol . $alternative;
        }

        $headers[] = 'Content-Type: multipart/mixed; boundary="' . $mixedBoundary . '"';
        $parts = $eol . '--' . $mixedBoundary . $eol
            . 'Content-Type: multipart/alternative; boundary="' . $altBoundary . '"' . $eol . $eol
            . $alternative;

        foreach ($attachments as $attachment) {
            $name = (string) $attachment['file_name'];
            $ascii = SupportUpload::headerFilename($name);
            $parts .= '--' . $mixedBoundary . $eol
                . 'Content-Type: ' . $attachment['mime_type'] . '; name="' . $ascii . '"' . $eol
                . 'Content-Transfer-Encoding: base64' . $eol
                . 'Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name) . $eol
                . $eol
                . chunk_split(base64_encode((string) $attachment['content']), 76, $eol);
        }

        $parts .= '--' . $mixedBoundary . '--' . $eol;

        return implode($eol, $headers) . $eol . $parts;
    }

    private static function textBody(array $ticket): string
    {
        return "تیکت جدید پشتیبانی EIM\n\n"
            . 'کد رهگیری: ' . $ticket['ticket_code'] . "\n"
            . 'عنوان: ' . $ticket['subject'] . "\n"
            . 'فرستنده: ' . $ticket['full_name'] . "\n"
            . 'آموزشگاه: ' . $ticket['institute_name'] . "\n"
            . 'ایمیل: ' . $ticket['email'] . "\n\n"
            . "متن پیام:\n" . $ticket['message'] . "\n";
    }

    private static function htmlBody(array $ticket): string
    {
        $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        $subject = $escape($ticket['subject']);
        $fullName = $escape($ticket['full_name']);
        $institute = $escape($ticket['institute_name']);
        $email = $escape($ticket['email']);
        $code = $escape($ticket['ticket_code']);
        $message = nl2br($escape($ticket['message']));

        return '<html lang="fa" dir="rtl"><head><meta charset="UTF-8"><title>تیکت پشتیبانی EIM</title></head>'
            . '<body style="font-family:Tahoma,Vazirmatn,Arial,sans-serif;background:#fff1f2;color:#222;padding:16px;">'
            . '<div style="max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #fedbdf;border-radius:12px;overflow:hidden;">'
            . '<div style="background:#cc1120;color:#ffffff;padding:14px 18px;font-weight:bold;font-size:16px;">تیکت جدید پشتیبانی — EIM</div>'
            . '<div style="padding:18px;line-height:1.9;font-size:14px;">'
            . '<p><strong>کد رهگیری:</strong> ' . $code . '</p>'
            . '<p><strong>عنوان:</strong> ' . $subject . '</p>'
            . '<p><strong>فرستنده:</strong> ' . $fullName . '</p>'
            . '<p><strong>آموزشگاه:</strong> ' . $institute . '</p>'
            . '<p><strong>ایمیل:</strong> ' . $email . '</p>'
            . '<hr style="border:none;border-top:1px solid #fedbdf;margin:14px 0;">'
            . '<p><strong>متن پیام:</strong></p>'
            . '<div style="background:#fff1f2;border-radius:8px;padding:12px;">' . $message . '</div>'
            . '</div></div></body></html>';
    }

    /**
     * Sends one ticket message.
     *
     * @param array{ticket_code:string, subject:string, full_name:string, institute_name:string, email:string, message:string} $ticket
     * @param array<int, array{file_name:string, mime_type:string, content:string}> $attachments
     */
    public static function sendTicket(array $ticket, array $attachments): void
    {
        $config = self::config();
        $message = self::buildMessage($ticket, $attachments, $config);
        self::sendRaw($config, $message);
    }

    /** @param array<string, mixed> $config */
    private static function sendRaw(array $config, string $message): void
    {
        if (strlen($message) > 45 * 1024 * 1024) {
            throw new RuntimeException('حجم ایمیل تیکت بیش از حد مجاز است');
        }

        $remote = ($config['encryption'] === 'ssl' ? 'ssl://' : 'tcp://')
            . $config['host'] . ':' . (int) $config['port'];
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'peer_name' => (string) $config['host'],
                'SNI_enabled' => true,
            ],
        ]);
        $socket = @stream_socket_client(
            $remote,
            $errno,
            $errstr,
            self::CONNECT_TIMEOUT,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if ($socket === false) {
            throw new RuntimeException('خطا در برقراری ارتباط با سرور SMTP');
        }

        stream_set_timeout($socket, self::READ_TIMEOUT);

        try {
            self::expect($socket, [220]);
            self::command($socket, 'EHLO eim.local', [250]);

            if ($config['encryption'] === 'tls') {
                self::command($socket, 'STARTTLS', [220]);

                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('خطا در برقراری اتصال امن STARTTLS');
                }

                self::command($socket, 'EHLO eim.local', [250]);
            }

            if ($config['username'] !== '') {
                self::command($socket, 'AUTH LOGIN', [334]);
                self::command($socket, base64_encode((string) $config['username']), [334]);
                self::command($socket, base64_encode((string) $config['password']), [235]);
            }

            self::command($socket, 'MAIL FROM:<' . $config['from_email'] . '>', [250]);
            self::command($socket, 'RCPT TO:<' . $config['to_email'] . '>', [250, 251]);
            self::command($socket, 'DATA', [354]);

            $stuffed = preg_replace('/^\./m', '..', $message) ?? $message;

            if ($stuffed === '' || !str_ends_with($stuffed, "\r\n")) {
                $stuffed .= "\r\n";
            }

            if (fwrite($socket, $stuffed) === false) {
                throw new RuntimeException('خطا در ارسال داده ایمیل به سرور SMTP');
            }

            self::command($socket, '.', [250]);
            self::commandSilently($socket, 'QUIT', [221]);
        } finally {
            @fclose($socket);
        }
    }

    /** @param resource $socket */
    private static function command($socket, string $command, array $expected): string
    {
        if (fwrite($socket, $command . "\r\n") === false) {
            throw new RuntimeException('خطا در ارسال دستور به سرور SMTP');
        }

        return self::expect($socket, $expected);
    }

    /** @param resource $socket */
    private static function commandSilently($socket, string $command, array $expected): void
    {
        try {
            self::command($socket, $command, $expected);
        } catch (RuntimeException) {
            // ignore QUIT errors
        }
    }

    /** @param resource $socket */
    private static function expect($socket, array $expected): string
    {
        $response = '';
        $lines = 0;

        while ($lines < self::MAX_RESPONSE_LINES) {
            $lines++;
            $line = fgets($socket, 2048);

            if ($line === false) {
                throw new RuntimeException('پاسخ سرور SMTP دریافت نشد');
            }

            $response .= $line;

            if (preg_match('/^(\d{3})([ -])/', $line, $matches) !== 1) {
                continue;
            }

            if ($matches[2] === '-') {
                continue;
            }

            $code = (int) $matches[1];

            if (!in_array($code, $expected, true)) {
                throw new RuntimeException('سرور SMTP پاسخ نامعتبر داد (' . $code . ')');
            }

            return $response;
        }

        throw new RuntimeException('پاسخ سرور SMTP بیش از حد طولانی بود');
    }
}
