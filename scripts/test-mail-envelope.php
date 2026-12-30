<?php
declare(strict_types=1);

namespace App\Services\Contact;

if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/app/Services/Contact/PhpMailTransport.php';

// Model the Linux delivery branch without invoking a mailer or reading site config.
const PHP_OS_FAMILY = 'Linux';
function ini_get(string $name): string
{
    if ($name !== 'sendmail_path') throw new \LogicException('unexpected option');
    return '/usr/sbin/sendmail -t -i';
}
function mail(string $to, string $subject, string $body, array $headers, string $params): bool
{
    return $params === '-fnegozio@bisped.net' && $headers['Reply-To'] === 'user@example.invalid'
        && $headers['Content-Transfer-Encoding'] === 'base64'
        && base64_decode($body, true) === "Riga è\r\n.\r\nProva";
}
if (!PhpMailTransport::send('test@example.invalid', 'Prova', "Riga è\n.\nProva", ['Reply-To'=>'user@example.invalid'])) {
    throw new \RuntimeException('Controllo mittente fallito');
}
echo "PASS SMTP sendmail, mittente fisso e risposta separata\n";
