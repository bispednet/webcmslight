<?php
declare(strict_types=1);

namespace App\Services\Contact;

final class PhpMailTransport
{
    public static function send(string $to, string $subject, string $text, array $headers): bool
    {
        // Preserve user-entered UTF-8, long lines and leading dots on SMTP transports.
        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $body = chunk_split(base64_encode(str_replace("\n", "\r\n", $normalized)), 76, "\r\n");
        $headers['Content-Transfer-Encoding'] = 'base64';
        $encoded = mb_encode_mimeheader($subject, 'UTF-8');
        // Keep the envelope aligned with the fixed shop From address on sendmail.
        // Never pass a request field or a customer's Reply-To to the command line.
        if (PHP_OS_FAMILY !== 'Windows' && str_contains((string)ini_get('sendmail_path'), 'sendmail')) {
            return mail($to, $encoded, $body, $headers, '-fnegozio@bisped.net');
        }
        return mail($to, $encoded, $body, $headers);
    }
}
