<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Admin order management screen.
 *
 * Orders come from the authoritative demo set in `config('admin_demo.orders')`.
 * Money stays in integer centavos and is formatted only for display.
 *
 * Filters are normalized from the query string and compose. `q` is a trimmed,
 * case-insensitive order-number or customer-name search; a single leading `#`
 * (the prefix the table displays) is ignored. `status` accepts
 * `all`, `pending`, `confirmed`, `preparing`, `shipped`, `completed` or
 * `cancelled`. `date` accepts `all`, `7d` or `30d`; relative ranges are
 * measured from the fixed demo clock `config('admin_demo.today')` and are
 * inclusive on both ends. An unknown or non-string value for any filter falls
 * back to `all`. An unmatched search term yields an empty result.
 *
 * `index` view data shape:
 *
 * - `orders`: current page rows, each `{number: string, customer: string,
 *   date: string, total: string, payment: string, status: string}`. `number`
 *   excludes the leading `#`, which the view adds; `date` is uppercase
 *   (`NOV 13, 10:42`) and `total` is formatted money.
 * - `currentPage`: int, clamped to `1..lastPage`.
 * - `lastPage`: int, at least 1.
 * - `totalOrders`: int, the filtered row count.
 * - `statusOptions`: list of `{label: string, value: string}` starting with
 *   `All` / `all`, followed by the six statuses.
 * - `dateOptions`: list of `{label: string, value: string}` for All, Last 7
 *   days and Last 30 days.
 * - `search`, `activeStatus`, `activeDate`: normalized filter values.
 * - `pageTitle`, `meta`, `activeNav`: admin chrome values.
 *
 * `show` view data shape:
 *
 * - `order`: `{number, status, placed_display, total, total_cents, customer,
 *   items, subtotal, subtotal_cents, payment_method, notes}`. `placed_display`
 *   is uppercase (`NOV 12, 2026  /  10:42`); money is formatted for display
 *   while the `*_cents` keys keep the integer value.
 * - `nextStatus`: uppercase next status in the allowed sequence, or null for a
 *   final status.
 * - `statusSequenceNote`: the allowed transition helper string.
 * - `pageTitle`, `meta`, `activeNav`: admin chrome values.
 */
class AdminOrderController extends Controller
{
    private const ALL = 'all';

    private const PER_PAGE = 8;

    private const DATE_7_DAYS = '7d';

    private const DATE_30_DAYS = '30d';

    private const DATES = [self::ALL, self::DATE_7_DAYS, self::DATE_30_DAYS];

    private const STATUSES = [
        'pending',
        'confirmed',
        'preparing',
        'shipped',
        'completed',
        'cancelled',
    ];

    private const STATUS_SEQUENCE_NOTE = 'ALLOWED SEQUENCE: PENDING → CONFIRMED → PREPARING → SHIPPED → COMPLETED. CANCELLING RESTORES STOCK ONCE. FINAL STATUSES CANNOT CHANGE.';

    /**
     * @var array<string, string>
     */
    private const NEXT_STATUS = [
        'Pending' => 'CONFIRMED',
        'Confirmed' => 'PREPARING',
        'Preparing' => 'SHIPPED',
        'Shipped' => 'COMPLETED',
    ];

    /**
     * Show the filterable and paginated admin order table.
     */
    public function index(Request $request): View
    {
        $search = $this->normalizeSearch($request);
        $activeStatus = $this->normalizeStatus($request);
        $activeDate = $this->normalizeDate($request);

        $orders = $this->filterOrders(
            $this->orders(),
            $search,
            $activeStatus,
            $activeDate,
        );

        $totalOrders = $orders->count();
        $lastPage = max(1, (int) ceil($totalOrders / self::PER_PAGE));
        $currentPage = $this->normalizePage($request, $lastPage);

        $pageOrders = $orders
            ->forPage($currentPage, self::PER_PAGE)
            ->map(fn (array $order): array => $this->presentOrder($order))
            ->values();

        return view('admin.orders.index', [
            'orders' => $pageOrders,
            'currentPage' => $currentPage,
            'lastPage' => $lastPage,
            'totalOrders' => $totalOrders,
            'statusOptions' => $this->statusOptions(),
            'dateOptions' => $this->dateOptions(),
            'search' => $search,
            'activeStatus' => $activeStatus,
            'activeDate' => $activeDate,
            'pageTitle' => 'Orders',
            'meta' => 'ADMIN / MANILA',
            'activeNav' => 'orders',
        ]);
    }

    /**
     * Show the design's demo order detail.
     *
     * Only orders with an `admin_demo.order_details` fixture are designed, so
     * any other number 404s until the remaining details are wired in the later
     * order flow pass. Status mutation is likewise a later pass: this screen
     * only presents the saved status, the allowed sequence and the next step.
     */
    public function show(string $number): View
    {
        $order = collect(config('admin_demo.orders', []))
            ->first(fn (array $order): bool => $order['number'] === $number);

        $details = config('admin_demo.order_details', [])[$number] ?? null;

        abort_unless(is_array($order) && is_array($details), 404);

        $items = collect($details['items'] ?? [])
            ->map(fn (array $item): array => $this->presentOrderItem($item))
            ->values();

        $subtotalCents = (int) ($details['subtotal_cents'] ?? $items->sum('line_total_cents'));
        $totalCents = (int) ($details['total_cents'] ?? $subtotalCents);

        return view('admin.orders.show', [
            'order' => [
                'number' => $order['number'],
                'status' => $order['status'],
                'placed_display' => Str::upper(
                    CarbonImmutable::parse($order['placed_at'])->format('M d, Y  /  H:i'),
                ),
                'total_cents' => $totalCents,
                'total' => $this->formatMoney($totalCents),
                'customer' => [
                    'name' => $order['customer'],
                    'email' => $order['email'],
                    'phone' => $details['customer']['phone'],
                    'address' => $details['customer']['address'],
                    'checkout' => $details['customer']['checkout'],
                ],
                'items' => $items,
                'subtotal_cents' => $subtotalCents,
                'subtotal' => $this->formatMoney($subtotalCents),
                'payment_method' => $details['payment_method'] ?? $order['payment'],
                'notes' => $details['notes'] ?? '',
            ],
            'nextStatus' => self::NEXT_STATUS[$order['status']] ?? null,
            'statusSequenceNote' => self::STATUS_SEQUENCE_NOTE,
            'pageTitle' => 'Order #'.$order['number'],
            'meta' => 'ADMIN / MANILA',
            'activeNav' => 'orders',
        ]);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{name: string, unit_price_cents: int, unit_price: string, quantity: int, line_total_cents: int, line_total: string}
     */
    private function presentOrderItem(array $item): array
    {
        $unitPriceCents = (int) $item['unit_price_cents'];
        $quantity = (int) $item['quantity'];
        $lineTotalCents = $unitPriceCents * $quantity;

        return [
            'name' => (string) $item['name'],
            'unit_price_cents' => $unitPriceCents,
            'unit_price' => $this->formatMoney($unitPriceCents),
            'quantity' => $quantity,
            'line_total_cents' => $lineTotalCents,
            'line_total' => $this->formatMoney($lineTotalCents),
        ];
    }

    /**
     * Demo orders in descending order-number order, matching the configured
     * display order. `placed_at` is not used for ordering, so an order whose
     * stored date is out of sequence still keeps its number position.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function orders(): Collection
    {
        return collect(config('admin_demo.orders', []))
            ->sortByDesc('number')
            ->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $orders
     * @return Collection<int, array<string, mixed>>
     */
    private function filterOrders(
        Collection $orders,
        string $search,
        string $activeStatus,
        string $activeDate,
    ): Collection {
        if ($search !== '') {
            $needle = Str::lower($search);

            $orders = $orders->filter(
                fn (array $order): bool => Str::contains(Str::lower($order['number']), $needle)
                    || Str::contains(Str::lower($order['customer']), $needle),
            );
        }

        if ($activeStatus !== self::ALL) {
            $orders = $orders->filter(
                fn (array $order): bool => Str::lower($order['status']) === $activeStatus,
            );
        }

        if ($activeDate !== self::ALL) {
            $today = (string) config('admin_demo.today');
            $days = $activeDate === self::DATE_7_DAYS ? 7 : 30;
            $from = CarbonImmutable::parse($today)
                ->subDays($days - 1)
                ->toDateString();

            $orders = $orders->filter(
                fn (array $order): bool => $this->placedOn($order) >= $from
                    && $this->placedOn($order) <= $today,
            );
        }

        return $orders->values();
    }

    /**
     * @param  array<string, mixed>  $order
     * @return array{number: string, customer: string, date: string, total: string, payment: string, status: string}
     */
    private function presentOrder(array $order): array
    {
        return [
            'number' => $order['number'],
            'customer' => $order['customer'],
            'date' => Str::upper(
                CarbonImmutable::parse($order['placed_at'])->format('M d, H:i'),
            ),
            'total' => $this->formatMoney((int) $order['total_cents']),
            'payment' => $order['payment'],
            'status' => $order['status'],
        ];
    }

    /**
     * @param  array<string, mixed>  $order
     */
    private function placedOn(array $order): string
    {
        return substr((string) $order['placed_at'], 0, 10);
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
            ->prepend(['label' => 'All', 'value' => self::ALL])
            ->values();
    }

    /**
     * @return Collection<int, array{label: string, value: string}>
     */
    private function dateOptions(): Collection
    {
        return collect([
            ['label' => 'All', 'value' => self::ALL],
            ['label' => 'Last 7 days', 'value' => self::DATE_7_DAYS],
            ['label' => 'Last 30 days', 'value' => self::DATE_30_DAYS],
        ]);
    }

    private function normalizeSearch(Request $request): string
    {
        $search = $request->query('q');

        if (! is_string($search)) {
            return '';
        }

        $search = trim($search);

        if (Str::startsWith($search, '#')) {
            $search = Str::substr($search, 1);
        }

        return Str::limit($search, 100, '');
    }

    private function normalizeStatus(Request $request): string
    {
        $status = $request->query('status');

        if (! is_string($status)) {
            return self::ALL;
        }

        $status = trim($status);

        return in_array($status, self::STATUSES, true) ? $status : self::ALL;
    }

    private function normalizeDate(Request $request): string
    {
        $date = $request->query('date');

        return in_array($date, self::DATES, true) ? $date : self::ALL;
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
