<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentFailedException;

/**
 * Real gateway-യുടെ placeholder. Stripe SDK (composer require stripe/stripe-php)
 * ഇട്ടിട്ട് charge() ഉള്ളിൽ API call എഴുതുക. Secret key .env-ൽ മാത്രം.
 */
class StripeGateway implements PaymentGateway
{
    public function __construct(private ?string $secret) {}

    public function charge(int $amountCents, string $token): string
    {
        if (! $this->secret) {
            throw new PaymentFailedException('Stripe secret not configured.');
        }

        // TODO: \Stripe\PaymentIntent::create([...]) ഉപയോഗിക്കുക
        throw new PaymentFailedException('StripeGateway is a stub. Implement the API call.');
    }
}
