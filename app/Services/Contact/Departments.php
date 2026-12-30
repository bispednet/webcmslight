<?php
declare(strict_types=1);

namespace App\Services\Contact;

final class Departments
{
    private const SERVICES = [
        'Telefonia' => 'tlc', 'Connettività' => 'tlc', 'Connettivita' => 'tlc',
        'Energia' => 'energia',
        'Preventivo prodotto' => 'it', 'Consulenza acquisto' => 'it',
        'Soluzioni aziendali' => 'it', 'Soluzioni business' => 'it',
        'AI Agent' => 'ai',
        'Assistenza tecnica' => 'assistenza', 'Teleassistenza' => 'assistenza',
        'Altro' => 'altro',
    ];

    private const LABELS = [
        'tlc' => 'Telefonia e fibra', 'energia' => 'Energia', 'it' => 'Informatica',
        'ai' => 'Software e AI', 'assistenza' => 'Assistenza', 'altro' => 'Negozio',
    ];

    public static function sector(string $service): string
    {
        return self::SERVICES[$service] ?? 'altro';
    }

    public static function label(string $sector): string
    {
        return self::LABELS[$sector] ?? self::LABELS['altro'];
    }

    /** @return array<string,string> Stable queue keys, never controlled by the request. */
    public static function staff(string $sector): array
    {
        $shop = (string)config('admin_emails.0', 'negozio@bisped.net');
        // The empty key also handles notifications queued before per-recipient delivery.
        $routes = ['' => $shop];
        if (!in_array($sector, ['tlc', 'energia'], true)) return $routes;

        $groups = config('contact.recipients');
        $path = BASE_PATH . '/.env.departments.php';
        if ($groups === null && is_file($path)) $groups = require $path;
        foreach ($groups[$sector] ?? [] as $address) {
            $address = strtolower(trim($address));
            if (!filter_var($address, FILTER_VALIDATE_EMAIL)
                || (config('app.env') === 'production' && !str_ends_with($address, '@bisped.net'))) {
                throw new \RuntimeException('Invalid department configuration.');
            }
            if ($address !== strtolower($shop)) {
                $routes[hash('sha256', $address)] = $address;
            }
        }
        return $routes;
    }

    // Filter and paginate the CMS queue using the same fixed map as the mail worker.
    public static function appointmentSql(\PDO $db): string
    {
        $sql = 'CASE service_type';
        foreach (self::SERVICES as $type => $sector) {
            $sql .= ' WHEN ' . $db->quote($type) . ' THEN ' . $db->quote($sector);
        }
        return $sql . " ELSE 'altro' END";
    }
}
