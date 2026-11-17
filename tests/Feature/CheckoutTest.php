<?php

namespace Tests\Feature;

use App\Http\Controllers\CheckoutController;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    /**
     * Demo cart seeded by the first cart visit in CartController.
     *
     * @var array<string, int>
     */
    private const SEEDED_CART = [
        'grip-runner-01' => 1,
        'box-tee' => 2,
        '6-panel-cap' => 1,
    ];

    private Store $sessionStore;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sessionStore = $this->app['session']->driver();
    }

    public function test_checkout_presents_the_session_cart_lines_and_totals(): void
    {
        $this->sessionStore->put('cart', self::SEEDED_CART);
        $this->sessionStore->put('cart_seeded', true);

        $data = $this->checkoutView();

        $this->assertSame(
            ['grip-runner-01', 'box-tee', '6-panel-cap'],
            $data['items']->pluck('slug')->all(),
        );
        $this->assertSame(3, $data['itemCount']);
        $this->assertSame(906000, $data['subtotal_cents']);
        $this->assertSame(906000, $data['total_cents']);
        $this->assertSame('PHP 9,060.00', $data['subtotal']);
        $this->assertSame('PHP 9,060.00', $data['total']);
    }

    public function test_checkout_lines_are_decorated_from_the_active_catalog(): void
    {
        $this->sessionStore->put('cart', self::SEEDED_CART);

        $boxTee = $this->checkoutView()['items']->firstWhere('slug', 'box-tee');

        $this->assertSame('BOX TEE', $boxTee['name']);
        $this->assertSame('Apparel', $boxTee['category']);
        $this->assertSame(149000, $boxTee['price_cents']);
        $this->assertSame('PHP 1,490.00', $boxTee['price_formatted']);
        $this->assertSame(2, $boxTee['quantity']);
        $this->assertSame(22, $boxTee['stock']);
        $this->assertTrue($boxTee['in_stock']);
        $this->assertNull($boxTee['image']);
        $this->assertSame(298000, $boxTee['line_total_cents']);
        $this->assertSame('PHP 2,980.00', $boxTee['line_total_formatted']);
    }

    public function test_empty_cart_redirects_to_the_cart_page_without_reseeding(): void
    {
        $this->sessionStore->put('cart', []);
        $this->sessionStore->put('cart_seeded', true);

        $response = $this->get('/checkout');

        $response->assertRedirect(route('cart.index'));
        $this->assertSame([], $this->sessionStore->get('cart'));
        $this->assertTrue($this->sessionStore->get('cart_seeded'));
    }

    public function test_absent_cart_redirects_to_the_cart_page_without_seeding_the_demo_cart(): void
    {
        $response = $this->get('/checkout');

        $response->assertRedirect(route('cart.index'));
        $this->assertNull($this->sessionStore->get('cart'));
        $this->assertNull($this->sessionStore->get('cart_seeded'));
    }

    public function test_cart_lines_that_are_not_checkoutable_redirect_to_the_cart_page(): void
    {
        $this->sessionStore->put('cart', [
            'archive-tote' => 1,
            'unknown-product' => 2,
        ]);
        $this->sessionStore->put('cart_seeded', true);

        $this->get('/checkout')->assertRedirect(route('cart.index'));
    }

    public function test_untrusted_session_quantities_are_ignored_and_prices_come_from_the_catalog(): void
    {
        $this->sessionStore->put('cart', [
            'box-tee' => '2',
            '6-panel-cap' => -1,
            'grip-runner-01' => 1,
        ]);

        $data = $this->checkoutView();

        $this->assertSame(['grip-runner-01'], $data['items']->pluck('slug')->all());
        $this->assertSame(1, $data['itemCount']);
        $this->assertSame('PHP 4,890.00', $data['total']);
    }

    public function test_checkout_route_is_named_and_does_not_shadow_cart_or_shop_paths(): void
    {
        $route = Route::getRoutes()->getByName('checkout.index');

        $this->assertNotNull($route);
        $this->assertSame('checkout', $route->uri());
        $this->assertContains('GET', $route->methods());
        $this->assertSame('cart', Route::getRoutes()->getByName('cart.index')->uri());
        $this->assertSame('shop/{slug}', Route::getRoutes()->getByName('shop.show')->uri());
    }

    /**
     * Invoke the controller without rendering the Blade view, which is owned by
     * the frontend task.
     *
     * @return array<string, mixed>
     */
    private function checkoutView(): array
    {
        $viewData = [];

        $view = Mockery::mock(View::class);
        $view->shouldReceive('name')->andReturn('checkout.index');
        $view->shouldReceive('getData')->andReturnUsing(function () use (&$viewData): array {
            return $viewData;
        });

        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('make')
            ->andReturnUsing(function (string $name, array $data = []) use ($view, &$viewData): View {
                $this->assertSame('checkout.index', $name);

                $viewData = $data;

                return $view;
            });

        $this->app->instance('view', $factory);

        $request = Request::create('/checkout', 'GET');
        $request->setLaravelSession($this->sessionStore);

        (new CheckoutController)->index($request);

        return $viewData;
    }
}
