<?php

namespace Tests\Feature;

use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Illuminate\View\View as BladeView;
use Mockery;
use Tests\TestCase;

class AdminOrdersTest extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $viewData = [];

    public function test_guests_are_redirected_to_the_admin_login_page(): void
    {
        $this->get('/admin/orders')->assertRedirect('/admin/login');
    }

    public function test_orders_route_is_named_and_protected_by_admin_auth(): void
    {
        $this->assertTrue(Route::has('admin.orders.index'));

        $route = Route::getRoutes()->getByName('admin.orders.index');

        $this->assertSame('admin/orders', $route->uri());
        $this->assertContains('admin.auth', $route->gatherMiddleware());
    }

    public function test_guests_are_redirected_from_order_details_to_the_admin_login_page(): void
    {
        $this->get(route('admin.orders.show', 'GS-2026-0001'))
            ->assertRedirect('/admin/login');
    }

    public function test_order_details_route_is_named_and_protected_by_admin_auth(): void
    {
        $this->assertTrue(Route::has('admin.orders.show'));

        $route = Route::getRoutes()->getByName('admin.orders.show');

        $this->assertSame('admin/orders/{number}', $route->uri());
        $this->assertContains('admin.auth', $route->gatherMiddleware());
    }

    public function test_authenticated_admin_receives_the_orders_view_data(): void
    {
        $data = $this->authorizedViewData();

        $this->assertSame('Orders', $data['pageTitle']);
        $this->assertSame('ADMIN / MANILA', $data['meta']);
        $this->assertSame('orders', $data['activeNav']);
        $this->assertSame('', $data['search']);
        $this->assertSame('all', $data['activeStatus']);
        $this->assertSame('all', $data['activeDate']);
        $this->assertSame(1, $data['currentPage']);
        $this->assertSame(3, $data['lastPage']);
        $this->assertSame(24, $data['totalOrders']);
    }

    public function test_authenticated_admin_receives_the_order_details_view_data(): void
    {
        $this->mockViewFactory('admin.orders.show');

        $response = $this->withSession([
            config('admin.session_key') => true,
        ])->get(route('admin.orders.show', 'GS-2026-0001'));

        $response->assertOk();
        $response->assertViewIs('admin.orders.show');

        $data = $this->viewData;
        $order = $data['order'];

        $this->assertSame('GS-2026-0001', $order['number']);
        $this->assertSame('Pending', $order['status']);
        $this->assertSame('NOV 12, 2026  /  10:42', $order['placed_display']);
        $this->assertSame('PHP 9,060.00', $order['total']);
        $this->assertSame(906000, $order['total_cents']);
        $this->assertSame([
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'phone' => '+63 917 000 0000',
            'address' => '123 Mabini St, Makati City',
            'checkout' => 'Guest checkout',
        ], $order['customer']);
        $this->assertSame([
            [
                'name' => 'GRIP RUNNER 01',
                'unit_price_cents' => 489000,
                'unit_price' => 'PHP 4,890.00',
                'quantity' => 1,
                'line_total_cents' => 489000,
                'line_total' => 'PHP 4,890.00',
            ],
            [
                'name' => 'BOX TEE',
                'unit_price_cents' => 149000,
                'unit_price' => 'PHP 1,490.00',
                'quantity' => 2,
                'line_total_cents' => 298000,
                'line_total' => 'PHP 2,980.00',
            ],
            [
                'name' => '6-PANEL CAP',
                'unit_price_cents' => 119000,
                'unit_price' => 'PHP 1,190.00',
                'quantity' => 1,
                'line_total_cents' => 119000,
                'line_total' => 'PHP 1,190.00',
            ],
        ], $this->listValue($order['items']));
        $this->assertSame('PHP 9,060.00', $order['subtotal']);
        $this->assertSame(906000, $order['subtotal_cents']);
        $this->assertSame('Cash on Delivery', $order['payment_method']);
        $this->assertSame('Leave at the front desk. Call on arrival.', $order['notes']);

        $this->assertSame('CONFIRMED', $data['nextStatus']);
        $this->assertSame(
            'ALLOWED SEQUENCE: PENDING → CONFIRMED → PREPARING → SHIPPED → COMPLETED. CANCELLING RESTORES STOCK ONCE. FINAL STATUSES CANNOT CHANGE.',
            $data['statusSequenceNote'],
        );
        $this->assertSame('Order #GS-2026-0001', $data['pageTitle']);
        $this->assertSame('ADMIN / MANILA', $data['meta']);
        $this->assertSame('orders', $data['activeNav']);
    }

    public function test_order_details_for_orders_without_detail_fixtures_return_404(): void
    {
        // Only the design's confirmation order (#GS-2026-0001) has a full
        // detail fixture. The remaining order details arrive with the later
        // flow-wiring pass, so those numbers are intentionally 404 for now.
        $session = [config('admin.session_key') => true];

        $this->withSession($session)
            ->get(route('admin.orders.show', 'GS-2026-0024'))
            ->assertNotFound();

        $this->withSession($session)
            ->get(route('admin.orders.show', 'GS-2026-9999'))
            ->assertNotFound();
    }

    public function test_demo_order_dataset_is_internally_consistent_with_the_overview(): void
    {
        $fixtures = config('admin_demo');
        $orders = $fixtures['orders'];

        $this->assertCount(24, $orders);
        $this->assertSame('2026-11-15', $fixtures['today']);

        $statusCounts = [];

        foreach ($orders as $order) {
            $statusCounts[$order['status']] = ($statusCounts[$order['status']] ?? 0) + 1;
        }

        $this->assertSame($fixtures['status_counts'], $statusCounts);
        $this->assertSame([
            'Pending' => 3,
            'Confirmed' => 4,
            'Preparing' => 2,
            'Shipped' => 2,
            'Completed' => 12,
            'Cancelled' => 1,
        ], $statusCounts);

        $emails = array_unique(array_map(
            fn (array $order): string => strtolower($order['email']),
            $orders,
        ));

        $this->assertCount(18, $emails);
        $this->assertSame($fixtures['total_customers'], count($emails));
        $this->assertSame($fixtures['total_orders'], count($orders));

        $completedSalesCents = array_sum(array_column(
            array_filter($orders, fn (array $order): bool => $order['status'] === 'Completed'),
            'total_cents',
        ));

        $this->assertSame(18420000, $completedSalesCents);
        $this->assertSame($fixtures['total_sales_cents'], $completedSalesCents);
    }

    public function test_confirmation_demo_order_is_reconciled_with_the_orders_dataset(): void
    {
        $orders = collect(config('admin_demo.orders'))->keyBy('number');

        $this->assertSame('Juan Dela Cruz', $orders['GS-2026-0001']['customer']);
        $this->assertSame('juan@example.com', $orders['GS-2026-0001']['email']);
        $this->assertSame('2026-11-12 10:42', $orders['GS-2026-0001']['placed_at']);
        $this->assertSame(906000, $orders['GS-2026-0001']['total_cents']);
        $this->assertSame('Cash on Delivery', $orders['GS-2026-0001']['payment']);
        $this->assertSame('Pending', $orders['GS-2026-0001']['status']);

        $this->assertSame('Completed', $orders['GS-2026-0002']['status']);
        $this->assertSame(2160000, $orders['GS-2026-0002']['total_cents']);

        $details = config('admin_demo.order_details')['GS-2026-0001'];

        $this->assertSame(
            $orders['GS-2026-0001']['total_cents'],
            $details['total_cents'],
            'The order-details total must match the orders-list total.',
        );
    }

    public function test_order_details_items_are_catalog_backed_and_sum_to_the_totals(): void
    {
        $catalog = collect(config('products.products'))->keyBy('name');
        $details = config('admin_demo.order_details')['GS-2026-0001'];

        $lineTotalsCents = 0;

        foreach ($details['items'] as $item) {
            $this->assertIsInt($item['quantity']);
            $this->assertGreaterThan(0, $item['quantity']);
            $this->assertIsInt($item['unit_price_cents']);
            $this->assertGreaterThan(0, $item['unit_price_cents']);

            $product = $catalog->get($item['name']);

            $this->assertIsArray($product);
            $this->assertSame((int) $product['price_cents'], $item['unit_price_cents']);

            $lineTotalsCents += $item['unit_price_cents'] * $item['quantity'];
        }

        $this->assertSame($details['subtotal_cents'], $lineTotalsCents);
        $this->assertSame($details['total_cents'], $lineTotalsCents);
    }

    public function test_default_first_page_lists_the_highest_numbered_eight_orders_with_display_values(): void
    {
        $rows = $this->authorizedRows();

        $this->assertSame([
            ['number' => 'GS-2026-0024', 'customer' => 'Maya Santos', 'date' => 'NOV 13, 10:42', 'total' => 'PHP 9,060.00', 'payment' => 'Cash on Delivery', 'status' => 'Pending'],
            ['number' => 'GS-2026-0023', 'customer' => 'Maria Santos', 'date' => 'NOV 13, 09:18', 'total' => 'PHP 4,890.00', 'payment' => 'E-Wallet', 'status' => 'Confirmed'],
            ['number' => 'GS-2026-0022', 'customer' => 'Juan Dela Cruz', 'date' => 'NOV 12, 18:06', 'total' => 'PHP 2,980.00', 'payment' => 'Bank Transfer', 'status' => 'Preparing'],
            ['number' => 'GS-2026-0021', 'customer' => 'Ana Lim', 'date' => 'NOV 12, 16:33', 'total' => 'PHP 5,290.00', 'payment' => 'Cash on Delivery', 'status' => 'Shipped'],
            ['number' => 'GS-2026-0020', 'customer' => 'Neil Tan', 'date' => 'NOV 12, 14:21', 'total' => 'PHP 6,590.00', 'payment' => 'E-Wallet', 'status' => 'Completed'],
            ['number' => 'GS-2026-0019', 'customer' => 'Liza Cruz', 'date' => 'NOV 11, 11:09', 'total' => 'PHP 3,290.00', 'payment' => 'Bank Transfer', 'status' => 'Cancelled'],
            ['number' => 'GS-2026-0018', 'customer' => 'Jose Ramos', 'date' => 'NOV 11, 09:44', 'total' => 'PHP 4,680.00', 'payment' => 'Cash on Delivery', 'status' => 'Confirmed'],
            ['number' => 'GS-2026-0017', 'customer' => 'Alex Reyes', 'date' => 'NOV 10, 18:12', 'total' => 'PHP 7,770.00', 'payment' => 'E-Wallet', 'status' => 'Pending'],
        ], $rows);
    }

    public function test_second_and_third_pages_continue_the_number_descending_order(): void
    {
        $secondPage = $this->authorizedViewData(['page' => 2]);
        $thirdPage = $this->authorizedViewData(['page' => 3]);

        $this->assertSame(2, $secondPage['currentPage']);
        $this->assertSame(3, $secondPage['lastPage']);
        $this->assertSame(24, $secondPage['totalOrders']);
        $this->assertSame([
            'GS-2026-0016',
            'GS-2026-0015',
            'GS-2026-0014',
            'GS-2026-0013',
            'GS-2026-0012',
            'GS-2026-0011',
            'GS-2026-0010',
            'GS-2026-0009',
        ], array_column($this->listValue($secondPage['orders']), 'number'));

        $this->assertSame(3, $thirdPage['currentPage']);
        $this->assertSame([
            'GS-2026-0008',
            'GS-2026-0007',
            'GS-2026-0006',
            'GS-2026-0005',
            'GS-2026-0004',
            'GS-2026-0003',
            'GS-2026-0002',
            'GS-2026-0001',
        ], array_column($this->listValue($thirdPage['orders']), 'number'));
    }

    public function test_page_numbers_are_clamped_to_the_available_range(): void
    {
        $beyond = $this->authorizedViewData(['page' => 99]);
        $this->assertSame(3, $beyond['currentPage']);
        $this->assertSame('GS-2026-0008', $this->listValue($beyond['orders'])[0]['number']);

        $zero = $this->authorizedViewData(['page' => 0]);
        $this->assertSame(1, $zero['currentPage']);
        $this->assertSame('GS-2026-0024', $this->listValue($zero['orders'])[0]['number']);

        $invalid = $this->authorizedViewData(['page' => 'not-a-page']);
        $this->assertSame(1, $invalid['currentPage']);
    }

    public function test_search_matches_order_numbers_and_customer_names_case_insensitively(): void
    {
        $byNumber = $this->authorizedViewData(['q' => '0024']);
        $this->assertSame('0024', $byNumber['search']);
        $this->assertSame(1, $byNumber['totalOrders']);
        $this->assertSame('GS-2026-0024', $this->listValue($byNumber['orders'])[0]['number']);

        $byCustomer = $this->authorizedViewData(['q' => 'MAYA']);
        $this->assertSame(2, $byCustomer['totalOrders']);
        $this->assertSame(
            ['GS-2026-0024', 'GS-2026-0003'],
            array_column($this->listValue($byCustomer['orders']), 'number'),
        );

        $unmatched = $this->authorizedViewData(['q' => 'zzzz']);
        $this->assertSame(0, $unmatched['totalOrders']);
        $this->assertSame([], $this->listValue($unmatched['orders']));
        $this->assertSame(1, $unmatched['lastPage']);
        $this->assertSame(1, $unmatched['currentPage']);
    }

    public function test_search_matches_an_order_number_that_includes_the_displayed_hash_prefix(): void
    {
        $this->mockViewFactory();

        $response = $this->withSession([
            config('admin.session_key') => true,
        ])->get('/admin/orders?q=%23GS-2026-0024');

        $response->assertOk();
        $response->assertViewIs('admin.orders.index');

        $this->assertSame('GS-2026-0024', $this->viewData['search']);
        $this->assertSame(1, $this->viewData['totalOrders']);
        $this->assertSame('GS-2026-0024', $this->listValue($this->viewData['orders'])[0]['number']);
    }

    public function test_status_filter_matches_the_semantic_status_only(): void
    {
        $data = $this->authorizedViewData(['status' => 'completed']);

        $this->assertSame('completed', $data['activeStatus']);
        $this->assertSame(12, $data['totalOrders']);
        $this->assertSame(2, $data['lastPage']);
        $this->assertSame([
            'GS-2026-0020',
            'GS-2026-0016',
            'GS-2026-0015',
            'GS-2026-0014',
            'GS-2026-0013',
            'GS-2026-0010',
            'GS-2026-0009',
            'GS-2026-0008',
        ], array_column($this->listValue($data['orders']), 'number'));

        $confirmed = $this->authorizedViewData(['status' => 'confirmed']);

        $this->assertSame(4, $confirmed['totalOrders']);
        $this->assertSame(
            ['GS-2026-0023', 'GS-2026-0018', 'GS-2026-0005', 'GS-2026-0003'],
            array_column($this->listValue($confirmed['orders']), 'number'),
        );
    }

    public function test_date_filters_are_inclusive_and_measured_from_the_demo_clock(): void
    {
        // Last 7 days covers 2026-11-09 through 2026-11-15 inclusive.
        $lastSevenDays = $this->authorizedViewData(['date' => '7d']);

        $this->assertSame('7d', $lastSevenDays['activeDate']);
        $this->assertSame(14, $lastSevenDays['totalOrders']);
        $this->assertSame(2, $lastSevenDays['lastPage']);

        $secondPage = $this->authorizedViewData(['date' => '7d', 'page' => 2]);

        $this->assertSame([
            'GS-2026-0016',
            'GS-2026-0015',
            'GS-2026-0014',
            'GS-2026-0013',
            'GS-2026-0012',
            'GS-2026-0001',
        ], array_column($this->listValue($secondPage['orders']), 'number'));

        // Last 30 days covers 2026-10-17 through 2026-11-15 inclusive; every
        // demo order falls inside it.
        $lastThirtyDays = $this->authorizedViewData(['date' => '30d']);

        $this->assertSame('30d', $lastThirtyDays['activeDate']);
        $this->assertSame(24, $lastThirtyDays['totalOrders']);
        $this->assertSame(3, $lastThirtyDays['lastPage']);
    }

    public function test_filters_compose_and_preserve_filter_values_when_paging(): void
    {
        $data = $this->authorizedViewData([
            'status' => 'completed',
            'date' => '7d',
            'page' => 2,
        ]);

        $this->assertSame('completed', $data['activeStatus']);
        $this->assertSame('7d', $data['activeDate']);
        $this->assertSame(5, $data['totalOrders']);
        $this->assertSame(1, $data['lastPage']);
        $this->assertSame(1, $data['currentPage']);
        $this->assertSame(
            ['GS-2026-0020', 'GS-2026-0016', 'GS-2026-0015', 'GS-2026-0014', 'GS-2026-0013'],
            array_column($this->listValue($data['orders']), 'number'),
        );

        $searched = $this->authorizedViewData([
            'q' => 'maya',
            'status' => 'confirmed',
        ]);

        $this->assertSame('maya', $searched['search']);
        $this->assertSame('confirmed', $searched['activeStatus']);
        $this->assertSame(1, $searched['totalOrders']);
        $this->assertSame('GS-2026-0003', $this->listValue($searched['orders'])[0]['number']);
    }

    public function test_unknown_and_non_string_filters_fall_back_to_all(): void
    {
        $data = $this->authorizedViewData([
            'q' => ['not-a-string'],
            'status' => 'not-a-status',
            'date' => 'not-a-date',
            'page' => 'not-a-page',
        ]);

        $this->assertSame('', $data['search']);
        $this->assertSame('all', $data['activeStatus']);
        $this->assertSame('all', $data['activeDate']);
        $this->assertSame(24, $data['totalOrders']);
        $this->assertSame(1, $data['currentPage']);
        $this->assertSame(3, $data['lastPage']);
        $this->assertSame('GS-2026-0024', $this->listValue($data['orders'])[0]['number']);
    }

    public function test_status_and_date_options_include_all_choices(): void
    {
        $data = $this->authorizedViewData();

        $this->assertSame([
            ['label' => 'All', 'value' => 'all'],
            ['label' => 'Pending', 'value' => 'pending'],
            ['label' => 'Confirmed', 'value' => 'confirmed'],
            ['label' => 'Preparing', 'value' => 'preparing'],
            ['label' => 'Shipped', 'value' => 'shipped'],
            ['label' => 'Completed', 'value' => 'completed'],
            ['label' => 'Cancelled', 'value' => 'cancelled'],
        ], $this->listValue($data['statusOptions']));

        $this->assertSame([
            ['label' => 'All', 'value' => 'all'],
            ['label' => 'Last 7 days', 'value' => '7d'],
            ['label' => 'Last 30 days', 'value' => '30d'],
        ], $this->listValue($data['dateOptions']));
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function authorizedResponse(array $query = []): TestResponse
    {
        $this->mockViewFactory();

        $response = $this->withSession([
            config('admin.session_key') => true,
        ])->get(route('admin.orders.index', $query));

        $response->assertOk();
        $response->assertViewIs('admin.orders.index');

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
     * @return array<int, array<string, mixed>>
     */
    private function authorizedRows(): array
    {
        return $this->listValue($this->authorizedViewData()['orders']);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listValue(mixed $value): array
    {
        $value = $value instanceof Collection ? $value->all() : $value;

        $this->assertIsArray($value);

        return $value;
    }

    /**
     * Bind a view factory that records the controller's view data without
     * requiring the frontend-owned Blade template to exist.
     */
    private function mockViewFactory(string $viewName = 'admin.orders.index'): void
    {
        $this->viewData = [];

        $view = Mockery::mock(BladeView::class);
        $view->shouldReceive('name')->andReturn($viewName);
        $view->shouldReceive('gatherData')->andReturnUsing(fn (): array => $this->viewData);
        $view->shouldReceive('render')->andReturn('<html><body>ADMIN ORDERS</body></html>');
        $view->shouldReceive('__toString')->andReturn('<html><body>ADMIN ORDERS</body></html>');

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
