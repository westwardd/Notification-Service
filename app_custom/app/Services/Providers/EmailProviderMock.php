<?php

namespace App\Services\Providers;

class EmailProviderMock
{
    public function send(int $subscriberId, string $message): array
    {
        if ($subscriberId % 10 === 0) {
            return [
                'status' => 'discarded',
                'error' => 'invalid_email',
            ];
        }

        if ($subscriberId % 7 === 0) {
            throw new TemporaryProviderException('temporary_email_gateway_error');
        }

        return [
            'status' => 'delivered',
            'provider_message_id' => 'email-' . uniqid(),
        ];
    }
}
