<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Tests\TestCase;

class ConfirmationPageTest extends TestCase
{
    public function test_confirmation_renders_the_complete_demo_order_without_a_session_cart(): void
    {
        $response = $this->get('/confirmation');

        $response->assertOk();

        $response->assertSeeInOrder([
            'ORDER RECEIVED / SS26',
            'ORDER CONFIRMED.',
            'ORDER #GS-2026-0001',
            'PENDING',
        ]);
        $response->assertSeeInOrder(['CUSTOMER', 'PAYMENT', 'ITEMS']);

        $response->assertSeeInOrder([
            'Juan Dela Cruz',
            'juan@example.com',
            '+63 917 000 0000',
            '123 Mabini St, Makati City',
        ]);

        $response->assertSeeInOrder([
            'Cash on Delivery',
            'Status: Pending',
            'Placed: November 12, 2026',
            'Demo copy — no email sent',
        ]);

        $response->assertSeeInOrder([
            'GRIP RUNNER 01',
            '×1',
            'PHP 4,890.00',
            'BOX TEE',
            '×2',
            'PHP 2,980.00',
            '6-PANEL CAP',
            '×1',
            'PHP 1,190.00',
        ]);

        $response->assertSeeInOrder(['TOTAL', 'PHP 9,060.00']);

        $response->assertSee('CONTINUE SHOPPING');
        $response->assertSee(
            'DEMO COPY — NO EMAIL WAS SENT. KEEP YOUR ORDER NUMBER FOR THIS SAMPLE.',
        );

        $xpath = $this->xpath((string) $response->getContent());
        $continueLink = $xpath->query('//a[contains(normalize-space(.), "CONTINUE SHOPPING")]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $continueLink);
        $this->assertSame('/shop', parse_url($continueLink->getAttribute('href'), PHP_URL_PATH));
    }

    public function test_confirmation_header_shows_an_empty_cart_even_when_the_session_cart_is_seeded(): void
    {
        $this->get('/cart')->assertOk();

        $response = $this->get('/confirmation');

        $response->assertOk();
        $response->assertSee('CART (00)');
        $response->assertDontSee('CART (03)');
        $response->assertSee('ORDER #GS-2026-0001');
    }

    public function test_mobile_confirmation_header_uses_10px_centred_labels_with_the_raw_cart_count(): void
    {
        $response = $this->get('/confirmation');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $header = $this->first(
            '//header//div[contains(concat(" ", normalize-space(@class), " "), " md:hidden ")][.//button[normalize-space(.)="MENU"]]',
            $xpath,
        );
        $cart = $this->first('.//a[starts-with(normalize-space(.), "CART (")]', $xpath, $header);
        $menu = $this->first('.//button[normalize-space(.)="MENU"]', $xpath, $header);

        $this->assertSame('CART (0)', $this->normalizedText($cart));

        foreach ([$cart, $menu] as $label) {
            $this->assertTrue($this->hasClassToken($label, 'text-[10px]'));
            $this->assertTrue($this->hasClassToken($label, 'justify-center'));
            $this->assertTrue($this->hasClassToken($label, 'text-center'));
        }
    }

    public function test_mobile_help_line_is_plain_text_without_a_mailto_link(): void
    {
        $response = $this->get('/confirmation');

        $response->assertOk();
        $response->assertSee('NEED HELP? hello@gripandstance.test');

        $xpath = $this->xpath((string) $response->getContent());
        $mobile = $this->first('//*[@data-confirmation-mobile]', $xpath);
        $help = $this->first('.//p[contains(normalize-space(.), "NEED HELP?")]', $xpath, $mobile);

        $this->assertSame('NEED HELP? hello@gripandstance.test', $this->normalizedText($help));
        $this->assertSame(0, $xpath->query('.//a', $help)->count());
        $this->assertFalse($this->hasClassToken($help, 'underline'));
        $this->assertSame(0, $xpath->query('//a[starts-with(@href, "mailto:")]')->count());
    }

    public function test_confirmation_uses_the_inner_footer_without_the_site_contact_details(): void
    {
        $response = $this->get('/confirmation');

        $response->assertOk();
        $response->assertSee('<footer', false);
        $response->assertSee('aria-label="Footer"', false);
        $response->assertSee('GRIP & STANCE');
        $response->assertSee('INSTAGRAM');
        $response->assertSee('TIKTOK');
        $response->assertSee('JOURNAL');
        $response->assertDontSee('SAMPLE CONTACT: HELLO@GRIPANDSTANCE.PH / +63 900 000 0000');
    }

    public function test_confirmation_heading_is_a_level_one_heading(): void
    {
        $response = $this->get('/confirmation');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame(
            1,
            $xpath->query('//h1[normalize-space(.)="ORDER CONFIRMED."]')->count(),
        );
    }

    public function test_existing_customer_pages_still_return_ok_with_a_seeded_cart(): void
    {
        $this->get('/shop')->assertOk();

        $this->get('/shop/grip-runner-01')->assertOk();

        $this->get('/cart')->assertOk();

        $this->get('/checkout')->assertOk();

        $this->get('/')->assertOk();
    }

    private function first(string $expression, DOMXPath $xpath, ?DOMNode $context = null): DOMElement
    {
        $node = $context === null
            ? $xpath->query($expression)->item(0)
            : $xpath->query($expression, $context)->item(0);

        $this->assertInstanceOf(
            DOMElement::class,
            $node,
            sprintf('Expected an element matching "%s".', $expression),
        );

        return $node;
    }

    private function normalizedText(DOMNode $node): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $node->textContent));
    }

    private function hasClassToken(DOMElement $element, string $token): bool
    {
        return in_array($token, preg_split('/\s+/', $element->getAttribute('class')) ?: [], true);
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
}
