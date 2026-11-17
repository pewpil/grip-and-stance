<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Collection;

/**
 * Shared session-cart reading and presentation for the cart and checkout pages.
 *
 * Session lines are only trusted after normalization; catalog prices, stock and
 * activity always come from configuration. Money is handled as integer centavos
 * so totals never pass through a float.
 */
trait PresentsCart
{
    private const CART_SESSION_KEY = 'cart';

    /**
     * Join session lines to the active catalog and decorate them for the view.
     *
     * Inactive and unknown products are dropped, so a cart holding only those
     * lines presents as empty.
     *
     * @param  array<string, int>  $cart
     * @return Collection<int, array<string, mixed>>
     */
    private function presentCart(array $cart): Collection
    {
        $catalog = collect(config('products.products', []))->keyBy('slug');

        return collect($cart)
            ->map(function (int $quantity, string $slug) use ($catalog): ?array {
                $product = $catalog->get($slug);

                if (! is_array($product) || ! (bool) ($product['active'] ?? false)) {
                    return null;
                }

                return $this->presentItem($product, $quantity);
            })
            ->filter()
            ->values();
    }

    /**
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>
     */
    private function presentItem(array $product, int $quantity): array
    {
        $priceCents = (int) $product['price_cents'];
        $lineTotalCents = $priceCents * $quantity;

        return [
            'slug' => $product['slug'],
            'name' => $product['name'],
            'category' => $product['category'],
            'price_cents' => $priceCents,
            'price' => $this->formatMoney($priceCents),
            'price_formatted' => $this->formatMoney($priceCents),
            'stock' => (int) $product['stock_quantity'],
            'in_stock' => (int) $product['stock_quantity'] > 0,
            'image' => $product['image'] ?? null,
            'quantity' => $quantity,
            'line_total_cents' => $lineTotalCents,
            'line_total' => $this->formatMoney($lineTotalCents),
            'line_total_formatted' => $this->formatMoney($lineTotalCents),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findActiveProduct(string $slug): ?array
    {
        return collect(config('products.products', []))
            ->first(
                fn (array $product): bool => $product['slug'] === $slug && (bool) ($product['active'] ?? false),
            );
    }

    /**
     * @return array<string, int>
     */
    private function normalizeCart(mixed $cart): array
    {
        if (! is_array($cart)) {
            return [];
        }

        $normalized = [];

        foreach ($cart as $slug => $quantity) {
            if (! is_string($slug) || ! is_int($quantity) || $quantity < 1) {
                continue;
            }

            $normalized[$slug] = $quantity;
        }

        return $normalized;
    }

    private function formatMoney(int $cents): string
    {
        $pesos = intdiv($cents, 100);
        $centavos = $cents % 100;

        return sprintf('PHP %s.%02d', number_format($pesos), $centavos);
    }
}
