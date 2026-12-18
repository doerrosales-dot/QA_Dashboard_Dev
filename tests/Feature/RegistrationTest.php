<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $authenticateDesk = false;

    public function test_registration_page_is_available_from_login(): void
    {
        config(['desk.password' => 'ledger-secret']);

        $this->get(route('login', absolute: false))
            ->assertOk()
            ->assertSee(route('register', absolute: false), false)
            ->assertSee('Register for QA Lead approval', false);

        $this->get(route('register', absolute: false))
            ->assertOk()
            ->assertSee('Submit for approval', false)
            ->assertDontSee('value="qa_lead"', false);
    }

    public function test_registration_creates_a_pending_user(): void
    {
        $this->from(route('register', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('register.store', absolute: false), [
                'name' => 'New Hire',
                'email' => 'new.hire@desk.local',
                'role' => User::ROLE_QA_ENGINEER,
                'password' => 'securepass',
                'password_confirmation' => 'securepass',
            ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'email' => 'new.hire@desk.local',
            'role' => User::ROLE_QA_ENGINEER,
            'status' => User::STATUS_PENDING,
        ]);
    }

    public function test_pending_user_cannot_sign_in(): void
    {
        User::factory()->pending()->create([
            'email' => 'pending@desk.local',
            'password' => Hash::make('securepass'),
        ]);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'email' => 'pending@desk.local',
                'password' => 'securepass',
            ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors([
                'email' => 'Your registration is waiting for QA Lead approval.',
            ]);
    }

    public function test_rejected_user_cannot_sign_in(): void
    {
        User::factory()->rejected()->create([
            'email' => 'rejected@desk.local',
            'password' => Hash::make('securepass'),
        ]);

        $this->from(route('login', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('login.store', absolute: false), [
                'email' => 'rejected@desk.local',
                'password' => 'securepass',
            ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors([
                'email' => 'This registration was rejected. Contact a QA Lead for help.',
            ]);
    }

    public function test_registration_cannot_request_qa_lead_role(): void
    {
        $this->from(route('register', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('register.store', absolute: false), [
                'name' => 'Would Be Lead',
                'email' => 'lead.try@desk.local',
                'role' => User::ROLE_QA_LEAD,
                'password' => 'securepass',
                'password_confirmation' => 'securepass',
            ])
            ->assertRedirect(route('register', absolute: false))
            ->assertSessionHasErrors('role');
    }
}
