<?php

namespace Tests\Feature;

use App\Http\Controllers\CartController;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;

class CartTest extends TestCase
{
    private Store $sessionStore;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sessionStore = $this->app['session']->driver();
    }

    public function test_first_cart_visit_seeds_the_design_demo_cart(): void
    {
        $data = $this->cartView();

        $this->assertSame(
            ['grip-runner-01', 'box-tee', '6-panel-cap'],
            $data['items']->pluck('slug')->all(),
        );
        $this->assertSame(3, $data['itemCount']);
        $this->assertSame(4, $data['unitCount']);
        $this->assertSame(906000, $data['subtotal_cents']);
        $this->assertSame(906000, $data['total_cents']);
        $this->assertSame('PHP 9,060.00', $data['subtotal']);
        $this->assertSame('PHP 9,060.00', $data['total']);
        $this->assertSame([
            'grip-runner-01' => 1,
            'box-tee' => 2,
            '6-panel-cap' => 1,
        ], $this->sessionStore->get('cart'));
        $this->assertTrue($this->sessionStore->get('cart_seeded'));
    }

    public function test_cart_lines_are_decorated_from_the_active_catalog(): void
    {
        $items = $this->cartView()['items'];

        $gripRunner = $items->firstWhere('slug', 'grip-runner-01');
        $boxTee = $items->firstWhere('slug', 'box-tee');
        $cap = $items->firstWhere('slug', '6-panel-cap');

        $this->assertSame('GRIP RUNNER 01', $gripRunner['name']);
        $this->assertSame('Footwear', $gripRunner['category']);
        $this->assertSame(489000, $gripRunner['price_cents']);
        $this->assertSame('PHP 4,890.00', $gripRunner['price']);
        $this->assertSame('PHP 4,890.00', $gripRunner['price_formatted']);
        $this->assertSame(12, $gripRunner['stock']);
        $this->assertTrue($gripRunner['in_stock']);
        $this->assertNull($gripRunner['image']);
        $this->assertSame(1, $gripRunner['quantity']);
        $this->assertSame(489000, $gripRunner['line_total_cents']);
        $this->assertSame('PHP 4,890.00', $gripRunner['line_total_formatted']);

        $this->assertSame(2, $boxTee['quantity']);
        $this->assertSame('PHP 1,490.00', $boxTee['price_formatted']);
        $this->assertSame(298000, $boxTee['line_total_cents']);
        $this->assertSame('PHP 2,980.00', $boxTee['line_total_formatted']);

        $this->assertSame('Accessories', $cap['category']);
        $this->assertSame('PHP 1,190.00', $cap['line_total_formatted']);
    }

    public function test_cart_persists_across_refreshes(): void
    {
        $this->cartView();

        $data = $this->cartView();

        $this->assertSame(3, $data['itemCount']);
        $this->assertSame('PHP 9,060.00', $data['total']);
    }

    public function test_active_products_outside_the_seed_are_included_and_inactive_products_are_excluded(): void
    {
        $this->sessionStore->put('cart', [
            'box-tee' => 1,
            'archive-tote' => 1,
            'unknown-product' => 4,
        ]);
        $this->sessionStore->put('cart_seeded', true);

        $data = $this->cartView();

        $this->assertSame(['box-tee'], $data['items']->pluck('slug')->all());
        $this->assertSame(1, $data['itemCount']);
        $this->assertSame('PHP 1,490.00', $data['total']);
    }

    public function test_updating_a_quantity_recalculates_the_cart_totals(): void
    {
        $this->cartView();

        $request = Request::create('/cart/box-tee', 'PATCH', ['quantity' => 4]);
        $request->setLaravelSession($this->sessionStore);

        $response = (new CartController)->update($request, 'box-tee');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('cart.index'), $response->getTargetUrl());
        $this->assertSame(4, $this->sessionStore->get('cart')['box-tee']);

        $data = $this->cartView();

        $this->assertSame(4, $data['items']->firstWhere('slug', 'box-tee')['quantity']);
        $this->assertSame(3, $data['itemCount']);
        $this->assertSame(6, $data['unitCount']);
        $this->assertSame('PHP 12,040.00', $data['subtotal']);
        $this->assertSame('PHP 12,040.00', $data['total']);
    }

    public function test_quantity_must_be_a_positive_integer_within_stock(): void
    {
        $this->patch('/cart/box-tee', ['quantity' => 0])
            ->assertSessionHasErrors('quantity');

        $this->patch('/cart/box-tee', ['quantity' => 23])
            ->assertSessionHasErrors('quantity');

        $this->patch('/cart/box-tee', ['quantity' => 'two'])
            ->assertSessionHasErrors('quantity');

        $this->patch('/cart/trail-unit', ['quantity' => 1])
            ->assertSessionHasErrors('quantity');
    }

    public function test_inactive_and_unknown_products_cannot_be_updated(): void
    {
        $this->patch('/cart/archive-tote', ['quantity' => 1])->assertNotFound();
        $this->patch('/cart/does-not-exist', ['quantity' => 1])->assertNotFound();
    }

    public function test_removing_every_line_leaves_an_empty_cart_without_reseeding(): void
    {
        $this->cartView();

        $controller = new CartController;

        $controller->remove('grip-runner-01');
        $controller->remove('box-tee');
        $controller->remove('6-panel-cap');

        $data = $this->cartView();

        $this->assertTrue($data['items']->isEmpty());
        $this->assertSame(0, $data['itemCount']);
        $this->assertSame(0, $data['subtotal_cents']);
        $this->assertSame(0, $data['total_cents']);
        $this->assertSame('PHP 0.00', $data['subtotal']);
        $this->assertSame('PHP 0.00', $data['total']);
        $this->assertSame([], $this->sessionStore->get('cart'));
        $this->assertTrue($this->sessionStore->get('cart_seeded'));
    }

    public function test_cart_routes_are_named(): void
    {
        $this->assertSame('cart', Route::getRoutes()->getByName('cart.index')->uri());
        $this->assertSame('cart/{slug}', Route::getRoutes()->getByName('cart.update')->uri());
        $this->assertSame('cart/{slug}', Route::getRoutes()->getByName('cart.remove')->uri());
        $this->assertContains('PATCH', Route::getRoutes()->getByName('cart.update')->methods());
        $this->assertContains('DELETE', Route::getRoutes()->getByName('cart.remove')->methods());
    }

    public function test_cart_route_seeds_the_session_on_the_first_visit(): void
    {
        $view = Mockery::mock(View::class);
        $view->shouldReceive('render')->andReturn('cart');

        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('share')->andReturnNull();
        $factory->shouldReceive('make')->andReturn($view);

        $this->app->instance('view', $factory);

        $this->get('/cart')->assertOk();

        $this->assertSame([
            'grip-runner-01' => 1,
            'box-tee' => 2,
            '6-panel-cap' => 1,
        ], session('cart'));
        $this->assertTrue(session('cart_seeded'));
    }

    /**
     * Invoke the controller without rendering the Blade view, which is owned by
     * the frontend task.
     *
     * @return array<string, mixed>
     */
    private function cartView(): array
    {
        $viewData = [];

        $view = Mockery::mock(View::class);
        $view->shouldReceive('name')->andReturn('cart.index');
        $view->shouldReceive('getData')->andReturnUsing(function () use (&$viewData): array {
            return $viewData;
        });

        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('make')
            ->andReturnUsing(function (string $name, array $data = []) use ($view, &$viewData): View {
                $viewData = $data;

                return $view;
            });

        $this->app->instance('view', $factory);

        $request = Request::create('/cart', 'GET');
        $request->setLaravelSession($this->sessionStore);

        (new CartController)->index($request);

        return $viewData;
    }
}
