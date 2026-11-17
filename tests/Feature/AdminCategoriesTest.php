<?php

namespace Tests\Feature;

use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Illuminate\View\View as BladeView;
use Mockery;
use Tests\TestCase;

class AdminCategoriesTest extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $viewData = [];

    public function test_guests_are_redirected_to_the_admin_login_page(): void
    {
        $this->get('/admin/categories')->assertRedirect('/admin/login');
    }

    public function test_categories_route_is_named_and_protected_by_admin_auth(): void
    {
        $this->assertTrue(Route::has('admin.categories.index'));

        $route = Route::getRoutes()->getByName('admin.categories.index');

        $this->assertContains('GET', $route->methods());
        $this->assertNotContains('POST', $route->methods());
        $this->assertSame('admin/categories', $route->uri());
        $this->assertContains('admin.auth', $route->gatherMiddleware());
    }

    public function test_authenticated_admin_categories_page_renders_with_admin_chrome(): void
    {
        $response = $this->authorizedResponse();

        $response->assertOk();
        $response->assertViewIs('admin.categories.index');

        $this->assertSame('Categories', $this->viewData['pageTitle']);
        $this->assertSame('ADMIN / MANILA', $this->viewData['meta']);
        $this->assertSame('categories', $this->viewData['activeNav']);
    }

    public function test_categories_are_listed_in_catalog_order_with_all_product_counts(): void
    {
        $this->authorizedResponse();

        $this->assertSame([
            ['name' => 'Footwear', 'slug' => 'footwear', 'product_count' => 4],
            ['name' => 'Apparel', 'slug' => 'apparel', 'product_count' => 3],
            ['name' => 'Accessories', 'slug' => 'accessories', 'product_count' => 2],
            ['name' => 'Limited Drops', 'slug' => 'limited-drops', 'product_count' => 1],
        ], $this->listValue($this->viewData['categories']));
    }

    public function test_inactive_products_still_count_towards_their_category(): void
    {
        $this->authorizedResponse();

        $categories = array_column($this->listValue($this->viewData['categories']), null, 'slug');

        // ARCHIVE TOTE is inactive but still assigned to Accessories.
        $this->assertSame(2, $categories['accessories']['product_count']);
    }

    private function authorizedResponse(): TestResponse
    {
        $this->mockViewFactory();

        $response = $this->withSession([
            config('admin.session_key') => true,
        ])->get(route('admin.categories.index'));

        $response->assertOk();
        $response->assertViewIs('admin.categories.index');

        return $response;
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
    private function mockViewFactory(): void
    {
        $this->viewData = [];

        $view = Mockery::mock(BladeView::class);
        $view->shouldReceive('name')->andReturn('admin.categories.index');
        $view->shouldReceive('gatherData')->andReturnUsing(fn (): array => $this->viewData);
        $view->shouldReceive('render')->andReturn('<html><body>ADMIN CATEGORIES</body></html>');
        $view->shouldReceive('__toString')->andReturn('<html><body>ADMIN CATEGORIES</body></html>');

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
