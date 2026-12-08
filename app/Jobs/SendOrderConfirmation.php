<?php

namespace App\Jobs;

use App\Mail\OrderConfirmed;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Concept 5: Job + Queue.
 * - $tries / $backoff: fail ആയാൽ 10s, 60s, 300s കഴിഞ്ഞ് retry
 * - ShouldBeUnique: ഒരേ order-ന് രണ്ട് job queue-ൽ കയറില്ല
 * - failed(): എല്ലാ retry-ഉം തീർന്നാൽ വിളിക്കും
 */
class SendOrderConfirmation implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60, 300];

    public function __construct(public Order $order) {}

    public function uniqueId(): string
    {
        return (string) $this->order->id;
    }

    public function handle(): void
    {
        // Queue-ൽ നിന്ന് വരുമ്പോൾ model DB-യിൽ നിന്ന് വീണ്ടും എടുക്കും, relations ഇല്ലാതെ.
        // preventLazyLoading on ആയതിനാൽ ആദ്യം load ചെയ്യണം.
        $this->order->loadMissing(['user', 'items.product']);

        Mail::to($this->order->user)->send(new OrderConfirmed($this->order));
    }

    public function failed(Throwable $e): void
    {
        Log::error('Order confirmation email failed', ['order_id' => $this->order->id, 'error' => $e->getMessage()]);
    }
}
