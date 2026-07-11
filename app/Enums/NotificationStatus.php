<?php

namespace App\Enums;

use App\Contracts\HasStatusTone;

/**
 * Copied verbatim from georisk-platform's notification.value_objects.NotificationStatus.
 * This is a DELIVERY status (did the channel accept the message), never a
 * "read/unread" status — the backend has no read-tracking concept at all
 * (confirmed by reading notification/interface/schemas.py directly: no
 * is_read/read_at field exists anywhere on Notification).
 */
enum NotificationStatus: string implements HasStatusTone
{
    case Sent = 'SENT';
    case Failed = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::Sent => 'Sent',
            self::Failed => 'Failed',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Sent => 'green',
            self::Failed => 'red',
        };
    }
}
