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
