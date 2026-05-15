<?php

namespace App\Services;

use App\Enums\NotificationPriority;
use RdKafka\Producer;

class NotificationProducer
{
    private ?Producer $producer = null;

    public function __construct()
    {
        if (env('KAFKA_DISABLED', false)) {
            return;
        }

        $conf = new \RdKafka\Conf();
        $this->producer = new Producer($conf);
        $this->producer->addBrokers(env('KAFKA_BROKERS', 'kafka:9092'));
    }

    public function publish(int $notificationId, string $priority): void
    {
        if (env('KAFKA_DISABLED', false)) {
            return;
        }

        $topicName = $priority === NotificationPriority::TRANSACTIONAL
            ? env('KAFKA_TOPIC_TRANSACTIONAL', 'notifications.transactional')
            : env('KAFKA_TOPIC_MARKETING', 'notifications.marketing');

        $topic = $this->producer->newTopic($topicName);
        $payload = json_encode([
            'notification_id' => $notificationId,
            'published_at' => now()->toIso8601String(),
        ]);

        $topic->produce(RD_KAFKA_PARTITION_UA, 0, $payload, (string) $notificationId);
        $this->producer->flush(10000);
    }
}
