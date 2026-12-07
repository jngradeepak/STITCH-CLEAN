<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Models\CompanyUser;
use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\Subscriptions\Models\Plan;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTenantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StitchCleanSeeder::class);
    }

    public function test_shop_owner_can_register_via_web_and_access_dashboard(): void
    {
        $response = $this->post('/register', [
            'owner_name' => 'Deepak Jangra',
            'shop_name' => 'Sirsa Heritage Tailors',
            'email' => 'deepak@sirsatailors.in',
            'phone' => '9876543210',
            'address' => 'Rori Bazaar, Sirsa',
            'tax_mode' => 'non_gst',
            'password' => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $company = Company::query()->where('name', 'Sirsa Heritage Tailors')->firstOrFail();
        $this->assertDatabaseHas('branches', [
            'company_id' => $company->id,
            'name' => 'Main Branch',
            'is_default' => true,
        ]);
        $this->assertDatabaseHas('subscriptions', [
            'company_id' => $company->id,
            'status' => 'trial',
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Sirsa Heritage Tailors');
    }

    public function test_user_can_login_with_phone_or_email(): void
    {
        app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Amit Verma',
            'shop_name' => 'Verma Dry Clean',
            'email' => 'amit@vermadryclean.in',
            'phone' => '9998887776',
            'password' => 'Password123',
        ]);

        $this->post('/login', [
            'login' => '9998887776',
            'password' => 'Password123',
        ])->assertRedirect('/dashboard');

        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', [
            'login' => 'amit@vermadryclean.in',
            'password' => 'Password123',
        ])->assertRedirect('/dashboard');
    }

    public function test_shop_owner_can_manage_settings_and_staff_while_karigar_is_restricted(): void
    {
        $setup = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Owner One',
            'shop_name' => 'Royal Boutique',
            'email' => 'owner@royalboutique.in',
            'phone' => '9812345678',
            'password' => 'Password123',
        ]);

        $this->actingAs($setup['user']);

        $this->put('/settings/shop', [
            'name' => 'Royal Boutique & Dryclean',
            'phone' => '9812345678',
            'address' => 'Hisar Road, Sirsa',
            'gstin' => '06ABCDE1234F1Z5',
            'tax_mode' => 'gst',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'invoice_prefix' => 'RBD',
        ])->assertRedirect('/settings/shop');

        $this->assertDatabaseHas('companies', [
            'id' => $setup['company']->id,
            'name' => 'Royal Boutique & Dryclean',
            'tax_mode' => 'gst',
            'invoice_prefix' => 'RBD',
        ]);

        $this->post('/staff', [
            'name' => 'Ramesh Karigar',
            'email' => 'ramesh@royalboutique.in',
            'phone' => '9811122233',
            'password' => 'Karigar123',
            'role_name' => UserRole::MASTER_KARIGAR->value,
            'branch_id' => $setup['branch']->id,
            'wage_type' => 'piece_rate',
        ])->assertRedirect('/staff');

        $this->post('/staff', [
            'name' => 'Invalid Mixed Staff',
            'email' => 'mixed@royalboutique.in',
            'phone' => '9811122299',
            'password' => 'Karigar123',
            'role_name' => UserRole::COUNTER_STAFF->value,
            'branch_id' => $setup['branch']->id,
            'wage_type' => 'mixed',
        ])->assertSessionHasErrors('wage_type');

        $karigar = User::query()->where('email', 'ramesh@royalboutique.in')->firstOrFail();

        $this->actingAs($karigar);
        $this->get('/dashboard')->assertOk();
        $this->get('/settings/shop')->assertForbidden();
        $this->get('/staff')->assertForbidden();

        // Owner edits the staff member (details, role, wage type, and password).
        $this->actingAs($setup['user']);
        $karigarMembership = CompanyUser::withoutGlobalScopes()
            ->where('user_id', $karigar->id)
            ->firstOrFail();

        $this->get('/staff')
            ->assertOk()
            ->assertSee(route('tenant.staff.update', $karigarMembership), false)
            ->assertSee('data-edit-staff', false);

        $this->put("/staff/{$karigarMembership->id}", [
            'name' => 'Ramesh Master Updated',
            'email' => 'ramesh.updated@royalboutique.in',
            'phone' => '9811122244',
            'role_name' => UserRole::COUNTER_STAFF->value,
            'branch_id' => $setup['branch']->id,
            'wage_type' => 'monthly',
            'monthly_salary' => 18000,
            'password' => 'UpdatedPass123',
        ])->assertRedirect('/staff')->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $karigar->id,
            'name' => 'Ramesh Master Updated',
            'email' => 'ramesh.updated@royalboutique.in',
            'phone' => '9811122244',
            'role_type' => UserRole::COUNTER_STAFF->value,
        ]);

        $this->assertDatabaseHas('company_users', [
            'id' => $karigarMembership->id,
            'role_name' => UserRole::COUNTER_STAFF->value,
            'wage_type' => 'monthly',
            'monthly_salary' => '18000.00',
        ]);

        // Last active Shop Owner cannot demote themselves; if another Shop Owner exists, role change succeeds.
        $ownerMembership = CompanyUser::withoutGlobalScopes()
            ->where('user_id', $setup['user']->id)
            ->firstOrFail();

        $this->put("/staff/{$ownerMembership->id}", [
            'name' => 'Owner One',
            'email' => 'owner@royalboutique.in',
            'phone' => '9812345678',
            'role_name' => UserRole::COUNTER_STAFF->value,
            'branch_id' => $setup['branch']->id,
            'wage_type' => 'monthly',
        ])->assertSessionHasErrors('role_name');

        // Promote the updated staff member to Shop Owner, then the original owner can change their own role.
        $this->put("/staff/{$karigarMembership->id}", [
            'name' => 'Ramesh Master Updated',
            'email' => 'ramesh.updated@royalboutique.in',
            'phone' => '9811122244',
            'role_name' => UserRole::SHOP_OWNER->value,
            'branch_id' => $setup['branch']->id,
            'wage_type' => 'monthly',
            'monthly_salary' => 18000,
        ])->assertRedirect('/staff');

        $this->put("/staff/{$ownerMembership->id}", [
            'name' => 'Owner One',
            'email' => 'owner@royalboutique.in',
            'phone' => '9812345678',
            'role_name' => UserRole::COUNTER_STAFF->value,
            'branch_id' => $setup['branch']->id,
            'wage_type' => 'monthly',
        ])->assertRedirect('/dashboard');

        // Switch to the newly promoted Shop Owner, restore original owner role, and continue deactivation checks.
        $this->actingAs($karigar->fresh());
        $this->put("/staff/{$ownerMembership->id}", [
            'name' => 'Owner One',
            'email' => 'owner@royalboutique.in',
            'phone' => '9812345678',
            'role_name' => UserRole::SHOP_OWNER->value,
            'branch_id' => $setup['branch']->id,
            'wage_type' => 'monthly',
        ])->assertRedirect('/staff');

        // Owner deactivates the karigar and verifies access is blocked.
        $this->actingAs($setup['user']->fresh());
        $membership = CompanyUser::withoutGlobalScopes()
            ->where('user_id', $karigar->id)
            ->firstOrFail();

        $this->patch("/staff/{$membership->id}/status")->assertRedirect();

        $this->actingAs($karigar->fresh());
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_api_auth_and_tenant_endpoints_work_with_sanctum(): void
    {
        $registerResponse = $this->postJson('/api/v1/auth/register-shop', [
            'owner_name' => 'API Owner',
            'shop_name' => 'API Stitch Studio',
            'email' => 'api@stitch.in',
            'phone' => '9000011111',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $registerResponse->assertCreated()
            ->assertJsonStructure(['token', 'user', 'company', 'branch']);

        $token = $registerResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('company.name', 'API Stitch Studio')
            ->assertJsonPath('roles.0', UserRole::SHOP_OWNER->value);

        $this->withToken($token)
            ->postJson('/api/v1/tenant/staff', [
                'name' => 'Counter Staff',
                'email' => 'counter@stitch.in',
                'phone' => '9000022222',
                'password' => 'Password123',
                'role_name' => UserRole::COUNTER_STAFF->value,
                'wage_type' => 'monthly',
                'monthly_salary' => 14000,
            ])
            ->assertCreated()
            ->assertJsonPath('staff.role_name', UserRole::COUNTER_STAFF->value);

        $counter = User::query()->where('email', 'counter@stitch.in')->firstOrFail();
        Sanctum::actingAs($counter);

        $this->getJson('/api/v1/tenant/staff')->assertForbidden();
    }

    public function test_user_can_request_and_reset_password(): void
    {
        Notification::fake();

        $setup = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Reset Owner',
            'shop_name' => 'Reset Tailors',
            'email' => 'reset@tailors.in',
            'phone' => '9876511122',
            'password' => 'OldPassword123',
        ]);

        $this->get('/forgot-password')->assertOk()->assertSee('Reset your password');

        $this->post('/forgot-password', [
            'email' => 'reset@tailors.in',
        ])->assertSessionHas('status');

        $resetToken = null;
        Notification::assertSentTo($setup['user'], ResetPassword::class, function (ResetPassword $notification) use (&$resetToken): bool {
            $resetToken = $notification->token;

            return true;
        });

        $this->assertNotNull($resetToken);

        $this->get("/reset-password/{$resetToken}?email=reset@tailors.in")
            ->assertOk()
            ->assertSee('Choose a new password');

        $this->post('/reset-password', [
            'token' => $resetToken,
            'email' => 'reset@tailors.in',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect('/login')->assertSessionHas('status');

        $this->post('/login', [
            'login' => 'reset@tailors.in',
            'password' => 'NewPassword123',
        ])->assertRedirect('/dashboard');
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', [
                'login' => 'missing@example.com',
                'password' => 'WrongPassword123',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'login' => 'missing@example.com',
            'password' => 'WrongPassword123',
        ])->assertStatus(429);
    }

    public function test_super_admin_can_assign_plan_to_tenant_without_transaction_id(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Tenant Owner',
            'shop_name' => 'Tenant Shop',
            'email' => 'tenant@shop.in',
            'phone' => '9876543210',
            'password' => 'Password123',
        ]);

        $superAdmin = User::query()->create([
            'name' => 'Platform Admin',
            'email' => 'superadmin@stitchclean.com',
            'phone' => '9000000088',
            'password' => 'Password123',
            'role_type' => UserRole::SUPER_ADMIN->value,
            'status' => 'active',
        ]);
        $plan = Plan::query()->where('is_active', true)->orderByDesc('price_inr')->firstOrFail();

        $this->actingAs($superAdmin)
            ->from('/admin/tenants')
            ->post("/admin/tenants/{$shop['company']->id}/assign-plan", [
                'plan_id' => $plan->id,
                'currency' => 'INR',
            ])
            ->assertRedirect('/admin/tenants')
            ->assertSessionHas('status', "Assigned {$plan->name} to {$shop['company']->name}.");

        $this->assertDatabaseHas('subscriptions', [
            'company_id' => $shop['company']->id,
            'plan_id' => $plan->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('saas_payments', [
            'company_id' => $shop['company']->id,
            'gateway' => 'manual',
            'currency' => 'INR',
            'status' => 'captured',
        ]);
    }

    public function test_authenticated_user_can_update_own_profile_and_password(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Profile Owner',
            'shop_name' => 'Profile Boutique',
            'email' => 'profile@boutique.in',
            'phone' => '9876501122',
            'password' => 'OldPass123',
        ]);

        $otherUser = User::query()->create([
            'name' => 'Other User',
            'email' => 'taken@boutique.in',
            'phone' => '9876509988',
            'password' => 'Password123',
            'role_type' => UserRole::SUPER_ADMIN->value,
            'status' => 'active',
        ]);

        $this->actingAs($shop['user']);

        $this->get('/profile')
            ->assertOk()
            ->assertSee('Profile Owner')
            ->assertSee('profile@boutique.in');

        // Cannot steal another user's email.
        $this->put('/profile', [
            'name' => 'Profile Owner Updated',
            'email' => $otherUser->email,
            'phone' => '9876501133',
        ])->assertSessionHasErrors('email');

        // Update name, email, and phone.
        $this->put('/profile', [
            'name' => 'Profile Owner Updated',
            'email' => 'profile.new@boutique.in',
            'phone' => '9876501133',
        ])->assertRedirect('/profile')
            ->assertSessionHas('status', 'Profile updated successfully.');

        $freshUser = $shop['user']->fresh();
        $this->assertSame('Profile Owner Updated', $freshUser->name);
        $this->assertSame('profile.new@boutique.in', $freshUser->email);
        $this->assertSame('9876501133', $freshUser->phone);

        // Wrong current password is rejected.
        $this->put('/profile/password', [
            'current_password' => 'WrongPass123',
            'password' => 'NewPass1234',
            'password_confirmation' => 'NewPass1234',
        ])->assertSessionHasErrors('current_password');

        // Valid current password updates password and allows login with new password.
        $this->put('/profile/password', [
            'current_password' => 'OldPass123',
            'password' => 'NewPass1234',
            'password_confirmation' => 'NewPass1234',
        ])->assertRedirect('/profile')
            ->assertSessionHas('status', 'Password updated successfully.');

        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', [
            'login' => 'profile.new@boutique.in',
            'password' => 'NewPass1234',
        ])->assertRedirect('/dashboard');
    }
}
