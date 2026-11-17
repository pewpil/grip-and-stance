<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Admin product management screens.
 *
 * The catalog in `config('products.products')` is authoritative; the design
 * mockup contains stale prices and stock figures. Every catalog product is
 * listed, including inactive records, in `sort_order`. Money stays in integer
 * centavos and is formatted only for display.
 *
 * Filters are normalized from the query string. `q` is a trimmed,
 * case-insensitive product-name search. `category` matches the catalog category
 * exactly; an empty, missing or unknown value falls back to `all`. `status`
 * accepts `all`, `active` or `inactive`; `active` includes zero-stock products,
 * and an unknown value falls back to `all`. An unmatched search term yields an
 * empty result.
 *
 * `index` view data shape:
 *
 * - `products`: filtered list of `{slug: string, name: string, category: string,
 *   price: string, price_cents: int, stock_quantity: int, status_label: string,
 *   actions_label: string, secondary_action: string, is_active: bool}` in
 *   `sort_order`. `secondary_action` is `DEACTIVATE` for an active product with
 *   zero stock and `DELETE` otherwise, so views never parse `actions_label`.
 * - `productCount`: int, the filtered row count.
 * - `footerMeta`: `"10 PRODUCTS  /  SHOWING ALL"` when unfiltered, otherwise
 *   `"N PRODUCTS  /  SHOWING FILTERED"` (double spaces around the slash).
 * - `filterCounts`: `array<string, int>` keying `all` and each catalog category
 *   to its catalog product count, including inactive records. These totals
 *   ignore the active filters.
 * - `categories`: list of `{label: string, value: string}` starting with
 *   `All` / `all`, followed by the catalog categories.
 * - `statusOptions`: list of `{label: string, value: string}` for All, Active
 *   and Inactive.
 * - `search`, `activeCategory`, `activeStatus`: normalized filter values.
 * - `mobileSortLabel`: the mobile sort chip label, `SORT: / NEWEST →`.
 *   Presentation only; the listing order stays `sort_order`.
 * - `pageTitle`, `meta`, `activeNav`: admin chrome values.
 */
class AdminProductController extends Controller
{
    private const ALL = 'all';

    private const STATUS_ACTIVE = 'active';

    private const STATUS_INACTIVE = 'inactive';

    private const STATUSES = [self::ALL, self::STATUS_ACTIVE, self::STATUS_INACTIVE];

    /**
     * Show the filterable admin product table.
     */
    public function index(Request $request): View
    {
        $search = $this->normalizeSearch($request);
        $activeCategory = $this->normalizeCategory($request);
        $activeStatus = $this->normalizeStatus($request);

        $catalog = $this->catalog();

        $products = $this->filterProducts(
            $catalog,
            $search,
            $activeCategory,
            $activeStatus,
        )
            ->map(fn (array $product): array => $this->presentProduct($product))
            ->values();

        $isFiltered = $search !== ''
            || $activeCategory !== self::ALL
            || $activeStatus !== self::ALL;

        return view('admin.products.index', [
            'products' => $products,
            'productCount' => $products->count(),
            'footerMeta' => sprintf(
                '%d PRODUCTS  /  %s',
                $products->count(),
                $isFiltered ? 'SHOWING FILTERED' : 'SHOWING ALL',
            ),
            'filterCounts' => $this->filterCounts($catalog),
            'categories' => $this->categoryOptions(),
            'statusOptions' => $this->statusOptions(),
            'search' => $search,
            'activeCategory' => $activeCategory,
            'activeStatus' => $activeStatus,
            'mobileSortLabel' => 'SORT: / NEWEST →',
            'pageTitle' => 'Products',
            'meta' => 'ADMIN / MANILA',
            'activeNav' => 'products',
        ]);
    }

    /**
     * Show the blank Add Product form.
     *
     * Persistence is a later wiring pass: there is no store or update route
     * yet, so this form is presentation only and submits nowhere for now.
     *
     * View data shape:
     *
     * - `categories`: list of the four catalog category names.
     * - `statusOptions`: `ACTIVE` and `INACTIVE`.
     * - `pageTitle`, `meta`, `activeNav`: admin chrome values.
     */
    public function create(): View
    {
        return view('admin.products.form', [
            'categories' => config('products.categories', []),
            'statusOptions' => ['ACTIVE', 'INACTIVE'],
            'pageTitle' => 'Add Product',
            'meta' => 'ADMIN / MANILA',
            'activeNav' => 'products',
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function catalog(): Collection
    {
        return collect(config('products.products', []))
            ->sortBy('sort_order')
            ->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $products
     * @return Collection<int, array<string, mixed>>
     */
    private function filterProducts(
        Collection $products,
        string $search,
        string $activeCategory,
        string $activeStatus,
    ): Collection {
        if ($search !== '') {
            $needle = Str::lower($search);

            $products = $products->filter(
                fn (array $product): bool => Str::contains(Str::lower($product['name']), $needle),
            );
        }

        if ($activeCategory !== self::ALL) {
            $products = $products->filter(
                fn (array $product): bool => $product['category'] === $activeCategory,
            );
        }

        if ($activeStatus !== self::ALL) {
            $expectedActive = $activeStatus === self::STATUS_ACTIVE;

            $products = $products->filter(
                fn (array $product): bool => (bool) ($product['active'] ?? false) === $expectedActive,
            );
        }

        return $products->values();
    }

    /**
     * @param  array<string, mixed>  $product
     * @return array{slug: string, name: string, category: string, price: string, price_cents: int, stock_quantity: int, status_label: string, actions_label: string, secondary_action: string, is_active: bool}
     */
    private function presentProduct(array $product): array
    {
        $isActive = (bool) ($product['active'] ?? false);
        $stockQuantity = (int) $product['stock_quantity'];
        $isActiveOutOfStock = $isActive && $stockQuantity === 0;

        return [
            'slug' => $product['slug'],
            'name' => $product['name'],
            'category' => $product['category'],
            'price' => $this->formatMoney((int) $product['price_cents']),
            'price_cents' => (int) $product['price_cents'],
            'stock_quantity' => $stockQuantity,
            'status_label' => match (true) {
                ! $isActive => 'Inactive',
                $isActiveOutOfStock => 'Active / Out of Stock',
                default => 'Active',
            },
            'actions_label' => $isActiveOutOfStock ? 'EDIT / DEACTIVATE' : 'EDIT / DELETE',
            'secondary_action' => $isActiveOutOfStock ? 'DEACTIVATE' : 'DELETE',
            'is_active' => $isActive,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $products
     * @return array<string, int>
     */
    private function filterCounts(Collection $products): array
    {
        $counts = [self::ALL => $products->count()];

        foreach (config('products.categories', []) as $category) {
            $counts[$category] = $products
                ->filter(fn (array $product): bool => $product['category'] === $category)
                ->count();
        }

        return $counts;
    }

    /**
     * @return Collection<int, array{label: string, value: string}>
     */
    private function categoryOptions(): Collection
    {
        return collect(config('products.categories', []))
            ->map(fn (string $category): array => [
                'label' => $category,
                'value' => $category,
            ])
            ->prepend(['label' => 'All', 'value' => self::ALL])
            ->values();
    }

    /**
     * @return Collection<int, array{label: string, value: string}>
     */
    private function statusOptions(): Collection
    {
        return collect(self::STATUSES)
            ->map(fn (string $status): array => [
                'label' => Str::ucfirst($status),
                'value' => $status,
            ])
            ->values();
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
            return self::ALL;
        }

        $category = trim($category);

        if ($category === '' || $category === self::ALL) {
            return self::ALL;
        }

        return in_array($category, config('products.categories', []), true)
            ? $category
            : self::ALL;
    }

    private function normalizeStatus(Request $request): string
    {
        $status = $request->query('status');

        return in_array($status, self::STATUSES, true) ? $status : self::ALL;
    }

    private function formatMoney(int $cents): string
    {
        $pesos = intdiv($cents, 100);
        $centavos = $cents % 100;

        return sprintf('PHP %s.%02d', number_format($pesos), $centavos);
    }
}
