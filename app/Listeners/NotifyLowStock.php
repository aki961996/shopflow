<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Listener 2: Queued listener (ShouldQueue). Job class ഉണ്ടാക്കാതെ തന്നെ background-ൽ ഓടും.
 * Exercise: Log-ന് പകരം admin-ന് Notification (mail/Slack) അയക്കുക.
 */
class NotifyLowStock implements ShouldQueue
{
    public const THRESHOLD = 5;

    public function handle(OrderPlaced $event): void
    {
        $event->order->loadMissing('items.product');

        foreach ($event->order->items as $item) {
            if ($item->product->stock <= self::THRESHOLD) {
                Log::warning('Low stock', ['product_id' => $item->product_id, 'stock' => $item->product->stock]);
            }
        }
    }
}
