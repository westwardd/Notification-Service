<?php

namespace App\Enums;

class NotificationChannel
{
    public const SMS = 'sms';
    public const EMAIL = 'email';

    public static function values(): array
    {
        return [
            self::SMS,
            self::EMAIL,
        ];
    }
}
