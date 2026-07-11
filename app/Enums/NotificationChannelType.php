<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's notification.value_objects.NotificationChannelType.
 * IN_APP is a genuinely real channel (persistence of the Notification row
 * IS its delivery — confirmed in api/app.py's own wiring comment). EMAIL
 * is real SMTP (SmtpEmailNotificationChannel) — honestly fails immediately
 * when SMTP_HOST is unconfigured, which is the case in this environment.
 * SMS is a deliberate, permanent stub (UnconfiguredSmsNotificationChannel)
 * — never fabricated as working.
 */
enum NotificationChannelType: string
{
    case Email = 'EMAIL';
    case Sms = 'SMS';
    case InApp = 'IN_APP';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::Sms => 'SMS',
            self::InApp => 'In-App',
        };
    }
}
