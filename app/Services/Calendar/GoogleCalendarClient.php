<?php
declare(strict_types=1);

namespace App\Services\Calendar;

final class GoogleCalendarClient implements CalendarGateway
{
    public function __construct(private array $config)
    {
    }

    public static function configuredClient(): self
    {
        $token = trim((string)config('calendar.google_refresh_token', ''));
        if ($token === '' && config('app.env') === 'production') {
            $token = (new CalendarConnection())->refreshToken();
        }
        return new self([
            'enabled' => config('calendar.enabled', true),
            'client_id' => config('google.client_id', ''),
            'client_secret' => config('google.client_secret', ''),
            'refresh_token' => $token,
            'calendar_id' => config('calendar.calendar_id', 'primary'),
            'timezone' => config('calendar.timezone', 'Europe/Rome'),
            'meet_enabled' => config('calendar.meet_enabled', true),
        ]);
    }

    public static function checkPrimaryAccess(string $token): void
    {
        // Verify Calendar API access without requesting any event fields.
        $result = (new self([]))->jsonRequest('GET',
            'https://www.googleapis.com/calendar/v3/calendars/primary/events?maxResults=1&fields=kind', [], $token);
        if (($result['kind'] ?? '') !== 'calendar#events') {
            throw new \RuntimeException('Calendario principale non disponibile.');
        }
    }

    public function isConfigured(): bool
    {
        return ($this->config['enabled'] ?? true) && !empty($this->config['client_id'])
            && !empty($this->config['client_secret'])
            && !empty($this->config['refresh_token']);
    }

    /**
     * @param array{id?:string,summary:string,description:string,start:string,end:string,attendee_email:string,location:string,meeting_type:string} $event
     */
    public function createEvent(array $event): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('Google Calendar non configurato: manca il refresh token.');
        }

        $token = $this->accessToken();
        $calendarId = rawurlencode((string)($this->config['calendar_id'] ?? 'primary'));
        $payload = [
            'summary' => $event['summary'],
            'description' => $event['description'],
            'location' => $event['location'],
            'start' => [
                'dateTime' => $event['start'],
                'timeZone' => $this->config['timezone'] ?? 'Europe/Rome',
            ],
            'end' => [
                'dateTime' => $event['end'],
                'timeZone' => $this->config['timezone'] ?? 'Europe/Rome',
            ],
            'attendees' => [
                ['email' => $event['attendee_email']],
            ],
        ];

        if (isset($event['id'])) {
            $payload['id'] = $event['id'];
        }

        if (($event['meeting_type'] ?? '') === 'meet' && !empty($this->config['meet_enabled'])) {
            $payload['conferenceData'] = [
                'createRequest' => [
                    'requestId' => $event['id'] ?? bin2hex(random_bytes(12)),
                    'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
                ],
            ];
        }

        $url = "https://www.googleapis.com/calendar/v3/calendars/{$calendarId}/events?conferenceDataVersion=1&sendUpdates=all";
        try {
            $created = $this->jsonRequest('POST', $url, $payload, $token);
        } catch (\RuntimeException $error) {
            if ($error->getCode() !== 409 || empty($event['id'])) {
                throw $error;
            }
            // A previous attempt may have completed before the response reached the worker.
            $created = $this->jsonRequest('GET', $this->eventUrl($event['id']), [], $token);
        }

        // Conference generation is asynchronous. Retry with the same event/request IDs
        // until Google supplies the actual video URL, even after a successful insert.
        if (isset($payload['conferenceData'])) {
            $link = $created['hangoutLink'] ?? null;
            if (!$link) {
                foreach ($created['conferenceData']['entryPoints'] ?? [] as $point) {
                    if (($point['entryPointType'] ?? '') === 'video') {
                        $link = $point['uri'] ?? null;
                        break;
                    }
                }
            }
            if (!is_string($link) || !str_starts_with($link, 'https://meet.google.com/')
                || !filter_var($link, FILTER_VALIDATE_URL)) {
                throw new \RuntimeException('Calendar conference link unavailable.');
            }
            $created['hangoutLink'] = $link;
        }

        return $created;
    }

    private function eventUrl(string $id): string
    {
        $calendar = rawurlencode((string)($this->config['calendar_id'] ?? 'primary'));
        return "https://www.googleapis.com/calendar/v3/calendars/{$calendar}/events/" . rawurlencode($id);
    }

    public function deleteEvent(string $id): void
    {
        if (!$this->isConfigured() || $id === '') {
            throw new \RuntimeException('Calendar unavailable.');
        }
        try {
            $this->jsonRequest('DELETE', $this->eventUrl($id) . '?sendUpdates=all', [], $this->accessToken());
        } catch (\RuntimeException $e) {
            if (!in_array($e->getCode(), [404, 410], true)) {
                throw $e;
            }
        }
    }

    private function accessToken(): string
    {
        $payload = [
            'client_id' => $this->config['client_id'],
            'client_secret' => $this->config['client_secret'],
            'refresh_token' => $this->config['refresh_token'],
            'grant_type' => 'refresh_token',
        ];

        $response = $this->formRequest('https://oauth2.googleapis.com/token', $payload);
        if (!is_string($response['access_token'] ?? null) || trim($response['access_token']) === '') {
            throw new \RuntimeException('Impossibile ottenere access token Google Calendar.');
        }

        return (string)$response['access_token'];
    }

    private function formRequest(string $url, array $payload): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_TIMEOUT => 20,
        ]);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        $decoded = $raw ? json_decode((string)$raw, true) : null;
        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            throw new \RuntimeException('Errore API Google OAuth.');
        }

        return $decoded;
    }

    private function jsonRequest(string $method, string $url, array $payload, string $token): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT => 20,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
        }
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($method === 'DELETE' && $status === 204) {
            return [];
        }
        $decoded = $raw ? json_decode((string)$raw, true) : null;
        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            throw new \RuntimeException('Errore API Google Calendar.', $status);
        }

        return $decoded;
    }
}
