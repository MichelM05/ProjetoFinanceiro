<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public static function values(): array
    {
        return [
            ['R$ 7,739.60', 773960], ['1.234,56', 123456], ['1234,5', 123450], ['12.50', 1250],
            ['1.234', 123400], ['R$ 0.99', 99], ['100', 10000], ['  29,11 ', 2911],
        ];
    }

    #[DataProvider('values')]
    public function test_parse(string $input, int $expected): void
    {
        $this->assertSame($expected, Money::parse($input));
    }

    public function test_format(): void
    {
        $this->assertSame('R$ 1.234,56', Money::format(123456));
        $this->assertSame('-R$ 0,05', Money::format(-5));
        $this->assertSame('8,50', Money::format(850, false));
    }

    public function test_split_gives_leftover_cents_to_first_parts(): void
    {
        $this->assertSame([2911, 2911, 2910, 2910], Money::split(11642, 4));
        $this->assertSame([713, 713, 712, 712], Money::split(2850, 4));
        $this->assertSame(11642, array_sum(Money::split(11642, 4)));
    }
}
