<?php

namespace Tests\Unit;

use App\Exceptions\PosError;
use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_format(): void
    {
        $this->assertSame('₹120.50', Money::format(12050));
        $this->assertSame('₹12,34,567.05', Money::format(123456705));
        $this->assertSame('₹1,000.00', Money::format(100000));
        $this->assertSame('-₹0.38', Money::format(-38));
    }

    public function test_read(): void
    {
        $this->assertSame(12050, Money::toPaise('120.5'));
        $this->assertSame(5, Money::toPaise('0.05'));
        $this->assertSame(123400, Money::toPaise('₹1,234'));
        foreach (['', '-5', 'abc', '1.234'] as $bad) {
            try {
                Money::toPaise($bad);
                $this->fail("Accepted: {$bad}");
            } catch (PosError) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
