<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PresentsCart;
use Illuminate\Contracts\View\View;

class ConfirmationController extends Controller
{
    use PresentsCart;

    /**
     * Demo order lines matching the confirmation design.
     *
     * @var array<string, int>
     */
    private const DEMO_ORDER_LINES = [
        'grip-runner-01' => 1,
        'box-tee' => 2,
        '6-panel-cap' => 1,
    ];

    /**
     * Display the order confirmation page for the design's demo order.
     *
     * The demo order is built from the static catalog rather than the session
     * cart: after a real checkout the cart is emptied, so a confirmation must
     * snapshot its own lines and totals. Order submission will later replace
     * the demo order with a persisted one using the same view contract.
     */
    public function index(): View
    {
        return view('confirmation.index', [
            'order' => $this->demoOrder(),
        ]);
    }

    /**
     * Build the demo order with money kept in integer centavos.
     *
     * @return array<string, mixed>
     */
    private function demoOrder(): array
    {
        $items = $this->demoItems();
        $totalCents = collect($items)->sum('line_total_cents');

        return [
            'number' => 'GS-2026-0001',
            'status' => 'Pending',
            'customer' => [
                'name' => 'Juan Dela Cruz',
                'email' => 'juan@example.com',
                'phone' => '+63 917 000 0000',
                'address' => '123 Mabini St, Makati City',
            ],
            'payment' => [
                'method' => 'Cash on Delivery',
                'status_line' => 'Status: Pending',
                'placed_line' => 'Placed: November 12, 2026',
                'demo_line' => 'Demo copy — no email sent',
            ],
            'items' => $items,
            'total_cents' => $totalCents,
            'total' => $this->formatMoney($totalCents),
            'note' => 'DEMO COPY — NO EMAIL WAS SENT. KEEP YOUR ORDER NUMBER FOR THIS SAMPLE.',
        ];
    }

    /**
     * Snapshot the demo lines against the catalog.
     *
     * Catalog prices always win over any stored value, and unknown products
     * are dropped so a stale config entry cannot break the page.
     *
     * @return array<int, array<string, mixed>>
     */
    private function demoItems(): array
    {
        $catalog = collect(config('products.products', []))->keyBy('slug');

        return collect(self::DEMO_ORDER_LINES)
            ->map(function (int $quantity, string $slug) use ($catalog): ?array {
                $product = $catalog->get($slug);

                if (! is_array($product)) {
                    return null;
                }

                $priceCents = (int) $product['price_cents'];
                $lineTotalCents = $priceCents * $quantity;

                return [
                    'slug' => $slug,
                    'name' => $product['name'],
                    'image' => $product['image'] ?? null,
                    'price_cents' => $priceCents,
                    'price' => $this->formatMoney($priceCents),
                    'quantity' => $quantity,
                    'line_total_cents' => $lineTotalCents,
                    'line_total' => $this->formatMoney($lineTotalCents),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
