<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    #[DataProvider('centavoAmounts')]
    public function test_format_renders_integer_centavos_as_pesos(int $cents, string $expected): void
    {
        $this->assertSame($expected, Money::format($cents));
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function centavoAmounts(): array
    {
        return [
            'featured price' => [489000, 'PHP 4,890.00'],
            'zero centavos' => [395000, 'PHP 3,950.00'],
            'sub-peso centavos' => [5, 'PHP 0.05'],
            'mixed centavos' => [149055, 'PHP 1,490.55'],
            'zero' => [0, 'PHP 0.00'],
            'millions' => [123456789, 'PHP 1,234,567.89'],
        ];
    }
}
