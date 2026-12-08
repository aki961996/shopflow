<?php

namespace App\Contracts;

use App\Exceptions\PaymentFailedException;

/**
 * Concept 1: Service Container.
 * Code ഈ interface-നെ മാത്രമേ അറിയൂ. ഏത് implementation വേണമെന്ന്
 * AppServiceProvider-ലെ binding തീരുമാനിക്കും.
 */
interface PaymentGateway
{
    /**
     * @return string transaction id
     *
     * @throws PaymentFailedException
     */
    public function charge(int $amountCents, string $token): string;
}
