<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Tests\TestCase;

class CartPageTest extends TestCase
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

    public function test_first_cart_visit_renders_seeded_items_and_totals(): void
    {
        $response = $this->get('/cart');

        $response->assertOk();
        $response->assertSee('YOUR CART');
        $response->assertSee('03 ITEMS');
        $response->assertSee('CART (03)');
        $response->assertSee('ORDER SUMMARY');
        $response->assertSeeInOrder([
            'GRIP RUNNER 01',
            'BOX TEE',
            '6-PANEL CAP',
        ]);
        $response->assertSee('PHP 4,890.00');
        $response->assertSee('PHP 2,980.00');
        $response->assertSee('PHP 1,190.00');

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame('PHP 9,060.00', $this->summaryValue($xpath, 'SUBTOTAL'));
        $this->assertSame('PHP 9,060.00', $this->summaryValue($xpath, 'TOTAL'));
    }

    public function test_cart_renders_update_and_remove_forms_with_methods_actions_and_csrf_tokens(): void
    {
        $response = $this->get('/cart');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $desktop = $this->desktopComposition($xpath);
        $mobile = $this->mobileComposition($xpath);

        foreach ([$desktop, $mobile] as $composition) {
            $this->assertSame(6, $xpath->query('.//form[input[@name="_method" and @value="PATCH"]]', $composition)->count());
            $this->assertSame(3, $xpath->query('.//form[input[@name="_method" and @value="DELETE"]]', $composition)->count());
        }

        foreach (array_keys(self::SEEDED_CART) as $slug) {
            foreach ([$desktop, $mobile] as $composition) {
                $this->assertSame(2, $xpath->query(sprintf(
                    './/form[@action="%s"][input[@name="_method" and @value="PATCH"]]',
                    route('cart.update', $slug),
                ), $composition)->count());

                $this->assertSame(1, $xpath->query(sprintf(
                    './/form[@action="%s"][input[@name="_method" and @value="DELETE"]]',
                    route('cart.remove', $slug),
                ), $composition)->count());
            }
        }

        foreach ($xpath->query('//form[input[@name="_method"]]') as $form) {
            $this->assertInstanceOf(DOMElement::class, $form);

            $token = $xpath->query('.//input[@name="_token"]', $form)->item(0);

            $this->assertInstanceOf(DOMElement::class, $token);
            $this->assertNotSame('', $token->getAttribute('value'));
        }
    }

    public function test_cart_uses_the_inner_footer_without_the_site_contact_details(): void
    {
        $response = $this->get('/cart');

        $response->assertOk();
        $response->assertSee('<footer', false);
        $response->assertSee('aria-label="Footer"', false);
        $response->assertSee('GRIP & STANCE');
        $response->assertSee('INSTAGRAM');
        $response->assertSee('TIKTOK');
        $response->assertSee('JOURNAL');
        $response->assertSee('href="https://www.instagram.com/"', false);
        $response->assertSee('href="https://www.tiktok.com/"', false);
        $response->assertSee('href="https://x.com/"', false);
        $response->assertSee('href="/#articles"', false);
        $response->assertDontSee('SAMPLE CONTACT: HELLO@GRIPANDSTANCE.PH / +63 900 000 0000');
        $response->assertDontSee('Site footer');
        $response->assertDontSee('YOUTUBE');
    }

    public function test_shop_page_header_does_not_share_the_cart_count(): void
    {
        $this->get('/cart')->assertOk();

        $response = $this->get('/shop');

        $response->assertOk();
        $response->assertSee('CART (00)');
        $response->assertDontSee('CART (03)');
    }

    public function test_updating_a_quantity_renders_the_new_line_and_cart_totals(): void
    {
        $this->get('/cart')->assertOk();

        $redirect = $this->patch('/cart/box-tee', ['quantity' => 3]);

        $redirect->assertRedirect(route('cart.index'));

        $response = $this->get('/cart');

        $response->assertOk();
        $response->assertSee('BOX TEE');
        $response->assertSee('03 ITEMS');
        $response->assertSee('CART (03)');

        $xpath = $this->xpath((string) $response->getContent());
        $row = $this->cartRow($xpath, 'BOX TEE');

        $this->assertStringContainsString('PHP 4,470.00', $row->textContent);
        $this->assertSame(1, $xpath->query('.//span[normalize-space(.)="3"]', $row)->count());
        $this->assertSame(1, $xpath->query('.//form[input[@name="quantity" and @value="2"]]', $row)->count());
        $this->assertSame(1, $xpath->query('.//form[input[@name="quantity" and @value="4"]]', $row)->count());

        $this->assertSame('PHP 10,550.00', $this->summaryValue($xpath, 'SUBTOTAL'));
        $this->assertSame('PHP 10,550.00', $this->summaryValue($xpath, 'TOTAL'));
    }

    public function test_removing_a_line_updates_the_cart_and_leaves_no_stale_row(): void
    {
        $this->get('/cart')->assertOk();

        $redirect = $this->delete('/cart/box-tee');

        $redirect->assertRedirect(route('cart.index'));

        $response = $this->get('/cart');

        $response->assertOk();
        $response->assertSee('02 ITEMS');
        $response->assertSee('CART (02)');
        $response->assertSee('GRIP RUNNER 01');
        $response->assertSee('6-PANEL CAP');
        $response->assertDontSee('BOX TEE');
        $response->assertDontSee('PHP 2,980.00');

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame(2, $xpath->query('//div[@role="rowgroup"]/div[@role="row"]')->count());
        $this->assertSame(0, $xpath->query('//div[@role="rowgroup"]//h3[normalize-space(.)="BOX TEE"]')->count());
        $this->assertSame('PHP 6,080.00', $this->summaryValue($xpath, 'TOTAL'));
    }

    public function test_removing_every_line_renders_the_empty_cart_state(): void
    {
        $this->get('/cart')->assertOk();

        foreach (array_keys(self::SEEDED_CART) as $slug) {
            $this->delete('/cart/'.$slug)->assertRedirect(route('cart.index'));
        }

        $response = $this->get('/cart');

        $response->assertOk();
        $response->assertSee('YOUR CART IS EMPTY.');
        $response->assertSee('00 ITEMS');
        $response->assertSee('CART (00)');
        $response->assertSee('CONTINUE SHOPPING');
        $response->assertDontSee('PROCEED TO CHECKOUT');
        $response->assertDontSee('ORDER SUMMARY');
        $response->assertDontSee('GRIP RUNNER 01');
        $response->assertDontSee('BOX TEE');
        $response->assertDontSee('6-PANEL CAP');
    }

    public function test_quantity_controls_are_disabled_at_their_bounds(): void
    {
        $response = $this->withSession([
            'cart' => [
                'grip-runner-01' => 1,
                'box-tee' => 22,
            ],
            'cart_seeded' => true,
        ])->get('/cart');

        $response->assertOk();
        $response->assertSee('02 ITEMS');

        $xpath = $this->xpath((string) $response->getContent());
        $desktop = $this->desktopComposition($xpath);
        $mobile = $this->mobileComposition($xpath);

        foreach ([$desktop, $mobile] as $composition) {
            $this->assertSame(
                1,
                $xpath->query('.//button[@aria-label="Decrease quantity of GRIP RUNNER 01" and @disabled]', $composition)->count(),
            );
            $this->assertSame(
                1,
                $xpath->query('.//button[@aria-label="Increase quantity of GRIP RUNNER 01" and not(@disabled)]', $composition)->count(),
            );
            $this->assertSame(
                1,
                $xpath->query('.//button[@aria-label="Decrease quantity of BOX TEE" and not(@disabled)]', $composition)->count(),
            );
            $this->assertSame(
                1,
                $xpath->query('.//button[@aria-label="Increase quantity of BOX TEE" and @disabled]', $composition)->count(),
            );
        }
    }

    private function desktopComposition(DOMXPath $xpath): DOMElement
    {
        return $this->composition($xpath, 'data-cart-desktop');
    }

    private function mobileComposition(DOMXPath $xpath): DOMElement
    {
        return $this->composition($xpath, 'data-cart-mobile');
    }

    private function composition(DOMXPath $xpath, string $attribute): DOMElement
    {
        $composition = $xpath->query(sprintf('//main//div[@%s]', $attribute))->item(0);

        $this->assertInstanceOf(DOMElement::class, $composition);

        return $composition;
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previousErrorHandling = libxml_use_internal_errors(true);

        $document->loadHTML($html);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorHandling);

        return new DOMXPath($document);
    }

    private function summaryValue(DOMXPath $xpath, string $label): string
    {
        $value = $xpath->query(sprintf(
            '//aside[@aria-label="Order summary"]//p[normalize-space(.)="%s"]/following-sibling::p[1]',
            $label,
        ))->item(0);

        return $value instanceof DOMElement ? trim($value->textContent) : '';
    }

    private function cartRow(DOMXPath $xpath, string $productName): DOMElement
    {
        $row = $xpath->query(sprintf(
            '//div[@role="row"][.//h3[normalize-space(.)="%s"]]',
            $productName,
        ))->item(0);

        $this->assertInstanceOf(DOMElement::class, $row);

        return $row;
    }
}
