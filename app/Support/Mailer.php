<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\App;
use App\Repositories\EmailLogRepository;

final class Mailer
{
    /**
     * Queues an email into email_logs and attempts SMTP delivery when configured.
     * Returns true when the message was handed to a transport without error.
     */
    public static function send(?int $orderId, string $toEmail, string $subject, string $htmlBody): bool
    {
        $logs = new EmailLogRepository();
        $logId = $logs->create($orderId, $toEmail, $subject, $htmlBody);

        $host = (string) App::config('mail.smtp_host', '');
        if ($host === '') {
            $dir = BASE_PATH . '/storage/logs';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            @file_put_contents(
                $dir . '/mail-' . date('Ymd') . '.log',
                '[' . date('Y-m-d H:i:s') . "] TO: {$toEmail}\nSUBJECT: {$subject}\n{$htmlBody}\n\n",
                FILE_APPEND
            );
            $logs->markSent($logId);
            return true;
        }

        try {
            self::smtpSend($toEmail, $subject, $htmlBody);
            $logs->markSent($logId);
            return true;
        } catch (\Throwable $e) {
            $logs->markFailed($logId, $e->getMessage());
            return false;
        }
    }

    private static function smtpSend(string $to, string $subject, string $body): void
    {
        $host = (string) App::config('mail.smtp_host');
        $port = (int) App::config('mail.smtp_port', 587);
        $username = (string) App::config('mail.smtp_username');
        $password = (string) App::config('mail.smtp_password');
        $from = (string) App::config('mail.from');
        $fromName = (string) App::config('mail.from_name');
        $encryption = (string) App::config('mail.encryption', 'tls');

        $socket = @stream_socket_client('tcp://' . $host . ':' . $port, $errno, $errstr, 15);
        if (!$socket) {
            throw new \RuntimeException('SMTP connect failed: ' . $errstr);
        }
        stream_set_timeout($socket, 15);
        $read = static function () use ($socket): string {
            $data = '';
            while (($line = fgets($socket, 515)) !== false) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };
        $write = static function (string $command) use ($socket): void {
            fwrite($socket, $command . "\r\n");
        };

        $read();
        $write('EHLO ' . gethostname());
        $read();

        if ($encryption === 'tls') {
            $write('STARTTLS');
            $read();
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \RuntimeException('SMTP TLS negotiation failed.');
            }
            $write('EHLO ' . gethostname());
            $read();
        }

        if ($username !== '') {
            $write('AUTH LOGIN');
            $read();
            $write(base64_encode($username));
            $read();
            $write(base64_encode($password));
            $response = $read();
            if (!str_starts_with($response, '235')) {
                throw new \RuntimeException('SMTP auth failed: ' . trim($response));
            }
        }

        $write('MAIL FROM:<' . $from . '>');
        $read();
        $write('RCPT TO:<' . $to . '>');
        $read();
        $write('DATA');
        $read();

        $headers = [
            'From: ' . $fromName . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . $subject,
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Date: ' . date('r'),
        ];
        $payload = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n.", "\n..", $body) . "\r\n.";
        $write($payload);
        $read();
        $write('QUIT');
        fclose($socket);
    }
}
