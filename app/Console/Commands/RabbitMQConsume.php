<?php

namespace App\Console\Commands;

use App\Services\RabbitMqRouter;
use Illuminate\Console\Command;

class RabbitMQConsume extends Command
{
    protected $signature = 'rabbitmq:consume';
    protected $description = 'Start RabbitMQ Consumer with DLX monitoring';

    public function handle(RabbitMqRouter $rabbitRouter)
    {
        $rabbitRouter->consumeWithDLX();
    }
}