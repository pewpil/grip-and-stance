<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Tests\TestCase;

class CheckoutPageTest extends TestCase
{
    public function test_checkout_page_renders_the_heading_and_cart_count(): void
    {
        $this->get('/cart')->assertOk();

        $response = $this->get('/checkout');

        $response->assertOk();
        $response->assertSee('CHECKOUT');
        $response->assertSee('SECURE GUEST CHECKOUT');
        $response->assertSee('CUSTOMER DETAILS');
        $response->assertSee('ORDER SUMMARY');
        $response->assertSee('CART (03)');
    }

    public function test_checkout_form_fields_render_labels_and_placeholders(): void
    {
        $this->get('/cart')->assertOk();

        $response = $this->get('/checkout');

        $response->assertOk();
        $response->assertSeeInOrder([
            'CUSTOMER DETAILS',
            'CUSTOMER NAME',
            'EMAIL ADDRESS',
            'CONTACT NUMBER',
            'DELIVERY ADDRESS',
            'ORDER NOTES (OPTIONAL)',
            'PAYMENT METHOD',
        ]);

        $xpath = $this->xpath((string) $response->getContent());

        foreach ([
            'customer_name' => 'FULL NAME',
            'customer_email' => 'NAME@EXAMPLE.COM',
            'customer_contact' => '+63 900 000 0000',
            'customer_address' => 'STREET, CITY, POSTAL CODE',
            'order_notes' => 'DELIVERY INSTRUCTIONS OR NOTES',
        ] as $name => $placeholder) {
            $field = $xpath->query(sprintf('//*[@name="%s"]', $name))->item(0);

            $this->assertInstanceOf(DOMElement::class, $field, $name);
            $this->assertSame($placeholder, $field->getAttribute('placeholder'), $name);
        }
    }

    public function test_checkout_form_fields_expose_names_types_and_required_state(): void
    {
        $this->get('/cart')->assertOk();

        $response = $this->get('/checkout');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $fields = [
            ['name' => 'customer_name', 'tag' => 'input', 'type' => 'text', 'required' => true],
            ['name' => 'customer_email', 'tag' => 'input', 'type' => 'email', 'required' => true],
            ['name' => 'customer_contact', 'tag' => 'input', 'type' => 'tel', 'required' => true],
            ['name' => 'customer_address', 'tag' => 'input', 'type' => 'text', 'required' => true],
            ['name' => 'order_notes', 'tag' => 'textarea', 'type' => null, 'required' => false],
        ];

        foreach ($fields as $field) {
            $nodes = $xpath->query(sprintf('//*[@data-checkout-desktop]//%s[@name="%s"]', $field['tag'], $field['name']));

            $this->assertSame(1, $nodes->count(), $field['name']);

            $element = $nodes->item(0);

            $this->assertInstanceOf(DOMElement::class, $element, $field['name']);

            if ($field['type'] !== null) {
                $this->assertSame($field['type'], $element->getAttribute('type'), $field['name']);
            }

            $this->assertSame($field['required'], $element->hasAttribute('required'), $field['name']);
        }
    }

    public function test_checkout_payment_methods_default_to_cash_on_delivery(): void
    {
        $this->get('/cart')->assertOk();

        $response = $this->get('/checkout');

        $response->assertOk();
        $response->assertSeeInOrder(['CASH ON DELIVERY', 'E-WALLET', 'BANK TRANSFER']);
        $response->assertSee('SELECTED');
        $response->assertSee('SELECT');

        $xpath = $this->xpath((string) $response->getContent());

        $radios = $xpath->query('//*[@data-checkout-desktop]//input[@type="radio" and @name="payment_method"]');

        $this->assertSame(3, $radios->count());

        $values = [];
        foreach ($radios as $radio) {
            $this->assertInstanceOf(DOMElement::class, $radio);
            $values[] = $radio->getAttribute('value');
        }

        $this->assertSame(['cash_on_delivery', 'e_wallet', 'bank_transfer'], $values);

        $checked = $xpath->query('//*[@data-checkout-desktop]//input[@type="radio" and @name="payment_method" and @checked]');

        $this->assertSame(1, $checked->count());

        $checkedRadio = $checked->item(0);

        $this->assertInstanceOf(DOMElement::class, $checkedRadio);
        $this->assertSame('cash_on_delivery', $checkedRadio->getAttribute('value'));

        $this->assertSame(
            3,
            $xpath->query('//*[@data-checkout-desktop]//label[.//input[@name="payment_method"]]//span[normalize-space(.)="SELECT"]')->count(),
        );
        $this->assertSame(
            3,
            $xpath->query('//*[@data-checkout-desktop]//label[.//input[@name="payment_method"]]//span[normalize-space(.)="SELECTED"]')->count(),
        );
    }

    public function test_checkout_order_summary_lists_the_seeded_lines_and_totals(): void
    {
        $this->get('/cart')->assertOk();

        $response = $this->get('/checkout');

        $response->assertOk();
        $response->assertSeeInOrder([
            'GRIP RUNNER 01 / PHP 4,890.00 × 1',
            'BOX TEE / PHP 1,490.00 × 2',
            '6-PANEL CAP / PHP 1,190.00 × 1',
        ]);

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame(
            3,
            $xpath->query('//aside[@aria-labelledby="order-summary-heading"]//li')->count(),
        );

        $lineTotals = [];
        foreach ($xpath->query('//aside[@aria-labelledby="order-summary-heading"]//li/span[2]') as $lineTotal) {
            $this->assertInstanceOf(DOMElement::class, $lineTotal);
            $lineTotals[] = trim($lineTotal->textContent);
        }

        $this->assertSame(['PHP 4,890.00', 'PHP 2,980.00', 'PHP 1,190.00'], $lineTotals);
        $this->assertSame('PHP 9,060.00', $this->summaryValue($xpath, 'SUBTOTAL'));
        $this->assertSame('PHP 9,060.00', $this->summaryValue($xpath, 'TOTAL'));
    }

    public function test_checkout_links_back_to_the_cart_and_uses_the_inner_footer(): void
    {
        $this->get('/cart')->assertOk();

        $response = $this->get('/checkout');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $backLink = $xpath->query('//a[contains(normalize-space(.), "BACK TO CART")]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $backLink);
        $this->assertSame('/cart', parse_url($backLink->getAttribute('href'), PHP_URL_PATH));

        $response->assertSee('<footer', false);
        $response->assertSee('aria-label="Footer"', false);
        $response->assertSee('GRIP & STANCE');
        $response->assertSee('INSTAGRAM');
        $response->assertSee('TIKTOK');
        $response->assertSee('JOURNAL');
        $response->assertDontSee('SAMPLE CONTACT: HELLO@GRIPANDSTANCE.PH / +63 900 000 0000');
        $response->assertDontSee('Site footer');
    }

    public function test_empty_cart_redirects_to_the_cart_page(): void
    {
        $response = $this->withSession([
            'cart' => [],
            'cart_seeded' => true,
        ])->get('/checkout');

        $response->assertRedirect(route('cart.index'));
        $this->assertSame(302, $response->getStatusCode());
    }

    public function test_cart_page_proceed_to_checkout_link_resolves_to_the_checkout_page(): void
    {
        $response = $this->get('/cart');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $checkoutLink = null;

        foreach ($xpath->query('//a[@href]') as $anchor) {
            $this->assertInstanceOf(DOMElement::class, $anchor);

            if (parse_url($anchor->getAttribute('href'), PHP_URL_PATH) === '/checkout') {
                $checkoutLink = $anchor;

                break;
            }
        }

        $this->assertInstanceOf(DOMElement::class, $checkoutLink);
        $this->assertStringContainsString('PROCEED TO CHECKOUT', $checkoutLink->textContent);

        $this->get($checkoutLink->getAttribute('href'))->assertOk();
    }

    public function test_shop_page_still_returns_ok(): void
    {
        $this->get('/shop')->assertOk();
    }

    public function test_home_page_still_returns_ok(): void
    {
        $this->get('/')->assertOk();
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
            '//aside[@aria-labelledby="order-summary-heading"]//p[normalize-space(.)="%s"]/following-sibling::p[1]',
            $label,
        ))->item(0);

        return $value instanceof DOMElement ? trim($value->textContent) : '';
    }
}
