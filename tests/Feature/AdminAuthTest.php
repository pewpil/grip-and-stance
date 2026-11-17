<?php

namespace Tests\Feature;

use Illuminate\Session\Store;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    private const DEMO_EMAIL = 'admin@gripandstance.test';

    private const DEMO_PASSWORD = 'demo1234';

    private Store $sessionStore;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sessionStore = $this->app['session']->driver();
    }

    public function test_login_page_renders_the_demo_access_screen(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertOk();
        $response->assertSee('DEMO ADMIN ACCESS');
        $response->assertSee('SIGN IN');
        $response->assertSee('DEMO CREDENTIALS: ADMIN@GRIPANDSTANCE.TEST / DEMO1234');
        $response->assertSee('SIMULATED LOGIN — NOT SUITABLE FOR PRODUCTION. DO NOT USE REAL CREDENTIALS.');
        $response->assertSee('← BACK TO STORE');

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame(1, $xpath->query('//h1')->count());
        $this->assertSame('SIGN IN', trim((string) $xpath->query('//h1')->item(0)?->textContent));

        $form = $xpath->query('//form')->item(0);
        $this->assertNotNull($form);
        $this->assertSame('POST', $form->getAttribute('method'));
        $this->assertSame('/admin/login', parse_url($form->getAttribute('action'), PHP_URL_PATH));
        $this->assertSame(1, $xpath->query('.//input[@name="_token"]', $form)->count());

        $email = $xpath->query('.//input[@name="email"]', $form)->item(0);
        $this->assertNotNull($email);
        $this->assertSame(self::DEMO_EMAIL, $email->getAttribute('value'));

        $password = $xpath->query('.//input[@name="password"]', $form)->item(0);
        $this->assertNotNull($password);
        $this->assertSame('password', $password->getAttribute('type'));
    }

    public function test_authenticated_admin_is_redirected_away_from_the_login_page(): void
    {
        $response = $this->withSession([
            config('admin.session_key') => true,
        ])->get(route('admin.login'));

        $response->assertRedirect(route('admin.index'));
    }

    public function test_valid_demo_credentials_authenticate_and_regenerate_the_session(): void
    {
        $this->sessionStore->start();
        $originalId = $this->sessionStore->getId();
        $originalToken = $this->sessionStore->token();
        $this->sessionStore->save();

        $response = $this->withCookies([
            $this->sessionStore->getName() => $originalId,
        ])->post(route('admin.login.store'), [
            'email' => self::DEMO_EMAIL,
            'password' => self::DEMO_PASSWORD,
        ]);

        $response->assertRedirect(route('admin.index'));
        $response->assertSessionHas(config('admin.session_key'), true);
        $response->assertSessionHas('admin_email', self::DEMO_EMAIL);

        $this->assertNotSame($originalId, $this->sessionStore->getId());
        $this->assertNotSame($originalToken, $this->sessionStore->token());
    }

    public function test_login_honours_the_intended_url_preserved_by_the_admin_middleware(): void
    {
        Route::middleware(['web', 'admin.auth'])
            ->get('/admin/protected-probe', fn (): string => 'PROTECTED ADMIN AREA');

        $this->get('/admin/protected-probe')->assertRedirect(route('admin.login'));

        $response = $this->post(route('admin.login.store'), [
            'email' => self::DEMO_EMAIL,
            'password' => self::DEMO_PASSWORD,
        ]);

        $response->assertRedirect(url('/admin/protected-probe'));

        $this->get('/admin/protected-probe')
            ->assertOk()
            ->assertSee('PROTECTED ADMIN AREA');
    }

    public function test_invalid_credentials_return_a_generic_email_error_without_authenticating(): void
    {
        $response = $this->post(route('admin.login.store'), [
            'email' => self::DEMO_EMAIL,
            'password' => 'not-the-demo-password',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors([
            'email' => 'These credentials do not match our demo account.',
        ]);
        $response->assertSessionHasInput('email', self::DEMO_EMAIL);
        $response->assertSessionMissingInput('password');
        $response->assertSessionMissing(config('admin.session_key'));
        $response->assertSessionMissing('admin_email');
    }

    public function test_invalid_credentials_render_the_error_banner_with_retained_email_and_invalid_fields(): void
    {
        $response = $this->followingRedirects()->post(route('admin.login.store'), [
            'email' => 'wrong@example.test',
            'password' => 'not-the-demo-password',
        ]);

        $response->assertOk();
        $response->assertSee('INVALID EMAIL OR PASSWORD.');
        $response->assertSee('CHECK YOUR DETAILS AND TRY AGAIN.');

        $xpath = $this->xpath((string) $response->getContent());

        $alert = $xpath->query('//*[@role="alert"]')->item(0);
        $this->assertNotNull($alert);
        $this->assertStringContainsString('INVALID EMAIL OR PASSWORD.', $alert->textContent);

        $email = $xpath->query('//input[@name="email"]')->item(0);
        $password = $xpath->query('//input[@name="password"]')->item(0);
        $this->assertNotNull($email);
        $this->assertNotNull($password);
        $this->assertSame('wrong@example.test', $email->getAttribute('value'));
        $this->assertSame('true', $email->getAttribute('aria-invalid'));
        $this->assertSame('login-error', $email->getAttribute('aria-describedby'));
        $this->assertSame('true', $password->getAttribute('aria-invalid'));
        $this->assertSame('login-error', $password->getAttribute('aria-describedby'));
    }

    public function test_email_comparison_is_case_insensitive(): void
    {
        $response = $this->post(route('admin.login.store'), [
            'email' => 'ADMIN@GripAndStance.Test',
            'password' => self::DEMO_PASSWORD,
        ]);

        $response->assertRedirect(route('admin.index'));
        $response->assertSessionHas(config('admin.session_key'), true);
    }

    public function test_password_comparison_accepts_the_uppercased_demo_password_shown_on_the_login_page(): void
    {
        $response = $this->post(route('admin.login.store'), [
            'email' => self::DEMO_EMAIL,
            'password' => 'DEMO1234',
        ]);

        $response->assertRedirect(route('admin.index'));
        $response->assertSessionHas(config('admin.session_key'), true);
        $response->assertSessionHas('admin_email', self::DEMO_EMAIL);
    }

    public function test_logout_without_the_admin_session_is_blocked_by_middleware(): void
    {
        $response = $this->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionMissing(config('admin.session_key'));
    }

    public function test_logout_clears_the_admin_session(): void
    {
        $response = $this->withSession([
            config('admin.session_key') => true,
            'admin_email' => self::DEMO_EMAIL,
        ])->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionMissing(config('admin.session_key'));
        $response->assertSessionMissing('admin_email');
    }

    public function test_logout_preserves_the_customer_cart_session_data(): void
    {
        $cart = [
            'grip-runner-01' => 1,
            'box-tee' => 2,
        ];

        $response = $this->withSession([
            config('admin.session_key') => true,
            'admin_email' => self::DEMO_EMAIL,
            'cart' => $cart,
            'cart_seeded' => true,
        ])->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionMissing(config('admin.session_key'));
        $response->assertSessionMissing('admin_email');
        $response->assertSessionHas('cart', $cart);
        $response->assertSessionHas('cart_seeded', true);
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
