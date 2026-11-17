<?php

namespace Tests\Feature;

use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Illuminate\View\View as BladeView;
use Mockery;
use Tests\TestCase;

class AdminProductsTest extends TestCase
{
    private const PRODUCT_NAMES = [
        'GRIP RUNNER 01',
        'STANCE LOW',
        'TRAIL UNIT',
        'CARGO PANT',
        'BOX TEE',
        'UTILITY HOODIE',
        '6-PANEL CAP',
        'ARCHIVE TOTE',
        'VAULT 01',
        'RUNNERS',
    ];

    /**
     * @var array<string, mixed>
     */
    private array $viewData = [];

    public function test_guests_are_redirected_to_the_admin_login_page(): void
    {
        $this->get('/admin/products')->assertRedirect('/admin/login');
    }

    public function test_guests_are_redirected_from_the_create_form_to_the_admin_login_page(): void
    {
        $this->get('/admin/products/create')->assertRedirect('/admin/login');
    }

    public function test_products_route_is_named_and_protected_by_admin_auth(): void
    {
        $this->assertTrue(Route::has('admin.products.index'));

        $route = Route::getRoutes()->getByName('admin.products.index');

        $this->assertSame('admin/products', $route->uri());
        $this->assertContains('admin.auth', $route->gatherMiddleware());
    }

    public function test_create_product_route_is_named_and_protected_by_admin_auth(): void
    {
        $this->assertTrue(Route::has('admin.products.create'));

        $route = Route::getRoutes()->getByName('admin.products.create');

        $this->assertSame('admin/products/create', $route->uri());
        $this->assertContains('admin.auth', $route->gatherMiddleware());
    }

    public function test_authenticated_admin_receives_the_blank_create_product_form_data(): void
    {
        $this->mockViewFactory('admin.products.form');

        $response = $this->withSession([
            config('admin.session_key') => true,
        ])->get(route('admin.products.create'));

        $response->assertOk();
        $response->assertViewIs('admin.products.form');

        $this->assertSame('Add Product', $this->viewData['pageTitle']);
        $this->assertSame('ADMIN / MANILA', $this->viewData['meta']);
        $this->assertSame('products', $this->viewData['activeNav']);
        $this->assertSame(
            ['Footwear', 'Apparel', 'Accessories', 'Limited Drops'],
            $this->listValue($this->viewData['categories']),
        );
        $this->assertSame(
            ['ACTIVE', 'INACTIVE'],
            $this->listValue($this->viewData['statusOptions']),
        );
    }

    public function test_authenticated_admin_receives_the_products_view_data(): void
    {
        $response = $this->authorizedResponse();

        $response->assertOk();
        $response->assertViewIs('admin.products.index');

        $this->assertSame('Products', $this->viewData['pageTitle']);
        $this->assertSame('ADMIN / MANILA', $this->viewData['meta']);
        $this->assertSame('products', $this->viewData['activeNav']);
        $this->assertSame('', $this->viewData['search']);
        $this->assertSame('all', $this->viewData['activeCategory']);
        $this->assertSame('all', $this->viewData['activeStatus']);
        $this->assertSame(10, $this->viewData['productCount']);
        $this->assertSame('10 PRODUCTS  /  SHOWING ALL', $this->viewData['footerMeta']);
        $this->assertSame([
            'all' => 10,
            'Footwear' => 4,
            'Apparel' => 3,
            'Accessories' => 2,
            'Limited Drops' => 1,
        ], $this->viewData['filterCounts']);
        $this->assertSame('SORT: / NEWEST →', $this->viewData['mobileSortLabel']);
    }

    public function test_default_table_lists_all_ten_products_in_design_order(): void
    {
        $rows = $this->authorizedRows();

        $this->assertCount(10, $rows);
        $this->assertSame(self::PRODUCT_NAMES, array_column($rows, 'name'));
        $this->assertSame([
            'grip-runner-01',
            'stance-low',
            'trail-unit',
            'cargo-pant',
            'box-tee',
            'utility-hoodie',
            '6-panel-cap',
            'archive-tote',
            'vault-01',
            'runners',
        ], array_column($rows, 'slug'));
    }

    public function test_catalog_values_are_authoritative_for_prices_and_stock(): void
    {
        $rows = $this->rowsBySlug($this->authorizedRows());

        $this->assertSame('PHP 6,500.00', $rows['vault-01']['price']);
        $this->assertSame(650000, $rows['vault-01']['price_cents']);
        $this->assertSame(5, $rows['vault-01']['stock_quantity']);

        $this->assertSame(14, $rows['runners']['stock_quantity']);
        $this->assertSame(15, $rows['cargo-pant']['stock_quantity']);
        $this->assertSame(10, $rows['utility-hoodie']['stock_quantity']);
        $this->assertSame(30, $rows['6-panel-cap']['stock_quantity']);

        $this->assertSame('PHP 1,890.00', $rows['archive-tote']['price']);
        $this->assertSame(189000, $rows['archive-tote']['price_cents']);
        $this->assertSame(7, $rows['archive-tote']['stock_quantity']);
        $this->assertFalse($rows['archive-tote']['is_active']);
    }

    public function test_status_and_action_labels_follow_activity_and_stock(): void
    {
        $rows = $this->rowsBySlug($this->authorizedRows());

        $this->assertSame('Active / Out of Stock', $rows['trail-unit']['status_label']);
        $this->assertSame('EDIT / DEACTIVATE', $rows['trail-unit']['actions_label']);
        $this->assertSame('DEACTIVATE', $rows['trail-unit']['secondary_action']);
        $this->assertTrue($rows['trail-unit']['is_active']);
        $this->assertSame(0, $rows['trail-unit']['stock_quantity']);

        $this->assertSame('Inactive', $rows['archive-tote']['status_label']);
        $this->assertSame('EDIT / DELETE', $rows['archive-tote']['actions_label']);
        $this->assertSame('DELETE', $rows['archive-tote']['secondary_action']);

        $this->assertSame('Active', $rows['grip-runner-01']['status_label']);
        $this->assertSame('EDIT / DELETE', $rows['grip-runner-01']['actions_label']);
        $this->assertSame('DELETE', $rows['grip-runner-01']['secondary_action']);
        $this->assertTrue($rows['grip-runner-01']['is_active']);
    }

    public function test_secondary_action_is_deactivate_only_for_active_zero_stock_products(): void
    {
        $rows = $this->rowsBySlug($this->authorizedRows());

        $deactivateSlugs = array_keys(array_filter(
            $rows,
            fn (array $row): bool => $row['secondary_action'] === 'DEACTIVATE',
        ));

        $this->assertSame(['trail-unit'], $deactivateSlugs);
        $this->assertSame('DELETE', $rows['archive-tote']['secondary_action']);
        $this->assertSame(7, $rows['archive-tote']['stock_quantity']);
    }

    public function test_search_is_case_insensitive_and_reports_a_filtered_footer(): void
    {
        $data = $this->authorizedViewData(['q' => 'RuNnEr']);

        $this->assertSame('RuNnEr', $data['search']);
        $this->assertSame(2, $data['productCount']);
        $this->assertSame('2 PRODUCTS  /  SHOWING FILTERED', $data['footerMeta']);
        $this->assertSame(
            ['grip-runner-01', 'runners'],
            array_column($this->listValue($data['products']), 'slug'),
        );

        $unmatched = $this->authorizedViewData(['q' => 'zzzz']);

        $this->assertSame([], $this->listValue($unmatched['products']));
        $this->assertSame(0, $unmatched['productCount']);
        $this->assertSame('0 PRODUCTS  /  SHOWING FILTERED', $unmatched['footerMeta']);
        $this->assertSame(10, $unmatched['filterCounts']['all']);
    }

    public function test_category_filter_lists_every_matching_product(): void
    {
        $data = $this->authorizedViewData(['category' => 'Footwear']);

        $this->assertSame('Footwear', $data['activeCategory']);
        $this->assertSame(4, $data['productCount']);
        $this->assertSame('4 PRODUCTS  /  SHOWING FILTERED', $data['footerMeta']);
        $this->assertSame(
            ['grip-runner-01', 'stance-low', 'trail-unit', 'runners'],
            array_column($this->listValue($data['products']), 'slug'),
        );

        // Filter counts stay on the whole catalog: Accessories totals both
        // items, the inactive ARCHIVE TOTE included.
        $this->assertSame(10, $data['filterCounts']['all']);
        $this->assertSame(2, $data['filterCounts']['Accessories']);
    }

    public function test_status_filter_separates_active_and_inactive_products(): void
    {
        $inactive = $this->authorizedViewData(['status' => 'inactive']);
        $inactiveRows = $this->listValue($inactive['products']);

        $this->assertSame('inactive', $inactive['activeStatus']);
        $this->assertSame(1, $inactive['productCount']);
        $this->assertSame('ARCHIVE TOTE', $inactiveRows[0]['name']);

        // Active includes the zero-stock TRAIL UNIT.
        $active = $this->authorizedViewData(['status' => 'active']);

        $this->assertSame(9, $active['productCount']);
        $this->assertSame('9 PRODUCTS  /  SHOWING FILTERED', $active['footerMeta']);

        $activeSlugs = array_column($this->listValue($active['products']), 'slug');

        $this->assertContains('trail-unit', $activeSlugs);
        $this->assertNotContains('archive-tote', $activeSlugs);
    }

    public function test_filters_combine_in_catalog_order(): void
    {
        $data = $this->authorizedViewData([
            'q' => 'runner',
            'category' => 'Footwear',
            'status' => 'active',
        ]);

        $this->assertSame('runner', $data['search']);
        $this->assertSame('Footwear', $data['activeCategory']);
        $this->assertSame('active', $data['activeStatus']);
        $this->assertSame(2, $data['productCount']);
        $this->assertSame('2 PRODUCTS  /  SHOWING FILTERED', $data['footerMeta']);
        $this->assertSame(
            ['grip-runner-01', 'runners'],
            array_column($this->listValue($data['products']), 'slug'),
        );
    }

    public function test_category_and_status_options_include_all(): void
    {
        $data = $this->authorizedViewData();

        $this->assertSame([
            ['label' => 'All', 'value' => 'all'],
            ['label' => 'Footwear', 'value' => 'Footwear'],
            ['label' => 'Apparel', 'value' => 'Apparel'],
            ['label' => 'Accessories', 'value' => 'Accessories'],
            ['label' => 'Limited Drops', 'value' => 'Limited Drops'],
        ], $this->listValue($data['categories']));

        $this->assertSame([
            ['label' => 'All', 'value' => 'all'],
            ['label' => 'Active', 'value' => 'active'],
            ['label' => 'Inactive', 'value' => 'inactive'],
        ], $this->listValue($data['statusOptions']));
    }

    public function test_unknown_filters_fall_back_to_the_default_listing(): void
    {
        // Unknown category and status values are ignored rather than trusted;
        // an unmatched search term still filters down to an empty result.
        $data = $this->authorizedViewData([
            'q' => ['not-a-string'],
            'category' => 'Not A Category',
            'status' => 'not-a-status',
        ]);

        $this->assertSame('', $data['search']);
        $this->assertSame('all', $data['activeCategory']);
        $this->assertSame('all', $data['activeStatus']);
        $this->assertSame(10, $data['productCount']);
        $this->assertSame('10 PRODUCTS  /  SHOWING ALL', $data['footerMeta']);
    }

    public function test_customer_listing_order_and_count_are_unchanged(): void
    {
        $response = $this->get('/shop');

        $response->assertOk();
        $response->assertSee('09 PRODUCTS / 04 CATEGORIES');
        $response->assertSeeInOrder([
            'GRIP RUNNER 01',
            'STANCE LOW',
            'TRAIL UNIT',
            'CARGO PANT',
            'BOX TEE',
            'UTILITY HOODIE',
            '6-PANEL CAP',
            'VAULT 01',
            'RUNNERS',
        ]);
        $response->assertDontSee('ARCHIVE TOTE');
    }

    public function test_customer_related_products_keep_their_order(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();
        $response->assertSeeInOrder(['STANCE LOW', 'TRAIL UNIT', 'RUNNERS']);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function authorizedResponse(array $query = []): TestResponse
    {
        $this->mockViewFactory();

        $response = $this->withSession([
            config('admin.session_key') => true,
        ])->get(route('admin.products.index', $query));

        $response->assertOk();
        $response->assertViewIs('admin.products.index');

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
        return $this->listValue($this->authorizedViewData()['products']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, array<string, mixed>>
     */
    private function rowsBySlug(array $rows): array
    {
        return array_column($rows, null, 'slug');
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
    private function mockViewFactory(string $viewName = 'admin.products.index'): void
    {
        $this->viewData = [];

        $view = Mockery::mock(BladeView::class);
        $view->shouldReceive('name')->andReturn($viewName);
        $view->shouldReceive('gatherData')->andReturnUsing(fn (): array => $this->viewData);
        $view->shouldReceive('render')->andReturn('<html><body>ADMIN PRODUCTS</body></html>');
        $view->shouldReceive('__toString')->andReturn('<html><body>ADMIN PRODUCTS</body></html>');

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
