<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_desk_qa_engineer_cannot_open_admin_users(): void
    {
        $this->get(route('admin.users.index', absolute: false))
            ->assertForbidden();
    }

    public function test_shared_desk_qa_lead_can_open_admin_and_sees_nav_link(): void
    {
        User::factory()->create([
            'email' => 'qa.tester@desk.local',
        ]);

        $this->withSession([
            'desk.authenticated' => true,
            'desk.actor_name' => 'admin',
            'desk.actor_role' => 'QA Lead',
        ])
            ->get(route('admin.users.index', absolute: false))
            ->assertOk()
            ->assertSee('Registered users', false)
            ->assertSee('Admin', false)
            ->assertSee('qa.tester@desk.local', false);

        $this->withSession([
            'desk.authenticated' => true,
            'desk.actor_name' => 'admin',
            'desk.actor_role' => 'QA Lead',
        ])
            ->get(route('cards.index', absolute: false))
            ->assertOk()
            ->assertSee('href="'.route('admin.users.index', absolute: false).'"', false);
    }

    public function test_non_admin_operator_cannot_open_admin_users(): void
    {
        $engineer = User::factory()->create([
            'role' => User::ROLE_QA_ENGINEER,
        ]);

        $this->actingAs($engineer)
            ->withSession([
                'desk.authenticated' => true,
                'desk.actor_name' => $engineer->name,
                'desk.actor_role' => $engineer->deskRoleLabel(),
                'desk.user_id' => $engineer->id,
            ])
            ->get(route('admin.users.index', absolute: false))
            ->assertForbidden();
    }

    public function test_qa_lead_can_list_registered_users(): void
    {
        $admin = User::factory()->qaLead()->create([
            'email' => 'qa.lead@desk.local',
        ]);
        $engineer = User::factory()->create([
            'email' => 'qa.tester@desk.local',
        ]);

        $this->actingAs($admin)
            ->withSession([
                'desk.authenticated' => true,
                'desk.actor_name' => $admin->name,
                'desk.actor_role' => $admin->deskRoleLabel(),
                'desk.user_id' => $admin->id,
            ])
            ->get(route('admin.users.index', absolute: false))
            ->assertOk()
            ->assertSee('Registered users', false)
            ->assertSee('qa.lead@desk.local', false)
            ->assertSee('qa.tester@desk.local', false)
            ->assertSee(route('admin.users.edit', $engineer, absolute: false), false);
    }

    public function test_qa_lead_can_update_credentials(): void
    {
        $admin = User::factory()->qaLead()->create();
        $target = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@desk.local',
            'role' => User::ROLE_QA_ENGINEER,
            'password' => Hash::make('old-password'),
        ]);

        $this->actingAs($admin)
            ->withSession([
                'desk.authenticated' => true,
                'desk.actor_name' => $admin->name,
                'desk.actor_role' => $admin->deskRoleLabel(),
                'desk.user_id' => $admin->id,
            ])
            ->from(route('admin.users.edit', $target, absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->patch(route('admin.users.update', $target, absolute: false), [
                'name' => 'New Name',
                'email' => 'new@desk.local',
                'role' => User::ROLE_DEVELOPER,
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect(route('admin.users.index', absolute: false));

        $target->refresh();

        $this->assertSame('New Name', $target->name);
        $this->assertSame('new@desk.local', $target->email);
        $this->assertSame(User::ROLE_DEVELOPER, $target->role);
        $this->assertTrue(Hash::check('new-password', $target->password));
    }

    public function test_password_can_be_left_unchanged_when_blank(): void
    {
        $admin = User::factory()->opsApprover()->create();
        $target = User::factory()->create([
            'password' => Hash::make('keep-password'),
        ]);

        $this->actingAs($admin)
            ->withSession([
                'desk.authenticated' => true,
                'desk.actor_name' => $admin->name,
                'desk.actor_role' => $admin->deskRoleLabel(),
                'desk.user_id' => $admin->id,
            ])
            ->from(route('admin.users.edit', $target, absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->patch(route('admin.users.update', $target, absolute: false), [
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->role,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.users.index', absolute: false));

        $this->assertTrue(Hash::check('keep-password', $target->fresh()->password));
    }

    public function test_qa_lead_can_register_a_user(): void
    {
        $admin = User::factory()->qaLead()->create();

        $this->actingAs($admin)
            ->withSession([
                'desk.authenticated' => true,
                'desk.actor_name' => $admin->name,
                'desk.actor_role' => $admin->deskRoleLabel(),
                'desk.user_id' => $admin->id,
            ])
            ->from(route('admin.users.create', absolute: false))
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('admin.users.store', absolute: false), [
                'name' => 'New Operator',
                'email' => 'new.ops@desk.local',
                'role' => User::ROLE_QA_ENGINEER,
                'password' => 'securepass',
                'password_confirmation' => 'securepass',
            ])
            ->assertRedirect(route('admin.users.index', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'new.ops@desk.local',
            'role' => User::ROLE_QA_ENGINEER,
        ]);
    }
}
