<?php

namespace App\Support;

/**
 * Wave 10 — "mark as read" / "mark all as read" (spec §1). The real
 * backend Notification has no read/unread field at all (confirmed by
 * reading notification/interface/schemas.py directly) — it is an
 * immutable delivery record, not a per-user inbox item. Rather than
 * fabricate a fake read-state that silently does nothing, this tracks
 * read notification IDs in the current Laravel session — real, working,
 * and honestly scoped: it reflects "read in this browser session," not a
 * cross-device/backend-synced read receipt. The Notification Center
 * discloses this distinction directly in its UI.
 */
final class NotificationReadTracker
{
    private const SESSION_KEY = 'georisk.read_notification_ids';

    /** @return list<string> */
    public function readIds(): array
    {
        return session(self::SESSION_KEY, []);
    }

    public function isRead(string $notificationId): bool
    {
        return in_array($notificationId, $this->readIds(), true);
    }

    public function markRead(string $notificationId): void
    {
        $ids = $this->readIds();
        if (! in_array($notificationId, $ids, true)) {
            $ids[] = $notificationId;
            session([self::SESSION_KEY => $ids]);
        }
    }

    /** @param  list<string>  $notificationIds */
    public function markAllRead(array $notificationIds): void
    {
        $ids = array_values(array_unique([...$this->readIds(), ...$notificationIds]));
        session([self::SESSION_KEY => $ids]);
    }

    /** @param  list<string>  $notificationIds  every id currently in view, to count against */
    public function unreadCount(array $notificationIds): int
    {
        $read = $this->readIds();

        return count(array_filter($notificationIds, fn (string $id) => ! in_array($id, $read, true)));
    }
}
