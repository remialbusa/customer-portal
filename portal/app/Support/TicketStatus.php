<?php

namespace App\Support;

final class TicketStatus
{
    public static function isCompleted(?string $status): bool
    {
        return in_array(strtolower(trim((string) $status)), ['complete', 'completed', 'resolved', 'closed', 'done'], true);
    }
}
