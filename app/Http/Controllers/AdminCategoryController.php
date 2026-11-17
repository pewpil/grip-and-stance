<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Admin category management screen.
 *
 * Categories come from the ordered catalog in `config('products.categories')`.
 * `product_count` counts every catalog product assigned to the category,
 * including inactive products, so the admin sees the true assignment total.
 *
 * Category writes are a later wiring pass: no store, update or delete route
 * exists yet, so the add-category form on this page is presentation only.
 *
 * View data shape:
 *
 * - `categories`: list of `{name: string, slug: string, product_count: int}` in
 *   catalog order. `slug` is the URL-safe form of the category name.
 * - `pageTitle`, `meta`, `activeNav`: admin chrome values.
 */
class AdminCategoryController extends Controller
{
    /**
     * Show the admin category list.
     */
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => $this->categories(),
            'pageTitle' => 'Categories',
            'meta' => 'ADMIN / MANILA',
            'activeNav' => 'categories',
        ]);
    }

    /**
     * @return Collection<int, array{name: string, slug: string, product_count: int}>
     */
    private function categories(): Collection
    {
        $products = collect(config('products.products', []));

        return collect(config('products.categories', []))
            ->map(fn (string $name): array => [
                'name' => $name,
                'slug' => Str::slug($name),
                'product_count' => $products
                    ->filter(fn (array $product): bool => $product['category'] === $name)
                    ->count(),
            ])
            ->values();
    }
}
