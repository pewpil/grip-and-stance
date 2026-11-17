<?php

namespace App\Http\Controllers;

use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    private const ALL_CATEGORY = 'all';

    private const SORT_FEATURED = 'featured';

    private const SORT_PRICE_ASC = 'price_asc';

    private const SORT_PRICE_DESC = 'price_desc';

    /**
     * Display the customer product listing.
     *
     * The view receives active products only. Price formatting is derived from
     * integer centavos; no money value is handled as a float.
     *
     * `listingMeta` reports the filtered product count and the number of
     * distinct categories represented by those products. Unfiltered, that is
     * "09 PRODUCTS / 04 CATEGORIES"; a filtered or empty result uses its own
     * product and category counts (for example "00 PRODUCTS / 00 CATEGORIES").
     * A single represented category is labelled "CATEGORY", as in
     * "04 PRODUCTS / 01 CATEGORY".
     */
    public function index(Request $request): View
    {
        $search = $this->normalizeSearch($request);
        $activeCategory = $this->normalizeCategory($request);
        $sort = $this->normalizeSort($request);

        $activeProducts = $this->activeProducts();
        $categories = $this->categoriesWithCounts($activeProducts);
        $products = $this->sortProducts(
            $this->filterProducts($activeProducts, $search, $activeCategory),
            $sort,
        )
            ->map(fn (array $product): array => $this->presentProduct($product))
            ->values();

        $resultCount = $products->count();
        $representedCategoryCount = $products->pluck('category')->unique()->count();
        $filterCounts = ['all' => $activeProducts->count()];

        foreach ($categories as $category) {
            $filterCounts[$category['name']] = $category['count'];
        }

        return view('shop.index', [
            'products' => $products,
            'categories' => $categories,
            'filterCounts' => $filterCounts,
            'resultCount' => $resultCount,
            'listingMeta' => sprintf(
                '%s PRODUCTS / %s %s',
                $this->padCount($resultCount),
                $this->padCount($representedCategoryCount),
                $representedCategoryCount === 1 ? 'CATEGORY' : 'CATEGORIES',
            ),
            'resultsMeta' => $search !== '' || $activeCategory !== self::ALL_CATEGORY
                ? 'SHOWING FILTERED'
                : 'SHOWING ALL',
            'search' => $search,
            'activeCategory' => $activeCategory,
            'sort' => $sort,
            'sortLabel' => $this->sortLabel($sort),
        ]);
    }

    /**
     * Display a single customer product.
     *
     * Inactive products are not reachable by direct link; they resolve as 404
     * just like an unknown slug. Related products are active products in the
     * same category, excluding the current one, limited to three in catalog
     * sort order. When none qualify, the view receives an empty collection and
     * omits the section.
     */
    public function show(string $slug): View
    {
        $catalog = collect(config('products.products', []));

        $product = $catalog->first(
            fn (array $product): bool => $product['slug'] === $slug && (bool) ($product['active'] ?? false),
        );

        if ($product === null) {
            abort(404);
        }

        $product = $this->presentProduct($product);

        $related = $catalog
            ->filter(fn (array $related): bool => (bool) ($related['active'] ?? false)
                && $related['category'] === $product['category']
                && $related['slug'] !== $product['slug'])
            ->sortBy('sort_order')
            ->take(3)
            ->map(fn (array $related): array => $this->presentProduct($related))
            ->values();

        return view('shop.show', [
            'product' => $product,
            'related' => $related,
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function activeProducts(): Collection
    {
        return collect(config('products.products', []))
            ->filter(fn (array $product): bool => (bool) ($product['active'] ?? false))
            ->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $activeProducts
     * @return Collection<int, array{name: string, count: int}>
     */
    private function categoriesWithCounts(Collection $activeProducts): Collection
    {
        return collect(config('products.categories', []))
            ->map(fn (string $name): array => [
                'name' => $name,
                'count' => $activeProducts->where('category', $name)->count(),
            ])
            ->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $products
     * @return Collection<int, array<string, mixed>>
     */
    private function filterProducts(Collection $products, string $search, string $activeCategory): Collection
    {
        if ($search !== '') {
            $needle = Str::lower($search);

            $products = $products->filter(
                fn (array $product): bool => Str::contains(Str::lower($product['name']), $needle),
            );
        }

        if ($activeCategory !== self::ALL_CATEGORY) {
            $products = $products->filter(
                fn (array $product): bool => $product['category'] === $activeCategory,
            );
        }

        return $products->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $products
     * @return Collection<int, array<string, mixed>>
     */
    private function sortProducts(Collection $products, string $sort): Collection
    {
        return match ($sort) {
            self::SORT_PRICE_ASC => $products->sortBy([
                ['price_cents', 'asc'],
                ['sort_order', 'asc'],
            ])->values(),
            self::SORT_PRICE_DESC => $products->sortBy([
                ['price_cents', 'desc'],
                ['sort_order', 'asc'],
            ])->values(),
            default => $products->sortBy('sort_order')->values(),
        };
    }

    /**
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>
     */
    private function presentProduct(array $product): array
    {
        $inStock = $product['active'] && $product['stock_quantity'] > 0;
        $formattedPrice = Money::format((int) $product['price_cents']);

        return [
            'slug' => $product['slug'],
            'sku' => $product['sku'] ?? null,
            'name' => $product['name'],
            'category' => $product['category'],
            'description' => $product['description'],
            'image' => $product['image'],
            'price_cents' => $product['price_cents'],
            'price' => $formattedPrice,
            'price_formatted' => $formattedPrice,
            'stock_quantity' => $product['stock_quantity'],
            'active' => $product['active'],
            'sort_order' => $product['sort_order'],
            'in_stock' => $inStock,
            'stock_label' => $inStock ? 'IN STOCK' : 'OUT OF STOCK',
            'stock_detail_label' => $inStock
                ? sprintf('IN STOCK / %d AVAILABLE', $product['stock_quantity'])
                : 'OUT OF STOCK',
        ];
    }

    private function normalizeSearch(Request $request): string
    {
        $search = $request->query('q');

        if (! is_string($search)) {
            return '';
        }

        return Str::limit(trim($search), 100, '');
    }

    private function normalizeCategory(Request $request): string
    {
        $category = $request->query('category');

        if (! is_string($category)) {
            return self::ALL_CATEGORY;
        }

        $category = trim($category);

        if ($category === '' || $category === self::ALL_CATEGORY) {
            return self::ALL_CATEGORY;
        }

        return in_array($category, config('products.categories', []), true)
            ? $category
            : self::ALL_CATEGORY;
    }

    private function normalizeSort(Request $request): string
    {
        $sort = $request->query('sort');

        return in_array($sort, [self::SORT_FEATURED, self::SORT_PRICE_ASC, self::SORT_PRICE_DESC], true)
            ? $sort
            : self::SORT_FEATURED;
    }

    private function sortLabel(string $sort): string
    {
        return $sort === self::SORT_PRICE_DESC
            ? 'SORT: PRICE HIGH → LOW'
            : 'SORT: PRICE LOW → HIGH';
    }

    private function padCount(int $count): string
    {
        return str_pad((string) $count, 2, '0', STR_PAD_LEFT);
    }
}
