<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Jobs\SendOrderConfirmation;

/**
 * Listener 1: email ജോലി queue-ലേക്ക് തള്ളുന്നു. Listener വേഗം തീരും.
 */
class QueueOrderConfirmation
{
    public function handle(OrderPlaced $event): void
    {
        SendOrderConfirmation::dispatch($event->order);
    }
}
