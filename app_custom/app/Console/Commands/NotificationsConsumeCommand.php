<?php

namespace App\Console\Commands;

use App\Services\NotificationDispatcher;
use Illuminate\Console\Command;

class NotificationsConsumeCommand extends Command
{
    protected $signature = 'notifications:consume';
    protected $description = 'Consume notification messages from Kafka with priority handling';

    public function handle(NotificationDispatcher $dispatcher): int
    {
        $conf = new \RdKafka\Conf();
        $conf->set('group.id', env('KAFKA_CONSUMER_GROUP', 'notifications-service'));
        $conf->set('metadata.broker.list', env('KAFKA_BROKERS', 'kafka:9092'));
        $conf->set('enable.auto.commit', 'true');
        $conf->set('auto.offset.reset', 'earliest');

        $consumer = new \RdKafka\KafkaConsumer($conf);

        $transactionalTopic = env('KAFKA_TOPIC_TRANSACTIONAL', 'notifications.transactional');
        $marketingTopic = env('KAFKA_TOPIC_MARKETING', 'notifications.marketing');

        $consumer->subscribe([$transactionalTopic, $marketingTopic]);

        $this->info('Kafka consumer started');

        while (true) {
            $message = $consumer->consume(250);

            switch ($message->err) {
                case RD_KAFKA_RESP_ERR_NO_ERROR:
                    $payload = json_decode($message->payload, true);
                    if (isset($payload['notification_id'])) {
                        $dispatcher->handle((int) $payload['notification_id']);
                    }
                    break;
                case RD_KAFKA_RESP_ERR__PARTITION_EOF:
                case RD_KAFKA_RESP_ERR__TIMED_OUT:
                    break;
                default:
                    $this->error($message->errstr());
                    break;
            }

            // Favor transactional messages by doing a quick extra poll.
            $priorityPeek = $consumer->consume(50);
            if ($priorityPeek->err === RD_KAFKA_RESP_ERR_NO_ERROR) {
                $payload = json_decode($priorityPeek->payload, true);
                if (isset($payload['notification_id'])) {
                    $dispatcher->handle((int) $payload['notification_id']);
                }
            }
        }

        return Command::SUCCESS;
    }
}
