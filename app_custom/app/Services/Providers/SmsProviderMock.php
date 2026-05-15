<?php

namespace App\Services\Providers;

class SmsProviderMock
{
    public function send(int $subscriberId, string $message): array
    {
        if ($subscriberId % 10 === 0) {
            return [
                'status' => 'discarded',
                'error' => 'invalid_phone',
            ];
        }

        if ($subscriberId % 7 === 0) {
            throw new TemporaryProviderException('temporary_sms_gateway_error');
        }

        return [
            'status' => 'delivered',
            'provider_message_id' => 'sms-' . uniqid(),
        ];
    }
}
