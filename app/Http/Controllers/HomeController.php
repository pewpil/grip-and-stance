<?php

namespace App\Http\Controllers;

use App\Support\Money;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Slugs for the products featured in the 375px mobile home grid.
     *
     * The order is editorial and must match the mobile design.
     *
     * @var list<string>
     */
    private const MOBILE_FEATURED_SLUGS = [
        'grip-runner-01',
        'stance-low',
        'box-tee',
        '6-panel-cap',
    ];

    /**
     * Display the public landing page.
     *
     * Featured products are resolved from the static catalog by slug, in
     * editorial order, and only active products are exposed. Prices stay in
     * integer centavos until they are formatted for display.
     */
    public function index(): View
    {
        $catalog = collect(config('products.products', []))->keyBy('slug');

        $mobileFeatured = collect(self::MOBILE_FEATURED_SLUGS)
            ->map(fn (string $slug): mixed => $catalog->get($slug))
            ->filter(fn (mixed $product): bool => is_array($product) && (bool) ($product['active'] ?? false))
            ->map(fn (array $product): array => $this->presentMobileFeaturedProduct($product))
            ->values();

        return view('app', [
            'mobileFeatured' => $mobileFeatured,
        ]);
    }

    /**
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>
     */
    private function presentMobileFeaturedProduct(array $product): array
    {
        $priceCents = (int) $product['price_cents'];
        $stockQuantity = (int) $product['stock_quantity'];
        $inStock = (bool) $product['active'] && $stockQuantity > 0;
        $formattedPrice = Money::format($priceCents);

        return [
            'slug' => $product['slug'],
            'name' => $product['name'],
            'category' => $product['category'],
            'image' => $product['image'] ?? null,
            'price_cents' => $priceCents,
            'price' => $formattedPrice,
            'price_formatted' => $formattedPrice,
            'stock_quantity' => $stockQuantity,
            'in_stock' => $inStock,
            'stock_label' => $inStock ? 'IN STOCK' : 'OUT OF STOCK',
        ];
    }
}
