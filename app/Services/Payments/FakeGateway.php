<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentFailedException;

/**
 * Local dev-നും tests-നും. "tok_fail" എന്ന token കൊടുത്താൽ fail ആകും,
 * അങ്ങനെ failure path-ഉം test ചെയ്യാം.
 */
class FakeGateway implements PaymentGateway
{
    /** @var array<int, int> */
    public array $charges = [];

    public function charge(int $amountCents, string $token): string
    {
        if ($token === 'tok_fail') {
            throw new PaymentFailedException('Card declined.');
        }

        $this->charges[] = $amountCents;

        return 'fake_txn_'.count($this->charges);
    }
}
