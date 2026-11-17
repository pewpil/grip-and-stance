<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Admin customer summary screen.
 *
 * Customers are derived from the authoritative demo order set in
 * `config('admin_demo.orders')`, grouped by lowercase checkout email. Repeat
 * emails collapse into one customer: the latest order (by `placed_at`, then
 * order number) supplies the name, and the contact number comes from
 * `config('admin_demo.customer_phones')` with an em-dash fallback. `order_count`
 * spans every status while `completed_value_cents` sums Completed orders only,
 * so the screen reconciles with the overview counters. Money stays in integer
 * centavos and is formatted only for display.
 *
 * View data shape:
 *
 * - `customers`: current page rows, each `{name: string, email: string,
 *   contact: string, order_count: int, completed_value_cents: int,
 *   completed_value: string, latest_order: string}`. `latest_order` is the
 *   uppercase month/day of the customer's latest order (`NOV 13`).
 * - `currentPage`: int, clamped to `1..lastPage`.
 * - `lastPage`: int, at least 1.
 * - `totalCustomers`: int, the unique-email customer count.
 * - `pageCountOnPage`: int, the number of rows on the current page.
 * - `showingLabel`: display string, e.g. `SHOWING 5 OF 18 CUSTOMERS`.
 * - `pageTitle`, `meta`, `activeNav`: admin chrome values.
 */
class AdminCustomerController extends Controller
{
    private const PER_PAGE = 5;

    private const FALLBACK_CONTACT = '—';

    /**
     * Show the paginated read-only customer list.
     */
    public function index(Request $request): View
    {
        $customers = $this->customers();

        $totalCustomers = $customers->count();
        $lastPage = max(1, (int) ceil($totalCustomers / self::PER_PAGE));
        $currentPage = $this->normalizePage($request, $lastPage);

        $pageCustomers = $customers
            ->forPage($currentPage, self::PER_PAGE)
            ->map(fn (array $customer): array => $this->presentCustomer($customer))
            ->values();

        $pageCountOnPage = $pageCustomers->count();

        return view('admin.customers.index', [
            'customers' => $pageCustomers,
            'currentPage' => $currentPage,
            'lastPage' => $lastPage,
            'totalCustomers' => $totalCustomers,
            'pageCountOnPage' => $pageCountOnPage,
            'showingLabel' => sprintf(
                'SHOWING %d OF %d CUSTOMERS',
                $pageCountOnPage,
                $totalCustomers,
            ),
            'pageTitle' => 'Customers',
            'meta' => 'ADMIN / MANILA',
            'activeNav' => 'customers',
        ]);
    }

    /**
     * One row per lowercase checkout email, ordered by latest order date and
     * then by name and email so equal dates stay stable.
     *
     * @return Collection<int, array{name: string, email: string, contact: string, order_count: int, completed_value_cents: int, latest_placed_at: string, latest_order: string}>
     */
    private function customers(): Collection
    {
        $phones = config('admin_demo.customer_phones', []);
        $phones = is_array($phones) ? $phones : [];

        return collect(config('admin_demo.orders', []))
            ->groupBy(fn (array $order): string => Str::lower((string) $order['email']))
            ->map(function (Collection $orders, string $email) use ($phones): array {
                $latest = $this->latestOrder($orders);
                $completedValueCents = $orders
                    ->filter(fn (array $order): bool => $order['status'] === 'Completed')
                    ->reduce(fn (int $carry, array $order): int => $carry + (int) $order['total_cents'], 0);

                return [
                    'name' => (string) $latest['customer'],
                    'email' => $email,
                    'contact' => (string) ($phones[$email] ?? self::FALLBACK_CONTACT),
                    'order_count' => $orders->count(),
                    'completed_value_cents' => $completedValueCents,
                    'latest_placed_at' => (string) $latest['placed_at'],
                    'latest_order' => Str::upper(
                        CarbonImmutable::parse($latest['placed_at'])->format('M d'),
                    ),
                ];
            })
            ->sort(fn (array $left, array $right): int => $this->compareCustomers($left, $right))
            ->values();
    }

    /**
     * The customer's latest order: highest `placed_at`, with the higher order
     * number breaking a timestamp tie.
     *
     * @param  Collection<int, array<string, mixed>>  $orders
     * @return array<string, mixed>
     */
    private function latestOrder(Collection $orders): array
    {
        return $orders
            ->sort(function (array $left, array $right): int {
                $byPlacedAt = strcmp((string) $right['placed_at'], (string) $left['placed_at']);

                return $byPlacedAt !== 0
                    ? $byPlacedAt
                    : strcmp((string) $right['number'], (string) $left['number']);
            })
            ->first();
    }

    /**
     * @param  array{name: string, email: string, latest_placed_at: string}  $left
     * @param  array{name: string, email: string, latest_placed_at: string}  $right
     */
    private function compareCustomers(array $left, array $right): int
    {
        $byPlacedAt = strcmp($right['latest_placed_at'], $left['latest_placed_at']);

        if ($byPlacedAt !== 0) {
            return $byPlacedAt;
        }

        $byName = strcasecmp($left['name'], $right['name']);

        return $byName !== 0 ? $byName : strcmp($left['email'], $right['email']);
    }

    /**
     * @param  array{name: string, email: string, contact: string, order_count: int, completed_value_cents: int, latest_order: string}  $customer
     * @return array{name: string, email: string, contact: string, order_count: int, completed_value_cents: int, completed_value: string, latest_order: string}
     */
    private function presentCustomer(array $customer): array
    {
        return [
            'name' => $customer['name'],
            'email' => $customer['email'],
            'contact' => $customer['contact'],
            'order_count' => $customer['order_count'],
            'completed_value_cents' => $customer['completed_value_cents'],
            'completed_value' => $this->formatMoney($customer['completed_value_cents']),
            'latest_order' => $customer['latest_order'],
        ];
    }

    private function normalizePage(Request $request, int $lastPage): int
    {
        $page = $request->query('page');

        if (! is_numeric($page)) {
            return 1;
        }

        return max(1, min((int) $page, $lastPage));
    }

    private function formatMoney(int $cents): string
    {
        $pesos = intdiv($cents, 100);
        $centavos = $cents % 100;

        return sprintf('PHP %s.%02d', number_format($pesos), $centavos);
    }
}
