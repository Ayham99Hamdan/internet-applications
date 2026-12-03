<?php

namespace App\Jobs;

use App\Models\Order;
use App\Mail\OrderConfirmationMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendOrderConfirmationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    public array $backoff = [10, 10, 10];

    public function __construct(
        public int $orderId,
        public ?string $correlationId = null
    ) {
        $this->onConnection('rabbitmq');
        $this->onQueue('orders');
    }

    public function handle(): void
    {
        if ($this->correlationId) {
            Log::withContext([
                'correlation_id' => $this->correlationId,
            ]);
        }

        Log::info('Order confirmation email job started', [
            'order_id' => $this->orderId,
        ]);

        try {
            $order = Order::with(['user', 'orderItems.product'])
                ->findOrFail($this->orderId);

            // Prevent duplicate email sending.
            if ($order->confirmation_email_sent_at !== null) {
                Log::info('Order confirmation email already sent', [
                    'order_id' => $this->orderId,
                ]);

                return;
            }

            Mail::to($order->user->email)
                ->send(new OrderConfirmationMail($order));

            // Mark email as sent only after successful sending.
            $order->update([
                'confirmation_email_sent_at' => now(),
            ]);

            Log::info('Order confirmation email job completed', [
                'order_id' => $this->orderId,
            ]);
        } finally {
            Log::withoutContext();
        }
    }
}
