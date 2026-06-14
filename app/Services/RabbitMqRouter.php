<?php

namespace App\Services;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

class RabbitMqRouter
{
    private $connection;
    private $channel;

    public function __construct()
    {
        // الاتصال بسيرفر الدوكر (بورت 5672)
        $this->connection = new AMQPStreamConnection('localhost', 5672, 'guest', 'guest');
        $this->channel = $this->connection->channel();
    }

    /**
     * إرسال الرسائل إلى الـ Topic Exchange بناءً على الـ Routing Key
     */
    public function publishToExchange(string $routingKey, array $payload)
    {
        // 1. تعريف الـ Main Topic Exchange
        $this->channel->exchange_declare('main_topic_exchange', 'topic', false, true, false);

        // 2. تجهيز الرسالة
        $msg = new AMQPMessage(
            json_encode($payload),
            ['delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT] // حفظ الرسالة حتى لو طفأ السيرفر
        );

        // 3. النشر (Publish)
        $this->channel->basic_publish($msg, 'main_topic_exchange', $routingKey);
        
        logger("[RabbitMQ Exchange] Message routed via: {$routingKey}");
    }

    /**
     * تشغيل الـ Consumer (المستمع) وإعداد الـ DLX صراحة كالمطلوب بالتاسك
     */
    public function consumeWithDLX()
    {
        $this->channel->exchange_declare('main_topic_exchange', 'topic', false, true, false);
        // أ. تعريف الـ Dead Letter Exchange (DLX) والـ Queue الخاصة به
        $this->channel->exchange_declare('my_dead_letter_exchange', 'direct', false, true, false);
        $this->channel->queue_declare('dead_letter_queue', false, true, false, false);
        // ربط طابور الموتى بالـ DLX عبر مفتاح خاص
        $this->channel->queue_bind('dead_letter_queue', 'my_dead_letter_exchange', 'rejected_key');

        // ب. تعريف الـ Queue الرئيسية وربطها بالـ DLX عبر الـ Arguments (معيار التقويم الرئيسي!)
        $arguments = new AMQPTable([
            'x-dead-letter-exchange' => 'my_dead_letter_exchange',
            'x-dead-letter-routing-key' => 'rejected_key'
        ]);
        
        $this->channel->queue_declare('main_orders_queue', false, true, false, false, false, $arguments);
        
        // ربط الـ Queue الرئيسية بالـ Exchange العام ليستقبل أي راوتينغ كيب يبدأ بـ order.
        $this->channel->queue_bind('main_orders_queue', 'main_topic_exchange', 'order.*');

        echo " [*] Waiting for logistics orders. To exit press CTRL+C\n";

        // ج. الـ Callback function لمعالجة الرسائل وإطلاق ACK / NACK
        $callback = function ($msg) {
            $data = json_decode($msg->body, true);
            echo " [x] Received payload: " . $msg->body . "\n";

            // فحص الشرط المطلوب بالتاسك: لو الرسالة تحتوي على كلمة corrupt (فاسدة)
            if (isset($data['payload']) && str_contains(strtolower($data['payload']), 'corrupt')) {
                echo " [RabbitMQ NACK] Message failed validation. Evicting to Dead-Letter Exchange!\n";
                
                // إرسال NACK مع جعل re_queue = false لكي ترحل فوراً إلى الـ DLX
                $msg->get('channel')->basic_nack($msg->get('delivery_tag'), false, false);
            } else {
                echo " [RabbitMQ ACK] Successfully processed message: " . $data['payload'] . "\n";
                // إرسال ACK لتأكيد النجاح وحذفها من الطابور الرئيسي
                $msg->get('channel')->basic_ack($msg->get('delivery_tag'));
            }
        };

        // تشغيل الاستماع وتعطيل الـ no_ack لتفعيل الـ Manual Acknowledgment
        $this->channel->basic_consume('main_orders_queue', '', false, false, false, false, $callback);

        while ($this->channel->is_consuming()) {
            $this->channel->wait();
        }
    }

    public function __destruct()
    {
        $this->channel->close();
        $this->connection->close();
    }
}