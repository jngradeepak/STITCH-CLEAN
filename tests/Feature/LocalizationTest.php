<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_hindi_and_english_language_switching_works_inside_app_and_is_hidden_on_home_and_login(): void
    {
        $this->seed(StitchCleanSeeder::class);

        // Home page and login page must NOT show the language switcher.
        $this->get('/')
            ->assertOk()
            ->assertDontSee(route('locale.switch'), false);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee(route('locale.switch'), false);

        // Enum labels respect active locale.
        app()->setLocale('hi');
        $this->assertSame('बुक किया गया', OrderStatus::BOOKED->label());
        $this->assertSame('शॉप मालिक', UserRole::SHOP_OWNER->label());

        // Shop Owner can switch to Hindi inside the app and sees Hindi across all core tenant pages.
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Hindi Owner',
            'shop_name' => 'Kala Tailors',
            'email' => 'hindi.owner@tailors.in',
            'phone' => '9812345999',
            'password' => 'Password123',
        ]);

        $this->actingAs($shop['user']);
        $this->post('/locale', ['locale' => 'hi'])->assertRedirect();
        $this->withSession(['locale' => 'hi']);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee(route('locale.switch'), false)
            ->assertSee('सक्रिय ऑर्डर्स')
            ->assertSee('त्वरित कार्य');

        $this->get('/orders')
            ->assertOk()
            ->assertSee('ऑर्डर्स')
            ->assertSee('अभी कोई ऑर्डर बुक नहीं हुआ है।');

        $this->get('/customers')
            ->assertOk()
            ->assertSee('ग्राहक डायरेक्टरी');

        $this->get('/deliveries')
            ->assertOk()
            ->assertSee('डिलीवरी व ऑर्डर डेस्क');

        $this->get('/workshop')
            ->assertOk()
            ->assertSee('वर्कशॉप व कारीगर बोर्ड');

        $this->get('/reports')
            ->assertOk()
            ->assertSee('रिपोर्ट्स व एनालिटिक्स');

        $this->get('/settings/shop')
            ->assertOk()
            ->assertSee('शॉप सेटिंग्स');

        // Super Admin sees Hindi across admin pages.
        $superAdmin = User::query()->create([
            'name' => 'Platform Admin',
            'email' => 'hindi.admin@stitchclean.com',
            'phone' => '9000000066',
            'password' => 'Password123',
            'role_type' => UserRole::SUPER_ADMIN->value,
            'status' => 'active',
        ]);

        $this->actingAs($superAdmin);
        $this->withSession(['locale' => 'hi']);

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('प्लेटफ़ॉर्म ओवरव्यू')
            ->assertSee('शॉप्स प्रबंधित करें');

        $this->get('/admin/website-settings')
            ->assertOk()
            ->assertSee('वेबसाइट सेटिंग्स');

        $this->get('/admin/smtp-settings')
            ->assertOk()
            ->assertSee('SMTP व ईमेल सेटिंग्स');

        // Switching back to English restores English labels.
        $this->post('/locale', ['locale' => 'en'])->assertRedirect();
        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Platform Overview')
            ->assertSee('Manage Shops');
    }
}
