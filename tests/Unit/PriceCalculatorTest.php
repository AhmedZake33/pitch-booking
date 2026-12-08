<?php

namespace Tests\Unit;

use App\Services\PriceCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PriceCalculatorTest extends TestCase
{
    public function test_it_adds_up_slot_prices(): void
    {
        $total = (new PriceCalculator)->totalFor([
            (object) ['price_cents' => 30000],
            (object) ['price_cents' => 35000],
            (object) ['price_cents' => 27550],
        ]);

        $this->assertSame(92550, $total);
    }

    public function test_it_refuses_an_empty_set(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new PriceCalculator)->totalFor([]);
    }

    public function test_it_refuses_a_negative_price(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new PriceCalculator)->totalFor([(object) ['price_cents' => -1]]);
    }

    public function test_it_keeps_prices_in_integer_minor_units(): void
    {
        $total = (new PriceCalculator)->totalFor([
            (object) ['price_cents' => 10000],
            (object) ['price_cents' => 10000],
            (object) ['price_cents' => 10000],
        ]);

        $this->assertIsInt($total);
        $this->assertSame(30000, $total);
    }
}
