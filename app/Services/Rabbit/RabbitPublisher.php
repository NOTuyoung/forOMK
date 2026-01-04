<?php

namespace App\Services\Rabbit;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class RabbitPublisher
{
    public function publish(string $routingKey, array $message): void
    {
        $exchange = config('rabbit.exchange');
        $exchangeType = config('rabbit.exchange_type');

        $conn = new AMQPStreamConnection(
            config('rabbit.host'),
            config('rabbit.port'),
            config('rabbit.user'),
            config('rabbit.pass'),
            config('rabbit.vhost')
        );

        $ch = $conn->channel();

        // durable exchange
        $ch->exchange_declare($exchange, $exchangeType, false, true, false);

        $body = json_encode($message, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $msg = new AMQPMessage($body, [
            'content_type' => 'application/json',
            'delivery_mode' => 2, // persistent
        ]);

        $ch->basic_publish($msg, $exchange, $routingKey);

        $ch->close();
        $conn->close();
    }
}
