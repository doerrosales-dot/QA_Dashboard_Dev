<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    protected bool $authenticateDesk = false;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/')
            ->assertRedirect(route('login', absolute: false));
    }

    public function test_login_page_shows_the_logo_and_brand(): void
    {
        $this->get(route('login', absolute: false))
            ->assertOk()
            ->assertSee('Bug Ledger', false)
            ->assertSee('images/bug-ledger-logo.jpg', false)
            ->assertSee('Enter the desk', false);
    }

    public function test_login_without_a_configured_password_opens_the_desk(): void
    {
        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false))
            ->assertRedirect(route('cards.index', absolute: false));

        $this->get('/')
            ->assertOk()
            ->assertSee('Bug Ledger', false);
    }

    public function test_login_rejects_the_wrong_password(): void
    {
        config(['desk.password' => 'ledger-secret']);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors([
                'password' => 'That desk password is not correct.',
            ]);

        $this->get('/')->assertRedirect(route('login', absolute: false));
    }

    public function test_login_accepts_a_matching_plain_password(): void
    {
        config(['desk.password' => 'ledger-secret']);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'password' => 'ledger-secret',
            ])
            ->assertRedirect(route('cards.index', absolute: false));

        $this->assertTrue(session('desk.authenticated'));
    }

    public function test_login_accepts_a_matching_hashed_password(): void
    {
        config(['desk.password' => Hash::make('ledger-secret')]);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'password' => 'ledger-secret',
            ])
            ->assertRedirect(route('cards.index', absolute: false));
    }

    public function test_sign_out_clears_the_desk_session(): void
    {
        $this->withSession(['desk.authenticated' => true])
            ->from('/')
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('logout', absolute: false))
            ->assertRedirect(route('login', absolute: false));

        $this->get('/')->assertRedirect(route('login', absolute: false));
    }
}
