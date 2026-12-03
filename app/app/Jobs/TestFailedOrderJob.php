<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;

class TestFailedOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    public array $backoff = [10, 10, 10];

    public function __construct()
    {
        $this->onConnection('rabbitmq');
        $this->onQueue('orders');
    }

    public function handle(): void
    {
        throw new RuntimeException('Testing RabbitMQ Dead Letter Queue');
    }
}
