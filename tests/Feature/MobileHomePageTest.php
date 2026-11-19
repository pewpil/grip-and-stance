<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MobileHomePageTest extends TestCase
{
    public function test_home_page_renders_mobile_header_with_cart_and_menu(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $header = $this->mobileHeader($xpath);

        $this->assertInstanceOf(\DOMElement::class, $header);

        $wordmark = $xpath->query('.//a[contains(@aria-label, "home")]', $header)->item(0);
        $this->assertInstanceOf(\DOMElement::class, $wordmark);
        $this->assertStringContainsString('GS', $wordmark->textContent);
        $this->assertStringContainsString('®', $wordmark->textContent);
        $this->assertSame(route('home'), $wordmark->getAttribute('href'));

        $cart = $xpath->query('.//a[starts-with(normalize-space(.), "CART (0)")]', $header)->item(0);
        $this->assertInstanceOf(\DOMElement::class, $cart);
        $this->assertSame(route('cart.index'), $cart->getAttribute('href'));

        $menu = $xpath->query('.//button[normalize-space(.)="MENU"]', $header)->item(0);
        $this->assertInstanceOf(\DOMElement::class, $menu);
        $this->assertSame('MENU', $this->normalizedText($menu));
    }

    public function test_home_page_renders_mobile_hero_with_tagline_shop_cta_and_play_button(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $hero = $xpath->query('//*[@id="mobile-hero"]')->item(0);

        $this->assertInstanceOf(\DOMElement::class, $hero);
        $this->assertStringContainsString('EST. 2026 / MANILA', $this->normalizedText($hero));
        $this->assertStringContainsString('PREMIUM FOOTWEAR & APPAREL.', $this->normalizedText($hero));

        $heading = $xpath->query('.//h1[@id="mobile-hero-heading"]', $hero)->item(0);
        $this->assertInstanceOf(\DOMElement::class, $heading);
        $this->assertSame('OWN YOUR STANCE', $this->normalizedText($heading));

        $shopCta = $xpath->query('.//a[starts-with(normalize-space(.), "SHOP THE DROP")]', $hero)->item(0);
        $this->assertInstanceOf(\DOMElement::class, $shopCta);
        $this->assertSame(route('shop.index'), $shopCta->getAttribute('href'));

        $playButton = $xpath->query('.//button[@aria-label="Play brand film"]', $hero)->item(0);
        $this->assertInstanceOf(\DOMElement::class, $playButton);
        $this->assertSame('button', $playButton->getAttribute('type'));
    }

    #[DataProvider('mobileCategories')]
    public function test_home_page_renders_mobile_category_link(string $label, string $value): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $categories = $xpath->query('//*[@id="mobile-categories"]')->item(0);

        $this->assertInstanceOf(\DOMElement::class, $categories);

        $link = $xpath->query(
            sprintf('.//a[starts-with(normalize-space(.), "%s")]', $label),
            $categories,
        )->item(0);

        $this->assertInstanceOf(\DOMElement::class, $link);
        $this->assertSame(route('shop.index', ['category' => $value]), $link->getAttribute('href'));
    }

    public function test_home_page_renders_mobile_featured_grid_heading_and_four_cards(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $featured = $xpath->query('//*[@id="mobile-featured"]')->item(0);
        $this->assertInstanceOf(\DOMElement::class, $featured);
        $this->assertStringContainsString('FEATURED / SS26', $this->normalizedText($featured));

        $this->assertSame(4, $xpath->query('.//article', $featured)->count());
        $this->assertSame(
            4,
            $xpath->query('.//button[starts-with(normalize-space(.), "ADD TO CART")]', $featured)->count(),
        );
    }

    #[DataProvider('mobileFeaturedProducts')]
    public function test_home_page_renders_mobile_product_card(string $name, string $slug, string $price): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $featured = $xpath->query('//*[@id="mobile-featured"]')->item(0);

        $this->assertInstanceOf(\DOMElement::class, $featured);

        $card = $xpath->query(
            sprintf('.//article[.//h3[normalize-space(.)="%s"]]', $name),
            $featured,
        )->item(0);

        $this->assertInstanceOf(\DOMElement::class, $card, sprintf('No mobile card found for %s.', $name));

        $nameLink = $xpath->query('.//h3/a', $card)->item(0);
        $this->assertInstanceOf(\DOMElement::class, $nameLink);
        $this->assertSame(route('shop.show', $slug), $nameLink->getAttribute('href'));

        $this->assertSame(1, $xpath->query(sprintf('.//p[normalize-space(.)="%s"]', $price), $card)->count());
        $this->assertSame(1, $xpath->query('.//p[normalize-space(.)="IN STOCK"]', $card)->count());

        $details = $xpath->query('.//a[starts-with(normalize-space(.), "VIEW DETAILS")]', $card)->item(0);
        $this->assertInstanceOf(\DOMElement::class, $details);
        $this->assertSame(route('shop.show', $slug), $details->getAttribute('href'));

        $arrow = $xpath->query('.//span[@aria-hidden="true" and normalize-space(.)="↗"]', $details)->item(0);
        $this->assertInstanceOf(\DOMElement::class, $arrow);

        $addToCart = $xpath->query('.//button[starts-with(normalize-space(.), "ADD TO CART")]', $card)->item(0);
        $this->assertInstanceOf(\DOMElement::class, $addToCart);
        $this->assertSame('button', $addToCart->getAttribute('type'));
    }

    public function test_mobile_product_add_to_cart_controls_are_inert_buttons(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $buttons = $xpath->query(
            '//*[@id="mobile-featured"]//button[starts-with(normalize-space(.), "ADD TO CART")]',
        );

        $this->assertSame(4, $buttons->count());

        foreach ($buttons as $button) {
            $this->assertInstanceOf(\DOMElement::class, $button);
            $this->assertSame('button', $button->getAttribute('type'));
        }
    }

    public function test_mobile_menu_is_a_collapsed_button(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $menu = $xpath->query('//header//button[normalize-space(.)="MENU"]')->item(0);

        $this->assertInstanceOf(\DOMElement::class, $menu);
        $this->assertSame('button', $menu->getAttribute('type'));
        $this->assertSame('false', $menu->getAttribute('aria-expanded'));
    }

    public function test_home_page_renders_mobile_footer_brand_socials_and_contact(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $footer = $xpath->query('//footer//div[contains(concat(" ", normalize-space(@class), " "), " mobile-footer ")]')->item(0);

        $this->assertInstanceOf(\DOMElement::class, $footer);

        $footerText = $this->normalizedText($footer);

        $this->assertStringContainsString('GRIP & STANCE', $footerText);
        $this->assertStringContainsString('®', $footerText);
        $this->assertStringContainsString('SAMPLE CONTACT: hello@gripandstance.test / +63 900 000 0000', $footerText);

        $socials = [
            'INSTAGRAM' => 'https://www.instagram.com/',
            'TIKTOK' => 'https://www.tiktok.com/',
            'X' => 'https://x.com/',
        ];

        foreach ($socials as $label => $href) {
            $link = $xpath->query(sprintf('.//a[normalize-space(.)="%s"]', $label), $footer)->item(0);

            $this->assertInstanceOf(\DOMElement::class, $link, sprintf('No mobile footer link found for %s.', $label));
            $this->assertSame($href, $link->getAttribute('href'));
        }
    }

    public function test_home_page_renders_desktop_and_mobile_compositions_in_the_same_document(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $desktopWrapper = $xpath
            ->query('//main/div[contains(concat(" ", normalize-space(@class), " "), " desktop-only ")]')
            ->item(0);
        $mobileWrapper = $xpath
            ->query('//main/div[contains(concat(" ", normalize-space(@class), " "), " mobile-only ")]')
            ->item(0);

        $this->assertInstanceOf(\DOMElement::class, $desktopWrapper);
        $this->assertInstanceOf(\DOMElement::class, $mobileWrapper);

        $this->assertSame(1, $xpath->query('.//*[@id="featured"]', $desktopWrapper)->count());
        $this->assertStringContainsString('SPOTLIGHT / SS26', $this->normalizedText($desktopWrapper));

        $this->assertSame(1, $xpath->query('.//*[@id="mobile-hero"]', $mobileWrapper)->count());
        $this->assertSame(1, $xpath->query('.//*[@id="mobile-featured"]', $mobileWrapper)->count());
    }

    public function test_shop_and_admin_login_pages_still_return_ok(): void
    {
        $this->get('/shop')->assertOk();

        $this->get('/admin/login')->assertOk();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function mobileCategories(): array
    {
        return [
            'footwear' => ['FOOTWEAR', 'Footwear'],
            'apparel' => ['APPAREL', 'Apparel'],
            'accessories' => ['ACCESSORIES', 'Accessories'],
            'limited drops' => ['LIMITED DROPS', 'Limited Drops'],
        ];
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function mobileFeaturedProducts(): array
    {
        return [
            'grip runner 01' => ['GRIP RUNNER 01', 'grip-runner-01', 'PHP 4,890.00'],
            'stance low' => ['STANCE LOW', 'stance-low', 'PHP 3,950.00'],
            'box tee' => ['BOX TEE', 'box-tee', 'PHP 1,490.00'],
            '6-panel cap' => ['6-PANEL CAP', '6-panel-cap', 'PHP 1,190.00'],
        ];
    }

    private function mobileHeader(\DOMXPath $xpath): ?\DOMElement
    {
        $header = $xpath
            ->query('//header//div[contains(concat(" ", normalize-space(@class), " "), " site-header__mobile ")][.//button[normalize-space(.)="MENU"]]')
            ->item(0);

        return $header instanceof \DOMElement ? $header : null;
    }

    private function normalizedText(\DOMNode $node): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $node->textContent));
    }

    private function xpath(string $html): \DOMXPath
    {
        $document = new \DOMDocument;
        $previousErrorHandling = libxml_use_internal_errors(true);

        $document->loadHTML($html);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorHandling);

        return new \DOMXPath($document);
    }
}
