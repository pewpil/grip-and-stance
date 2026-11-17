<?php

namespace Tests\Feature;

use Illuminate\Support\Collection;
use Tests\TestCase;

class AdminOverviewTest extends TestCase
{
    private const DEMO_EMAIL = 'admin@gripandstance.test';

    private const DEMO_PASSWORD = 'demo1234';

    public function test_guests_are_redirected_to_the_admin_login_page(): void
    {
        $this->get(route('admin.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_admin_receives_the_overview_view_data(): void
    {
        $response = $this->withSession([
            config('admin.session_key') => true,
        ])->get(route('admin.index'));

        $response->assertOk();
        $response->assertViewIs('admin.overview');

        $this->assertSame('Overview', $response->viewData('pageTitle'));
        $this->assertSame('ADMIN / MANILA', $response->viewData('meta'));
        $this->assertSame('overview', $response->viewData('activeNav'));

        $this->assertSame([
            ['label' => 'TOTAL PRODUCTS', 'value' => '10', 'meta' => 'ALL RECORDS', 'value_size' => 18],
            ['label' => 'TOTAL ORDERS', 'value' => '24', 'meta' => 'INCL. CANCELLED', 'value_size' => 18],
            ['label' => 'PENDING ORDERS', 'value' => '3', 'meta' => 'AWAITING REVIEW', 'value_size' => 18],
            ['label' => 'COMPLETED ORDERS', 'value' => '12', 'meta' => 'FULFILLED', 'value_size' => 18],
            ['label' => 'TOTAL CUSTOMERS', 'value' => '18', 'meta' => 'UNIQUE EMAILS', 'value_size' => 18],
            ['label' => 'TOTAL SALES', 'value' => 'PHP 184,200.00', 'meta' => 'COMPLETED ONLY', 'value_size' => 14],
        ], $this->viewList($response->viewData('summaryCards')));

        $this->assertSame([
            ['number' => 'GS-2026-0024', 'customer' => 'Maya Santos', 'date' => 'Nov 13, 10:42', 'total' => 'PHP 9,060.00', 'payment' => 'Cash on Delivery', 'status' => 'Pending'],
            ['number' => 'GS-2026-0023', 'customer' => 'Maria Santos', 'date' => 'Nov 13, 09:18', 'total' => 'PHP 4,890.00', 'payment' => 'E-Wallet', 'status' => 'Confirmed'],
            ['number' => 'GS-2026-0022', 'customer' => 'Juan Dela Cruz', 'date' => 'Nov 12, 18:06', 'total' => 'PHP 2,980.00', 'payment' => 'Bank Transfer', 'status' => 'Preparing'],
            ['number' => 'GS-2026-0021', 'customer' => 'Ana Lim', 'date' => 'Nov 12, 16:33', 'total' => 'PHP 5,290.00', 'payment' => 'Cash on Delivery', 'status' => 'Shipped'],
            ['number' => 'GS-2026-0020', 'customer' => 'Neil Tan', 'date' => 'Nov 12, 14:21', 'total' => 'PHP 6,590.00', 'payment' => 'E-Wallet', 'status' => 'Completed'],
            ['number' => 'GS-2026-0019', 'customer' => 'Liza Cruz', 'date' => 'Nov 11, 11:09', 'total' => 'PHP 3,290.00', 'payment' => 'Bank Transfer', 'status' => 'Cancelled'],
        ], $this->viewList($response->viewData('recentOrders')));

        $this->assertSame([
            ['label' => 'Pending', 'count' => 3],
            ['label' => 'Confirmed', 'count' => 4],
            ['label' => 'Preparing', 'count' => 2],
            ['label' => 'Shipped', 'count' => 2],
            ['label' => 'Completed', 'count' => 12],
            ['label' => 'Cancelled', 'count' => 1],
        ], $this->viewList($response->viewData('orderStatus')));

        $this->assertSame([
            ['name' => 'VAULT 01', 'slug' => 'vault-01', 'category' => 'Limited Drops', 'stock' => 5, 'meta' => '5 LEFT'],
            ['name' => 'STANCE LOW', 'slug' => 'stance-low', 'category' => 'Footwear', 'stock' => 8, 'meta' => '8 LEFT'],
        ], $this->viewList($response->viewData('lowStock')));
    }

    public function test_successful_demo_login_lands_on_the_overview_page(): void
    {
        $response = $this->followingRedirects()->post(route('admin.login.store'), [
            'email' => self::DEMO_EMAIL,
            'password' => self::DEMO_PASSWORD,
        ]);

        $response->assertOk();
        $response->assertViewIs('admin.overview');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function viewList(mixed $value): array
    {
        $value = $value instanceof Collection ? $value->all() : $value;

        $this->assertIsArray($value);

        return $value;
    }
}
