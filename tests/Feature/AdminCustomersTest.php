<?php

namespace Tests\Feature;

use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Illuminate\View\View as BladeView;
use Mockery;
use Tests\TestCase;

class AdminCustomersTest extends TestCase
{
    /**
     * Derived first-page rows: the design order, with counts and Completed-only
     * values recomputed from the 24-order dataset rather than the stale design
     * fixture numbers.
     *
     * @var list<array{name: string, email: string, contact: string, order_count: int, completed_value_cents: int, completed_value: string, latest_order: string}>
     */
    private const FIRST_PAGE_ROWS = [
        ['name' => 'Maya Santos', 'email' => 'maya.santos@example.com', 'contact' => '+63 917 555 0148', 'order_count' => 2, 'completed_value_cents' => 0, 'completed_value' => 'PHP 0.00', 'latest_order' => 'NOV 13'],
        ['name' => 'Maria Santos', 'email' => 'maria.santos@example.com', 'contact' => '+63 918 000 0000', 'order_count' => 1, 'completed_value_cents' => 0, 'completed_value' => 'PHP 0.00', 'latest_order' => 'NOV 13'],
        ['name' => 'Juan Dela Cruz', 'email' => 'juan@example.com', 'contact' => '+63 917 000 0000', 'order_count' => 3, 'completed_value_cents' => 2160000, 'completed_value' => 'PHP 21,600.00', 'latest_order' => 'NOV 12'],
        ['name' => 'Ana Lim', 'email' => 'ana.lim@example.com', 'contact' => '+63 922 000 0000', 'order_count' => 1, 'completed_value_cents' => 0, 'completed_value' => 'PHP 0.00', 'latest_order' => 'NOV 12'],
        ['name' => 'Neil Tan', 'email' => 'neil.tan@example.com', 'contact' => '+63 921 000 0000', 'order_count' => 1, 'completed_value_cents' => 659000, 'completed_value' => 'PHP 6,590.00', 'latest_order' => 'NOV 12'],
    ];

    /**
     * @var array<string, mixed>
     */
    private array $viewData = [];

    public function test_guests_are_redirected_from_customers_to_the_admin_login_page(): void
    {
        $this->get('/admin/customers')->assertRedirect('/admin/login');
    }

    public function test_customers_route_is_named_and_protected_by_admin_auth(): void
    {
        $this->assertTrue(Route::has('admin.customers.index'));

        $route = Route::getRoutes()->getByName('admin.customers.index');

        $this->assertSame('admin/customers', $route->uri());
        $this->assertContains('admin.auth', $route->gatherMiddleware());
    }

    public function test_authenticated_admin_receives_the_customers_view_data(): void
    {
        $data = $this->authorizedViewData();

        $this->assertSame('Customers', $data['pageTitle']);
        $this->assertSame('ADMIN / MANILA', $data['meta']);
        $this->assertSame('customers', $data['activeNav']);
        $this->assertSame(1, $data['currentPage']);
        $this->assertSame(4, $data['lastPage']);
        $this->assertSame(18, $data['totalCustomers']);
        $this->assertSame(5, $data['pageCountOnPage']);
        $this->assertSame('SHOWING 5 OF 18 CUSTOMERS', $data['showingLabel']);
    }

    public function test_first_page_lists_the_design_customers_with_derived_values(): void
    {
        $data = $this->authorizedViewData();

        $this->assertSame(self::FIRST_PAGE_ROWS, $this->listValue($data['customers']));
    }

    public function test_customers_are_grouped_by_lowercase_email_with_the_latest_name(): void
    {
        $rows = $this->listValue($this->authorizedViewData()['customers']);

        $this->assertSame([
            'Maya Santos',
            'Maria Santos',
            'Juan Dela Cruz',
            'Ana Lim',
            'Neil Tan',
        ], array_column($rows, 'name'));

        $emails = array_column($rows, 'email');

        $this->assertSame($emails, array_map('strtolower', $emails));
        $this->assertSame($emails, array_values(array_unique($emails)));

        // Juan's latest order is #0022 (Nov 12, 18:06), not the lower-numbered
        // #0001 (Nov 12, 10:42), so the repeat email keeps the newest name.
        $juan = collect($rows)->firstWhere('email', 'juan@example.com');

        $this->assertSame('Juan Dela Cruz', $juan['name']);
        $this->assertSame(3, $juan['order_count']);
        $this->assertSame(2160000, $juan['completed_value_cents']);
        $this->assertSame('PHP 21,600.00', $juan['completed_value']);
        $this->assertSame('NOV 12', $juan['latest_order']);
    }

    public function test_top_five_contacts_match_the_design_phone_map(): void
    {
        $rows = $this->listValue($this->authorizedViewData()['customers']);

        $this->assertSame([
            'maya.santos@example.com' => '+63 917 555 0148',
            'maria.santos@example.com' => '+63 918 000 0000',
            'juan@example.com' => '+63 917 000 0000',
            'ana.lim@example.com' => '+63 922 000 0000',
            'neil.tan@example.com' => '+63 921 000 0000',
        ], array_column($rows, 'contact', 'email'));
    }

    public function test_phone_map_covers_every_checkout_email(): void
    {
        $phones = config('admin_demo.customer_phones');

        $emails = collect(config('admin_demo.orders'))
            ->map(fn (array $order): string => strtolower($order['email']))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $this->assertCount(18, $phones);
        $this->assertSame($emails, collect(array_keys($phones))->sort()->values()->all());

        foreach ($phones as $phone) {
            $this->assertIsString($phone);
            $this->assertMatchesRegularExpression('/^\+63 9\d{2} \d{3} \d{4}$/', $phone);
        }

        // The remaining thirteen contacts are demo-only numbers, so only the
        // five design fixtures may reuse the shared 000-0000 style endings.
        $this->assertSame('+63 917 555 0148', $phones['maya.santos@example.com']);
        $this->assertSame('+63 918 000 0000', $phones['maria.santos@example.com']);
        $this->assertSame('+63 917 000 0000', $phones['juan@example.com']);
        $this->assertSame('+63 922 000 0000', $phones['ana.lim@example.com']);
        $this->assertSame('+63 921 000 0000', $phones['neil.tan@example.com']);
    }

    public function test_customers_without_a_phone_fall_back_to_an_em_dash(): void
    {
        config(['admin_demo.customer_phones' => []]);

        $rows = $this->listValue($this->authorizedViewData()['customers']);

        $this->assertSame('—', $rows[0]['contact']);
    }

    public function test_customer_aggregates_reconcile_with_all_orders(): void
    {
        $rows = collect($this->allCustomerRows())->keyBy('email');
        $orders = collect(config('admin_demo.orders'));

        $this->assertCount(18, $rows);
        $this->assertSame(24, $orders->count());
        $this->assertSame(24, $rows->sum('order_count'));
        $this->assertSame(
            (int) config('admin_demo.total_sales_cents'),
            $rows->sum('completed_value_cents'),
        );

        $orders->groupBy(fn (array $order): string => strtolower($order['email']))
            ->each(function (Collection $customerOrders, string $email) use ($rows): void {
                $row = $rows->get($email);

                $this->assertIsArray($row, sprintf('Missing customer row for %s.', $email));
                $this->assertSame($customerOrders->count(), $row['order_count']);

                $completedCents = $customerOrders
                    ->where('status', 'Completed')
                    ->sum('total_cents');

                $this->assertSame($completedCents, $row['completed_value_cents']);
                $this->assertSame(
                    $this->formatMoney($completedCents),
                    $row['completed_value'],
                );

                $latest = $customerOrders
                    ->sortByDesc(fn (array $order): string => $order['placed_at'].'|'.$order['number'])
                    ->first();

                $this->assertSame(
                    strtoupper(date('M d', strtotime($latest['placed_at']))),
                    $row['latest_order'],
                );
            });
    }

    public function test_pagination_spans_four_pages_and_page_two_continues_the_order(): void
    {
        $data = $this->authorizedViewData(['page' => 2]);

        $this->assertSame(2, $data['currentPage']);
        $this->assertSame(4, $data['lastPage']);
        $this->assertSame(18, $data['totalCustomers']);
        $this->assertSame(5, $data['pageCountOnPage']);
        $this->assertSame('SHOWING 5 OF 18 CUSTOMERS', $data['showingLabel']);
        $this->assertSame([
            'Liza Cruz',
            'Jose Ramos',
            'Alex Reyes',
            'Sofia Garcia',
            'Miguel Torres',
        ], array_column($this->listValue($data['customers']), 'name'));
    }

    public function test_last_page_holds_the_remaining_three_customers(): void
    {
        $data = $this->authorizedViewData(['page' => 4]);

        $this->assertSame(4, $data['currentPage']);
        $this->assertSame(4, $data['lastPage']);
        $this->assertSame(3, $data['pageCountOnPage']);
        $this->assertSame('SHOWING 3 OF 18 CUSTOMERS', $data['showingLabel']);
        $this->assertSame(
            ['Diego Salazar', 'Tessa Lim', 'Marco Aquino'],
            array_column($this->listValue($data['customers']), 'name'),
        );
    }

    public function test_page_numbers_are_clamped_to_the_available_range(): void
    {
        $beyond = $this->authorizedViewData(['page' => 99]);
        $this->assertSame(4, $beyond['currentPage']);
        $this->assertSame('Diego Salazar', $this->listValue($beyond['customers'])[0]['name']);

        $zero = $this->authorizedViewData(['page' => 0]);
        $this->assertSame(1, $zero['currentPage']);
        $this->assertSame('Maya Santos', $this->listValue($zero['customers'])[0]['name']);

        $negative = $this->authorizedViewData(['page' => -3]);
        $this->assertSame(1, $negative['currentPage']);

        $invalid = $this->authorizedViewData(['page' => 'not-a-page']);
        $this->assertSame(1, $invalid['currentPage']);
    }

    public function test_every_customer_is_reachable_and_order_dates_descend(): void
    {
        $rows = collect($this->allCustomerRows());

        $this->assertSame(18, $rows->count());

        $names = $rows->pluck('name')->all();

        $this->assertSame([
            'Maya Santos',
            'Maria Santos',
            'Juan Dela Cruz',
            'Ana Lim',
            'Neil Tan',
            'Liza Cruz',
            'Jose Ramos',
            'Alex Reyes',
            'Sofia Garcia',
            'Miguel Torres',
            'Carla Mendoza',
            'Ramon Bautista',
            'Bea Villanueva',
            'Paolo Reyes',
            'Isabel Navarro',
            'Diego Salazar',
            'Tessa Lim',
            'Marco Aquino',
        ], $names);

        foreach ($rows as $row) {
            $this->assertMatchesRegularExpression('/^[A-Z]{3} \d{2}$/', $row['latest_order']);
            $this->assertMatchesRegularExpression('/^PHP [\d,]+\.\d{2}$/', $row['completed_value']);
            $this->assertGreaterThanOrEqual(1, $row['order_count']);
            $this->assertNotSame('', $row['contact']);
        }
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function authorizedResponse(array $query = []): TestResponse
    {
        $this->mockViewFactory();

        $response = $this->withSession([
            config('admin.session_key') => true,
        ])->get(route('admin.customers.index', $query));

        $response->assertOk();
        $response->assertViewIs('admin.customers.index');

        return $response;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function authorizedViewData(array $query = []): array
    {
        $this->authorizedResponse($query);

        return $this->viewData;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function allCustomerRows(): array
    {
        $rows = [];

        for ($page = 1; $page <= 4; $page++) {
            array_push($rows, ...$this->listValue($this->authorizedViewData(['page' => $page])['customers']));
        }

        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listValue(mixed $value): array
    {
        $value = $value instanceof Collection ? $value->all() : $value;

        $this->assertIsArray($value);

        return array_values($value);
    }

    private function formatMoney(int $cents): string
    {
        return sprintf('PHP %s.%02d', number_format(intdiv($cents, 100)), $cents % 100);
    }

    /**
     * Bind a view factory that records the controller's view data without
     * requiring the frontend-owned Blade template to exist.
     */
    private function mockViewFactory(): void
    {
        $this->viewData = [];

        $view = Mockery::mock(BladeView::class);
        $view->shouldReceive('name')->andReturn('admin.customers.index');
        $view->shouldReceive('gatherData')->andReturnUsing(fn (): array => $this->viewData);
        $view->shouldReceive('render')->andReturn('<html><body>ADMIN CUSTOMERS</body></html>');
        $view->shouldReceive('__toString')->andReturn('<html><body>ADMIN CUSTOMERS</body></html>');

        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('make')
            ->andReturnUsing(function (string $name, array $data = []) use ($view): BladeView {
                $this->viewData = $data;

                return $view;
            });
        $factory->shouldIgnoreMissing();

        $this->app->instance('view', $factory);
    }
}
