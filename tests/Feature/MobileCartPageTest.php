<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Tests\TestCase;

class MobileCartPageTest extends TestCase
{
    public function test_mobile_cart_intro_renders_padded_item_and_unit_counts(): void
    {
        $response = $this->get('/cart');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $mobile = $this->mobileComposition($xpath);

        $heading = $this->first('.//h1[@id="mobile-cart-heading"]', $xpath, $mobile);

        $this->assertSame('YOUR CART', $this->normalizedText($heading));
        $this->assertSame(
            '03 ITEMS / 04 UNITS',
            $this->normalizedText($this->first('.//section[@aria-labelledby="mobile-cart-heading"]//p', $xpath, $mobile)),
        );
    }

    public function test_mobile_cart_header_uses_padded_count_at_10px_and_centres_it(): void
    {
        $response = $this->get('/cart');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $header = $this->first(
            '//header//div[contains(concat(" ", normalize-space(@class), " "), " md:hidden ")][.//button[normalize-space(.)="MENU"]]',
            $xpath,
        );
        $cart = $this->first('.//a[starts-with(normalize-space(.), "CART (")]', $xpath, $header);

        $this->assertSame('CART (03)', $this->normalizedText($cart));
        $this->assertTrue($this->hasClassToken($cart, 'text-[10px]'));
        $this->assertTrue($this->hasClassToken($cart, 'justify-center'));
        $this->assertTrue($this->hasClassToken($cart, 'text-center'));
    }

    public function test_mobile_cart_lists_three_rows_with_rules_prices_and_steppers(): void
    {
        $response = $this->get('/cart');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $mobile = $this->mobileComposition($xpath);
        $rows = $xpath->query('.//*[@data-cart-mobile-row]', $mobile);

        $this->assertSame(3, $rows->count());
        $this->assertSame(3, $xpath->query('.//*[@data-cart-mobile-row]//div[contains(@class, "bg-ink/20")]', $mobile)->count());

        $expected = [
            'GRIP RUNNER 01' => ['PHP 4,890.00 EA', 'PHP 4,890.00'],
            'BOX TEE' => ['PHP 1,490.00 EA', 'PHP 2,980.00'],
            '6-PANEL CAP' => ['PHP 1,190.00 EA', 'PHP 1,190.00'],
        ];

        foreach ($expected as $name => [$unitPrice, $lineTotal]) {
            $row = $this->first(
                sprintf('.//*[@data-cart-mobile-row][.//h3[normalize-space(.)="%s"]]', $name),
                $xpath,
                $mobile,
            );

            $this->assertSame(1, $xpath->query(sprintf('.//p[normalize-space(.)="%s"]', $unitPrice), $row)->count());
            $this->assertSame(1, $xpath->query(sprintf('.//p[normalize-space(.)="%s"]', $lineTotal), $row)->count());
            $this->assertSame(1, $xpath->query('.//*[@role="group"]', $row)->count());
            $this->assertSame(1, $xpath->query('.//button[contains(@aria-label, "Decrease quantity")]', $row)->count());
            $this->assertSame(1, $xpath->query('.//button[contains(@aria-label, "Increase quantity")]', $row)->count());
            $this->assertSame(1, $xpath->query('.//button[@aria-label="Remove '.$name.' from cart"]', $row)->count());
        }
    }

    public function test_mobile_cart_summary_renders_totals_checkout_and_continue_links(): void
    {
        $response = $this->get('/cart');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $mobile = $this->mobileComposition($xpath);
        $summary = $this->first('.//aside[@aria-labelledby="mobile-order-summary-heading"]', $xpath, $mobile);

        $this->assertSame('mobile-order-summary-heading', $summary->getAttribute('aria-labelledby'));
        $this->assertFalse($summary->hasAttribute('aria-label'));
        $this->assertSame('ORDER SUMMARY', $this->normalizedText($this->first('.//h2', $xpath, $summary)));

        $subtotal = $this->first('.//p[normalize-space(.)="SUBTOTAL"]', $xpath, $summary);
        $this->assertSame('PHP 9,060.00', $this->normalizedText($this->first('./following-sibling::p[1]', $xpath, $subtotal)));

        $total = $this->first('.//p[normalize-space(.)="TOTAL"]', $xpath, $summary);
        $this->assertSame('PHP 9,060.00', $this->normalizedText($this->first('./following-sibling::p[1]', $xpath, $total)));
        $this->assertSame(
            'NO SHIPPING FEE / NATIONWIDE DELIVERY INCLUDED',
            $this->normalizedText($this->first('.//p[contains(normalize-space(.), "NO SHIPPING FEE")]', $xpath, $summary)),
        );

        $checkout = $this->first('.//a[starts-with(normalize-space(.), "PROCEED TO CHECKOUT")]', $xpath, $summary);

        $this->assertSame(route('checkout.index'), $checkout->getAttribute('href'));
        $this->assertSame('PROCEED TO CHECKOUT', $checkout->getAttribute('aria-label'));
        $this->assertSame(1, $xpath->query('.//span[@aria-hidden="true"][contains(., "→")]', $checkout)->count());
        $this->assertStringContainsString("\u{00a0}\u{00a0}→", $checkout->textContent);

        $continue = $this->first('.//a[starts-with(normalize-space(.), "← CONTINUE SHOPPING")]', $xpath, $summary);

        $this->assertSame(route('shop.index'), $continue->getAttribute('href'));
        $this->assertSame('CONTINUE SHOPPING', $continue->getAttribute('aria-label'));
        $this->assertSame(1, $xpath->query('.//span[@aria-hidden="true"][contains(., "←")]', $continue)->count());
    }

    public function test_mobile_empty_cart_renders_panel_without_summary(): void
    {
        $this->get('/cart')->assertOk();

        foreach (['grip-runner-01', 'box-tee', '6-panel-cap'] as $slug) {
            $this->delete('/cart/'.$slug)->assertRedirect(route('cart.index'));
        }

        $response = $this->get('/cart');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $mobile = $this->mobileComposition($xpath);

        $this->assertSame('00 ITEMS / 00 UNITS', $this->normalizedText($this->first('.//section[@aria-labelledby="mobile-cart-heading"]//p', $xpath, $mobile)));
        $this->assertSame('YOUR CART IS EMPTY.', $this->normalizedText($this->first('.//h2[@id="mobile-cart-empty-heading"]', $xpath, $mobile)));
        $this->assertSame(1, $xpath->query('.//a[starts-with(normalize-space(.), "CONTINUE SHOPPING")]', $mobile)->count());
        $this->assertSame(0, $xpath->query('.//aside[@aria-labelledby="mobile-order-summary-heading"]', $mobile)->count());
        $this->assertSame(0, $xpath->query('.//*[@data-cart-mobile-row]', $mobile)->count());
    }

    private function mobileComposition(DOMXPath $xpath): DOMElement
    {
        return $this->first('//*[@data-cart-mobile]', $xpath);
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
