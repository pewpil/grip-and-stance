<?php

namespace Tests\Feature;

use App\Http\Controllers\ShopController;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;

class ShopListingTest extends TestCase
{
    public function test_default_listing_shows_only_active_products_in_design_order(): void
    {
        $view = $this->shopView();
        $data = $view->getData();
        $products = $data['products'];

        $this->assertSame('shop.index', $view->name());
        $this->assertSame([
            'grip-runner-01',
            'stance-low',
            'trail-unit',
            'cargo-pant',
            'box-tee',
            'utility-hoodie',
            '6-panel-cap',
            'vault-01',
            'runners',
        ], $products->pluck('slug')->all());
        $this->assertNotContains('archive-tote', $products->pluck('slug')->all());
        $this->assertSame(9, $data['resultCount']);
        $this->assertSame('09 PRODUCTS / 04 CATEGORIES', $data['listingMeta']);
        $this->assertSame('SHOWING ALL', $data['resultsMeta']);
        $this->assertSame('', $data['search']);
        $this->assertSame('all', $data['activeCategory']);
        $this->assertSame('featured', $data['sort']);
        $this->assertSame('SORT: PRICE LOW → HIGH', $data['sortLabel']);
        $this->assertSame([
            'all' => 9,
            'Footwear' => 4,
            'Apparel' => 3,
            'Accessories' => 1,
            'Limited Drops' => 1,
        ], $data['filterCounts']);
        $this->assertSame([
            'Footwear' => 4,
            'Apparel' => 3,
            'Accessories' => 1,
            'Limited Drops' => 1,
        ], $data['categories']->pluck('count', 'name')->all());
    }

    public function test_products_include_formatted_price_and_stock_state(): void
    {
        $products = $this->shopView()->getData()['products'];

        $gripRunner = $products->firstWhere('slug', 'grip-runner-01');

        $this->assertSame(489000, $gripRunner['price_cents']);
        $this->assertSame('PHP 4,890.00', $gripRunner['price']);
        $this->assertSame('PHP 4,890.00', $gripRunner['price_formatted']);
        $this->assertSame(12, $gripRunner['stock_quantity']);
        $this->assertTrue($gripRunner['in_stock']);
        $this->assertSame('IN STOCK', $gripRunner['stock_label']);

        $trailUnit = $products->firstWhere('slug', 'trail-unit');

        $this->assertTrue($trailUnit['active']);
        $this->assertSame(0, $trailUnit['stock_quantity']);
        $this->assertFalse($trailUnit['in_stock']);
        $this->assertSame('OUT OF STOCK', $trailUnit['stock_label']);
    }

    public function test_search_is_case_insensitive_and_filters_active_products(): void
    {
        $data = $this->shopView(['q' => 'runner'])->getData();

        $this->assertSame(['grip-runner-01', 'runners'], $data['products']->pluck('slug')->all());
        $this->assertSame(2, $data['resultCount']);
        $this->assertSame('02 PRODUCTS / 01 CATEGORY', $data['listingMeta']);
        $this->assertSame('SHOWING FILTERED', $data['resultsMeta']);
        $this->assertSame('runner', $data['search']);
    }

    public function test_category_filter_and_price_sort_work_together(): void
    {
        $data = $this->shopView([
            'category' => 'Footwear',
            'sort' => 'price_asc',
        ])->getData();

        $this->assertSame(
            ['runners', 'stance-low', 'grip-runner-01', 'trail-unit'],
            $data['products']->pluck('slug')->all(),
        );
        $this->assertSame('Footwear', $data['activeCategory']);
        $this->assertSame('price_asc', $data['sort']);
        $this->assertSame('SORT: PRICE LOW → HIGH', $data['sortLabel']);
        $this->assertSame('04 PRODUCTS / 01 CATEGORY', $data['listingMeta']);
        $this->assertSame('SHOWING FILTERED', $data['resultsMeta']);

        $descending = $this->shopView([
            'category' => 'Footwear',
            'sort' => 'price_desc',
        ])->getData();

        $this->assertSame(
            ['trail-unit', 'grip-runner-01', 'stance-low', 'runners'],
            $descending['products']->pluck('slug')->all(),
        );
        $this->assertSame('SORT: PRICE HIGH → LOW', $descending['sortLabel']);
    }

    public function test_inactive_products_are_hidden_even_when_their_category_is_selected(): void
    {
        $data = $this->shopView(['category' => 'Accessories'])->getData();

        $this->assertSame(['6-panel-cap'], $data['products']->pluck('slug')->all());
        $this->assertSame(1, $data['resultCount']);
        $this->assertSame(1, $data['filterCounts']['Accessories']);
    }

    public function test_empty_result_uses_plural_category_label(): void
    {
        $data = $this->shopView(['q' => 'zzzz'])->getData();

        $this->assertSame(0, $data['resultCount']);
        $this->assertSame('00 PRODUCTS / 00 CATEGORIES', $data['listingMeta']);
    }

    public function test_invalid_filters_fall_back_to_the_default_listing(): void
    {
        $data = $this->shopView([
            'q' => ['not-a-string'],
            'category' => 'Not A Category',
            'sort' => 'not-a-sort',
        ])->getData();

        $this->assertSame(9, $data['resultCount']);
        $this->assertSame('all', $data['activeCategory']);
        $this->assertSame('featured', $data['sort']);
        $this->assertSame('SHOWING ALL', $data['resultsMeta']);
    }

    public function test_shop_route_is_named(): void
    {
        $this->assertTrue(Route::has('shop.index'));
        $this->assertSame('shop', Route::getRoutes()->getByName('shop.index')->uri());
    }

    /**
     * Invoke the controller without rendering the Blade view, which is owned by
     * the frontend task.
     *
     * @param  array<string, mixed>  $query
     */
    private function shopView(array $query = []): View
    {
        $viewData = [];

        $view = Mockery::mock(View::class);
        $view->shouldReceive('name')->andReturn('shop.index');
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

        return (new ShopController)->index(Request::create('/shop', 'GET', $query));
    }
}
