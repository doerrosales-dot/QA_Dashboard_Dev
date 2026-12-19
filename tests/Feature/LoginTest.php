<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DeskOperatorSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected bool $authenticateDesk = false;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/')
            ->assertRedirect(route('login', absolute: false));
    }

    public function test_login_page_shows_the_logo_and_brand(): void
    {
        config(['desk.password' => 'ledger-secret']);

        $this->get(route('login', absolute: false))
            ->assertOk()
            ->assertSee('QA Dashboard', false)
            ->assertSee('images/bug-ledger-logo.jpg', false)
            ->assertSee('Sign in', false)
            ->assertSee('Use the email and password from your approved registration', false)
            ->assertSee('Use shared desk password instead', false)
            ->assertSee('Remember me', false)
            ->assertSee('name="remember"', false)
            ->assertSee(route('register', absolute: false), false);
    }

    public function test_login_page_explains_when_the_desk_password_is_missing(): void
    {
        $this->get(route('login', absolute: false))
            ->assertOk()
            ->assertSee('This desk is locked until a desk password or operator account is configured', false)
            ->assertDontSee('Continue to open the board', false);
    }

    public function test_login_without_a_configured_password_stays_locked(): void
    {
        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'password' => 'anything',
                'actor_name' => 'Doer',
                'actor_role' => 'QA Engineer',
            ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors([
                'password' => 'This desk is locked until a desk password or operator account is configured.',
            ]);

        $this->get('/')->assertRedirect(route('login', absolute: false));
    }

    public function test_login_rejects_a_blank_password(): void
    {
        config(['desk.password' => 'ledger-secret']);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'password' => '',
            ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors('password');

        $this->get('/')->assertRedirect(route('login', absolute: false));
    }

    public function test_login_rejects_the_wrong_password(): void
    {
        config(['desk.password' => 'ledger-secret']);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'password' => 'wrong-password',
                'actor_name' => 'Doer',
                'actor_role' => 'QA Engineer',
            ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors([
                'password' => 'That desk password is not correct.',
            ]);

        $this->get('/')->assertRedirect(route('login', absolute: false));
    }

    public function test_shared_password_requires_actor_identity(): void
    {
        config(['desk.password' => 'ledger-secret']);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'password' => 'ledger-secret',
            ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors('actor_name');
    }

    public function test_login_accepts_a_matching_plain_password_with_actor(): void
    {
        config(['desk.password' => 'ledger-secret']);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'password' => 'ledger-secret',
                'actor_name' => 'Doer Rosales',
                'actor_role' => 'QA Engineer',
            ])
            ->assertRedirect(route('cards.index', absolute: false));

        $this->assertTrue(session('desk.authenticated'));
        $this->assertSame('Doer Rosales', session('desk.actor_name'));
        $this->assertSame('QA Engineer', session('desk.actor_role'));
    }

    public function test_login_accepts_a_matching_hashed_password(): void
    {
        config(['desk.password' => Hash::make('ledger-secret')]);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'password' => 'ledger-secret',
                'actor_name' => 'Ops',
                'actor_role' => 'Ops Approver',
            ])
            ->assertRedirect(route('cards.index', absolute: false));
    }

    public function test_operator_email_login_works(): void
    {
        $this->seed(DeskOperatorSeeder::class);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'email' => 'qa.lead@desk.local',
                'password' => 'admin',
            ])
            ->assertRedirect(route('cards.index', absolute: false));

        $this->assertSame('QA Lead', session('desk.actor_name'));
        $this->assertAuthenticatedAs(User::query()->where('email', 'qa.lead@desk.local')->first());
    }

    public function test_approved_registered_user_can_sign_in_with_email_and_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Approved Engineer',
            'email' => 'approved.engineer@desk.local',
            'role' => User::ROLE_QA_ENGINEER,
            'status' => User::STATUS_APPROVED,
            'password' => 'securepass',
        ]);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'email' => 'approved.engineer@desk.local',
                'password' => 'securepass',
            ])
            ->assertRedirect(route('cards.index', absolute: false));

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertSame('Approved Engineer', session('desk.actor_name'));
        $this->assertSame('QA Engineer', session('desk.actor_role'));
    }

    public function test_operator_login_with_remember_me_sets_a_remember_cookie(): void
    {
        $user = User::factory()->create([
            'email' => 'remember.me@desk.local',
            'status' => User::STATUS_APPROVED,
            'password' => 'securepass',
        ]);

        $response = $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'email' => 'remember.me@desk.local',
                'password' => 'securepass',
                'remember' => '1',
            ]);

        $response
            ->assertRedirect(route('cards.index', absolute: false))
            ->assertCookie(Auth::guard()->getRecallerName());

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_operator_login_without_remember_me_does_not_set_a_remember_cookie(): void
    {
        User::factory()->create([
            'email' => 'session.only@desk.local',
            'status' => User::STATUS_APPROVED,
            'password' => 'securepass',
        ]);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'email' => 'session.only@desk.local',
                'password' => 'securepass',
            ])
            ->assertRedirect(route('cards.index', absolute: false))
            ->assertCookieMissing(Auth::guard()->getRecallerName());
    }

    public function test_remember_me_restores_the_operator_after_the_session_ends(): void
    {
        $user = User::factory()->create([
            'email' => 'remember.restore@desk.local',
            'status' => User::STATUS_APPROVED,
            'password' => 'securepass',
        ]);

        $login = $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'email' => 'remember.restore@desk.local',
                'password' => 'securepass',
                'remember' => '1',
            ]);

        $recaller = Auth::guard()->getRecallerName();
        $login->assertCookie($recaller);

        $this->flushSession();
        Auth::forgetGuards();

        $this->withUnencryptedCookie($recaller, $login->getCookie($recaller, false)->getValue())
            ->get('/')
            ->assertOk();

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertSame($user->name, session('desk.actor_name'));
    }

    public function test_sign_out_clears_the_remember_me_cookie(): void
    {
        User::factory()->create([
            'email' => 'remember.logout@desk.local',
            'status' => User::STATUS_APPROVED,
            'password' => 'securepass',
        ]);

        $login = $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'email' => 'remember.logout@desk.local',
                'password' => 'securepass',
                'remember' => '1',
            ]);

        $recaller = Auth::guard()->getRecallerName();
        $login
            ->assertRedirect(route('cards.index', absolute: false))
            ->assertCookie($recaller);

        $this->withUnencryptedCookie($recaller, $login->getCookie($recaller, false)->getValue())
            ->from('/')
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('logout', absolute: false))
            ->assertRedirect(route('login', absolute: false))
            ->assertCookieExpired($recaller);

        $this->assertGuest();
    }

    public function test_registered_user_login_rejects_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'approved.engineer@desk.local',
            'status' => User::STATUS_APPROVED,
            'password' => 'securepass',
        ]);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'email' => 'approved.engineer@desk.local',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors([
                'email' => 'Those operator credentials are not correct.',
            ]);

        $this->assertGuest();
    }

    public function test_sign_out_clears_the_desk_session(): void
    {
        $this->withSession([
            'desk.authenticated' => true,
            'desk.actor_name' => 'Doer',
            'desk.actor_role' => 'QA Engineer',
        ])
            ->from('/')
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('logout', absolute: false))
            ->assertRedirect(route('login', absolute: false));

        $this->get('/')->assertRedirect(route('login', absolute: false));
    }
}
