<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * Concept 6: Policy. Order model-ന് auto-discover ചെയ്യും (Order -> OrderPolicy).
 */
class OrderPolicy
{
    /**
     * Admin bypass. പക്ഷേ 'cancel'-ന് bypass ഇല്ല: അല്ലെങ്കിൽ admin ഒരേ order
     * രണ്ട് തവണ cancel ചെയ്ത് stock രണ്ട് തവണ തിരികെ കൂടും. Business rule
     * (status === paid) admin-നും ബാധകമാണ്.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->is_admin && $ability !== 'cancel') {
            return true;
        }

        return null; // null = താഴെയുള്ള method തീരുമാനിക്കും
    }

    public function viewAny(User $user): bool
    {
        return true; // എല്ലാവർക്കും list കാണാം; repository സ്വന്തം orders മാത്രം തരും
    }

    public function view(User $user, Order $order): bool
    {
        return $user->id === $order->user_id;   // IDOR തടയുന്നു
    }

    public function cancel(User $user, Order $order): bool
    {
        $ownerOrAdmin = $user->is_admin || $user->id === $order->user_id;

        return $ownerOrAdmin && $order->status === Order::STATUS_PAID;
    }
}
