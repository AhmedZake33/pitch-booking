<?php

namespace App\Services\Paymob;

/** What the Intention API gives back: what the browser needs to open the checkout. */
final class PaymobIntention
{
    public function __construct(
        public readonly string $clientSecret,
        public readonly string $orderId,
        public readonly string $intentionId,
    ) {}
}
