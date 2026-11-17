<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

/**
 * Display the admin dashboard overview.
 *
 * Product and low-stock figures come from the authoritative catalog in
 * `config('products.products')`; order figures are static demo fixtures in
 * `config('admin_demo')` until orders are persisted. Money stays in integer
 * centavos and is only formatted for display.
 *
 * View data shape:
 *
 * - `summaryCards`: list of `{label: string, value: string, meta: string, value_size: int}`.
 *   Counts are display-ready integer strings; `TOTAL SALES` is `PHP 184,200.00`.
 * - `recentOrders`: list of `{number: string, customer: string, date: string,
 *   total: string, payment: string, status: string}`. `number` excludes the
 *   leading `#`, which the view adds; `total` is formatted money.
 * - `orderStatus`: list of `{label: string, count: int}` in design order.
 * - `lowStock`: list of `{name: string, slug: string, category: string,
 *   stock: int, meta: string}`. `slug` and `category` identify the catalog
 *   product for links and labels without changing the display values.
 */
class AdminOverviewController extends Controller
{
    /**
     * Show the admin dashboard overview.
     */
    public function index(): View
    {
        $orderFixtures = config('admin_demo');
        $statusCounts = $orderFixtures['status_counts'];
        $totalSalesCents = (int) $orderFixtures['total_sales_cents'];

        return view('admin.overview', [
            'summaryCards' => [
                [
                    'label' => 'TOTAL PRODUCTS',
                    'value' => (string) $this->totalProducts(),
                    'meta' => 'ALL RECORDS',
                    'value_size' => 18,
                ],
                [
                    'label' => 'TOTAL ORDERS',
                    'value' => (string) $orderFixtures['total_orders'],
                    'meta' => 'INCL. CANCELLED',
                    'value_size' => 18,
                ],
                [
                    'label' => 'PENDING ORDERS',
                    'value' => (string) $statusCounts['Pending'],
                    'meta' => 'AWAITING REVIEW',
                    'value_size' => 18,
                ],
                [
                    'label' => 'COMPLETED ORDERS',
                    'value' => (string) $statusCounts['Completed'],
                    'meta' => 'FULFILLED',
                    'value_size' => 18,
                ],
                [
                    'label' => 'TOTAL CUSTOMERS',
                    'value' => (string) $orderFixtures['total_customers'],
                    'meta' => 'UNIQUE EMAILS',
                    'value_size' => 18,
                ],
                [
                    'label' => 'TOTAL SALES',
                    'value' => $this->formatMoney($totalSalesCents),
                    'meta' => 'COMPLETED ONLY',
                    'value_size' => 14,
                ],
            ],
            'recentOrders' => $this->recentOrders($orderFixtures['recent_orders']),
            'orderStatus' => $this->orderStatus($statusCounts),
            'lowStock' => $this->lowStock(),
            'pageTitle' => 'Overview',
            'meta' => 'ADMIN / MANILA',
            'activeNav' => 'overview',
        ]);
    }

    private function totalProducts(): int
    {
        return count(config('products.products', []));
    }

    /**
     * @param  array<int, array<string, mixed>>  $orders
     * @return Collection<int, array{number: string, customer: string, date: string, total: string, payment: string, status: string}>
     */
    private function recentOrders(array $orders): Collection
    {
        return collect($orders)
            ->map(fn (array $order): array => [
                'number' => $order['number'],
                'customer' => $order['customer'],
                'date' => $order['date'],
                'total' => $this->formatMoney((int) $order['total_cents']),
                'payment' => $order['payment'],
                'status' => $order['status'],
            ])
            ->values();
    }

    /**
     * @param  array<string, int>  $statusCounts
     * @return Collection<int, array{label: string, count: int}>
     */
    private function orderStatus(array $statusCounts): Collection
    {
        return collect($statusCounts)
            ->map(fn (int $count, string $label): array => [
                'label' => $label,
                'count' => $count,
            ])
            ->values();
    }

    /**
     * Active products that still hold stock, lowest stock first.
     *
     * Out-of-stock and inactive products are excluded because they are not
     * restockable low-stock signals. The catalog is authoritative over any
     * stale design figures.
     *
     * @return Collection<int, array{name: string, slug: string, category: string, stock: int, meta: string}>
     */
    private function lowStock(): Collection
    {
        return collect(config('products.products', []))
            ->filter(fn (array $product): bool => (bool) ($product['active'] ?? false)
                && (int) $product['stock_quantity'] > 0)
            ->sortBy('stock_quantity')
            ->take(2)
            ->map(fn (array $product): array => [
                'name' => $product['name'],
                'slug' => $product['slug'],
                'category' => $product['category'],
                'stock' => (int) $product['stock_quantity'],
                'meta' => sprintf('%d LEFT', (int) $product['stock_quantity']),
            ])
            ->values();
    }

    private function formatMoney(int $cents): string
    {
        $pesos = intdiv($cents, 100);
        $centavos = $cents % 100;

        return sprintf('PHP %s.%02d', number_format($pesos), $centavos);
    }
}
