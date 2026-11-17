<?php

namespace Tests\Feature;

use App\Http\Controllers\ShopController;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Mockery;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class ShopDetailTest extends TestCase
{
    public function test_product_detail_presents_catalog_fields_and_stock_detail(): void
    {
        $data = $this->productDetailView('grip-runner-01');

        $product = $data['product'];

        $this->assertSame('grip-runner-01', $product['slug']);
        $this->assertSame('GR-01', $product['sku']);
        $this->assertSame('GRIP RUNNER 01', $product['name']);
        $this->assertSame('Footwear', $product['category']);
        $this->assertSame(489000, $product['price_cents']);
        $this->assertSame('PHP 4,890.00', $product['price']);
        $this->assertSame('PHP 4,890.00', $product['price_formatted']);
        $this->assertSame(12, $product['stock_quantity']);
        $this->assertTrue($product['in_stock']);
        $this->assertSame('IN STOCK', $product['stock_label']);
        $this->assertSame('IN STOCK / 12 AVAILABLE', $product['stock_detail_label']);
    }

    public function test_product_detail_renders_copy_with_blank_line(): void
    {
        $product = $this->productDetailView('grip-runner-01')['product'];

        $this->assertSame(
            "A low-profile runner built for daily distance. Suede and mesh upper, grounded by a sculpted rubber outsole. Designed in Manila for wherever the day takes you.\n\nLow top / suede / rubber / SS26",
            $product['description'],
        );
    }

    public function test_zero_stock_product_detail_reports_out_of_stock(): void
    {
        $product = $this->productDetailView('trail-unit')['product'];

        $this->assertSame(0, $product['stock_quantity']);
        $this->assertFalse($product['in_stock']);
        $this->assertSame('OUT OF STOCK', $product['stock_label']);
        $this->assertSame('OUT OF STOCK', $product['stock_detail_label']);
    }

    public function test_related_products_are_active_same_category_excluding_current_in_sort_order(): void
    {
        $related = $this->productDetailView('grip-runner-01')['related'];

        $this->assertSame(['stance-low', 'trail-unit', 'runners'], $related->pluck('slug')->all());
        $this->assertSame(['Footwear'], $related->pluck('category')->unique()->values()->all());
        $this->assertTrue($related->every(fn (array $product): bool => $product['active'] === true));
        $this->assertSame('SL-02', $related->first()['sku']);
        $this->assertSame('PHP 3,950.00', $related->first()['price_formatted']);
    }

    public function test_related_products_are_limited_to_three(): void
    {
        $this->assertLessThanOrEqual(3, $this->productDetailView('grip-runner-01')['related']->count());
    }

    public function test_category_with_no_other_active_products_has_empty_related_collection(): void
    {
        $related = $this->productDetailView('6-panel-cap')['related'];

        $this->assertTrue($related->isEmpty());
    }

    public function test_inactive_product_detail_returns_not_found(): void
    {
        $this->expectException(NotFoundHttpException::class);

        (new ShopController)->show('archive-tote');
    }

    public function test_unknown_product_detail_returns_not_found(): void
    {
        $this->expectException(NotFoundHttpException::class);

        (new ShopController)->show('does-not-exist');
    }

    public function test_product_detail_route_is_named_and_does_not_shadow_listing(): void
    {
        $this->assertTrue(Route::has('shop.show'));
        $this->assertSame('shop/{slug}', Route::getRoutes()->getByName('shop.show')->uri());
        $this->assertSame('shop', Route::getRoutes()->getByName('shop.index')->uri());
    }

    /**
     * Invoke the controller without rendering the Blade view, which is owned by
     * the frontend task.
     *
     * @return array{product: array<string, mixed>, related: Collection<int, array<string, mixed>>}
     */
    private function productDetailView(string $slug): array
    {
        $viewData = [];

        $view = Mockery::mock(View::class);
        $view->shouldReceive('name')->andReturn('shop.show');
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

        (new ShopController)->show($slug);

        return $viewData;
    }
}
