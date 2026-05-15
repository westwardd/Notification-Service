<?php

namespace App\Enums;

class NotificationStatusEnum
{
    public const QUEUED = 'queued';
    public const SENT = 'sent';
    public const DELIVERED = 'delivered';
    public const DISCARDED = 'discarded';

    public static function values(): array
    {
        return [
            self::QUEUED,
            self::SENT,
            self::DELIVERED,
            self::DISCARDED,
        ];
    }
}
