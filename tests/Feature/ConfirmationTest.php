<?php

namespace Tests\Feature;

use App\Http\Controllers\ConfirmationController;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;

class ConfirmationTest extends TestCase
{
    /**
     * Data passed to the confirmation view by the last controller call.
     *
     * @var array<string, mixed>
     */
    private array $viewData = [];

    public function test_confirmation_page_returns_ok_without_a_session_cart(): void
    {
        $this->mockConfirmationView();

        $response = $this->withSession([
            'cart' => [],
            'cart_seeded' => true,
        ])->get('/confirmation');

        $response->assertOk();
        $this->assertArrayHasKey('order', $this->viewData);
        $this->assertSame([], session('cart'));
    }

    public function test_confirmation_presents_the_design_demo_order_details(): void
    {
        $order = $this->confirmationView()['order'];

        $this->assertSame('GS-2026-0001', $order['number']);
        $this->assertSame('Pending', $order['status']);
        $this->assertSame([
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'phone' => '+63 917 000 0000',
            'address' => '123 Mabini St, Makati City',
        ], $order['customer']);
        $this->assertSame([
            'method' => 'Cash on Delivery',
            'status_line' => 'Status: Pending',
            'placed_line' => 'Placed: November 12, 2026',
            'demo_line' => 'Demo copy — no email sent',
        ], $order['payment']);
        $this->assertSame(
            'DEMO COPY — NO EMAIL WAS SENT. KEEP YOUR ORDER NUMBER FOR THIS SAMPLE.',
            $order['note'],
        );
    }

    public function test_confirmation_items_are_snapshotted_from_the_catalog_in_centavos(): void
    {
        $items = $this->confirmationView()['order']['items'];

        $this->assertSame(
            ['grip-runner-01', 'box-tee', '6-panel-cap'],
            array_column($items, 'slug'),
        );

        $lines = array_map(fn (array $item): array => [
            $item['name'],
            $item['price_cents'],
            $item['price'],
            $item['quantity'],
            $item['line_total_cents'],
            $item['line_total'],
        ], $items);

        $this->assertSame([
            ['GRIP RUNNER 01', 489000, 'PHP 4,890.00', 1, 489000, 'PHP 4,890.00'],
            ['BOX TEE', 149000, 'PHP 1,490.00', 2, 298000, 'PHP 2,980.00'],
            ['6-PANEL CAP', 119000, 'PHP 1,190.00', 1, 119000, 'PHP 1,190.00'],
        ], $lines);

        foreach ($items as $item) {
            $this->assertIsInt($item['price_cents']);
            $this->assertIsInt($item['line_total_cents']);
            $this->assertSame($item['price_cents'] * $item['quantity'], $item['line_total_cents']);
        }
    }

    public function test_confirmation_total_is_the_sum_of_the_item_line_totals(): void
    {
        $order = $this->confirmationView()['order'];

        $this->assertSame(906000, $order['total_cents']);
        $this->assertSame('PHP 9,060.00', $order['total']);
        $this->assertSame(
            array_sum(array_column($order['items'], 'line_total_cents')),
            $order['total_cents'],
        );
    }

    public function test_confirmation_route_is_named_and_leaves_existing_routes_unchanged(): void
    {
        $route = Route::getRoutes()->getByName('confirmation.index');

        $this->assertNotNull($route);
        $this->assertSame('confirmation', $route->uri());
        $this->assertContains('GET', $route->methods());
        $this->assertSame(url('/confirmation'), route('confirmation.index'));

        $this->assertSame('cart', Route::getRoutes()->getByName('cart.index')->uri());
        $this->assertSame('checkout', Route::getRoutes()->getByName('checkout.index')->uri());
        $this->assertSame('shop/{slug}', Route::getRoutes()->getByName('shop.show')->uri());
    }

    /**
     * Invoke the controller without rendering the Blade view, which is owned by
     * the frontend task.
     *
     * @return array<string, mixed>
     */
    private function confirmationView(): array
    {
        $this->mockConfirmationView();

        (new ConfirmationController)->index();

        return $this->viewData;
    }

    private function mockConfirmationView(): void
    {
        $view = Mockery::mock(View::class);
        $view->shouldReceive('name')->andReturn('confirmation.index');
        $view->shouldReceive('render')->andReturn('confirmation page');
        $view->shouldReceive('getData')->andReturnUsing(fn (): array => $this->viewData);

        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('share')->andReturnNull();
        $factory->shouldReceive('make')
            ->andReturnUsing(function (string $name, array $data = []) use ($view): View {
                $this->assertSame('confirmation.index', $name);
                $this->viewData = $data;

                return $view;
            });

        $this->app->instance('view', $factory);
    }
}
