<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\RefreshDatabase;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_desk_qa_engineer_cannot_open_admin_users(): void
    {
        $this->get(route('admin.users.index', absolute: false))
            ->assertForbidden();
    }

    public function test_shared_desk_ops_approver_cannot_open_admin_users(): void
    {
        $this->withSession([
            'desk.authenticated' => true,
            'desk.actor_name' => 'ops',
            'desk.actor_role' => 'Ops Approver',
        ])
            ->get(route('admin.users.index', absolute: false))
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
            ->assertSee('Pending registrations', false)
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

    public function test_ops_approver_operator_cannot_open_admin_users(): void
    {
        $ops = User::factory()->opsApprover()->create();

        $this->actingAs($ops)
            ->withSession([
                'desk.authenticated' => true,
                'desk.actor_name' => $ops->name,
                'desk.actor_role' => $ops->deskRoleLabel(),
                'desk.user_id' => $ops->id,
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
        $admin = User::factory()->qaLead()->create();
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

    public function test_qa_lead_can_create_an_approved_user(): void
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
            'status' => User::STATUS_APPROVED,
        ]);
    }

    public function test_qa_lead_can_approve_and_reject_pending_registrations(): void
    {
        $admin = User::factory()->qaLead()->create();
        $pending = User::factory()->pending()->create([
            'email' => 'wait@desk.local',
            'role' => User::ROLE_DEVELOPER,
        ]);
        $rejectMe = User::factory()->pending()->create([
            'email' => 'nope@desk.local',
        ]);

        $this->actingAs($admin)
            ->withSession([
                'desk.authenticated' => true,
                'desk.actor_name' => $admin->name,
                'desk.actor_role' => $admin->deskRoleLabel(),
                'desk.user_id' => $admin->id,
            ])
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('admin.users.approve', $pending, absolute: false), [
                'role' => User::ROLE_QA_ENGINEER,
            ])
            ->assertRedirect(route('admin.users.index', absolute: false));

        $pending->refresh();
        $this->assertTrue($pending->isApproved());
        $this->assertSame(User::ROLE_QA_ENGINEER, $pending->role);
        $this->assertSame($admin->id, $pending->approved_by);

        $this->actingAs($admin)
            ->withSession([
                'desk.authenticated' => true,
                'desk.actor_name' => $admin->name,
                'desk.actor_role' => $admin->deskRoleLabel(),
                'desk.user_id' => $admin->id,
            ])
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('admin.users.reject', $rejectMe, absolute: false))
            ->assertRedirect(route('admin.users.index', absolute: false));

        $this->assertTrue($rejectMe->fresh()->isRejected());
    }
}
