<?php

namespace App\Enums;

class NotificationPriority
{
    public const TRANSACTIONAL = 'transactional';
    public const MARKETING = 'marketing';

    public static function values(): array
    {
        return [
            self::TRANSACTIONAL,
            self::MARKETING,
        ];
    }
}
