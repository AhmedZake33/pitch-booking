<?php

namespace App\Services;

use App\Models\Slot;
use InvalidArgumentException;

final class PriceCalculator
{
    /**
     * Total price of a set of slots, in minor units.
     *
     * @param  iterable<Slot|object{price_cents: int}>  $slots
     */
    public function totalFor(iterable $slots): int
    {
        $total = 0;
        $count = 0;

        foreach ($slots as $slot) {
            $price = (int) $slot->price_cents;

            if ($price < 0) {
                throw new InvalidArgumentException('A slot cannot have a negative price.');
            }

            $total += $price;
            $count++;
        }

        if ($count === 0) {
            throw new InvalidArgumentException('Cannot price an empty set of slots.');
        }

        return $total;
    }
}
