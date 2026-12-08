<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Concept 4: Event. "Order place ആയി" എന്ന announcement മാത്രം.
 * ShouldDispatchAfterCommit: transaction rollback ആയാൽ ഈ event പോകില്ല.
 */
class OrderPlaced implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order) {}
}
