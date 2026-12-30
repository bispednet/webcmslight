<?php
declare(strict_types=1);

namespace App\Services\Calendar;

interface CalendarGateway
{
    public function isConfigured(): bool;
    public function createEvent(array $event): array;
    public function deleteEvent(string $id): void;
}
