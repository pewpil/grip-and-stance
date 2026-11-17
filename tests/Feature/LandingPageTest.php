<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_home_page_returns_ok(): void
    {
        $response = $this->get('/');

        $response->assertOk();
    }

    public function test_home_route_is_named_home(): void
    {
        $this->assertSame(url('/'), route('home'));
    }

    public function test_home_page_provides_mobile_featured_products_in_order(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $mobileFeatured = $response->viewData('mobileFeatured');

        $this->assertSame([
            'grip-runner-01',
            'stance-low',
            'box-tee',
            '6-panel-cap',
        ], $mobileFeatured->pluck('slug')->all());
        $this->assertSame([
            'GRIP RUNNER 01',
            'STANCE LOW',
            'BOX TEE',
            '6-PANEL CAP',
        ], $mobileFeatured->pluck('name')->all());
        $this->assertSame([
            'Footwear',
            'Footwear',
            'Apparel',
            'Accessories',
        ], $mobileFeatured->pluck('category')->all());
        $this->assertSame([
            'PHP 4,890.00',
            'PHP 3,950.00',
            'PHP 1,490.00',
            'PHP 1,190.00',
        ], $mobileFeatured->pluck('price')->all());
        $this->assertSame([489000, 395000, 149000, 119000], $mobileFeatured->pluck('price_cents')->all());
        $this->assertSame([true, true, true, true], $mobileFeatured->pluck('in_stock')->all());
        $this->assertSame([
            'IN STOCK',
            'IN STOCK',
            'IN STOCK',
            'IN STOCK',
        ], $mobileFeatured->pluck('stock_label')->all());
    }

    public function test_home_page_shows_core_landing_copy(): void
    {
        $response = $this->get('/');

        $response->assertSeeInOrder(['OWN YOUR', 'STANCE']);
        $response->assertSee('GRIP & STANCE');
        $response->assertSee('FEATURED / SS26');
        $response->assertSee('SHOP THE SYSTEM');
        $response->assertSee('SPOTLIGHT / SS26');
        $response->assertSee('THE NEXT MOVE IS YOURS');
        $response->assertSeeInOrder(['MOVE WITH', 'INTENT.']);
        $response->assertSee('JOURNAL / SS26');
        $response->assertSee('A LETTER FROM GRIP & STANCE');
        $response->assertSeeText('SAMPLE CONTACT: HELLO@GRIPANDSTANCE.PH');
    }

    public function test_home_page_renders_main_sections_in_order(): void
    {
        $response = $this->get('/');

        $response->assertSeeInOrder([
            'id="featured"',
            'id="shop-categories"',
            'id="articles"',
            'id="letter"',
        ], false);
    }
}
