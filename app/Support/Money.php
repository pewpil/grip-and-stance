<?php

namespace App\Support;

/**
 * Money display helpers for integer-centavo values.
 *
 * Amounts stay as integer centavos in the domain; this class only converts
 * them to the peso display string used across the storefront.
 */
final class Money
{
    private function __construct() {}

    /**
     * Format integer centavos as a peso amount, e.g. 489000 => "PHP 4,890.00".
     */
    public static function format(int $cents): string
    {
        $pesos = intdiv($cents, 100);
        $centavos = $cents % 100;

        return sprintf('PHP %s.%02d', number_format($pesos), $centavos);
    }
}
