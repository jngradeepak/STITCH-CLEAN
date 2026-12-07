<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Models\PlatformSetting;
use App\Modules\AuthTenant\Services\PlatformSettingsService;
use App\Modules\AuthTenant\Services\ShopOnboardingService;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuperAdminWebsiteAndSmtpSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_super_admin_cannot_access_website_or_smtp_settings(): void
    {
        $this->seed(StitchCleanSeeder::class);

        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Shop Owner',
            'shop_name' => 'Alpha Tailors',
            'email' => 'alpha.owner@tailors.in',
            'phone' => '9812345001',
            'password' => 'Password123',
        ]);

        $this->actingAs($shop['user']);

        $this->get('/admin/website-settings')->assertForbidden();
        $this->put('/admin/website-settings', ['site_name' => 'Hacked', 'website_hero_title' => 'X'])->assertForbidden();
        $this->get('/admin/smtp-settings')->assertForbidden();
        $this->put('/admin/smtp-settings', [
            'mail_mailer' => 'log',
            'mail_from_address' => 'test@example.com',
            'mail_from_name' => 'Test',
        ])->assertForbidden();
        $this->post('/admin/smtp-settings/test', ['test_email' => 'test@example.com'])->assertForbidden();
    }

    public function test_super_admin_can_manage_website_logo_messages_header_and_footer(): void
    {
        Storage::fake('public');
        $this->seed(StitchCleanSeeder::class);

        $superAdmin = User::query()->create([
            'name' => 'Platform Admin',
            'email' => 'super.web@stitchclean.com',
            'phone' => '9000000088',
            'password' => 'Password123',
            'role_type' => UserRole::SUPER_ADMIN->value,
            'status' => 'active',
        ]);

        $this->actingAs($superAdmin);

        $this->get('/admin/website-settings')
            ->assertOk()
            ->assertSee('Website Settings')
            ->assertSee('Branding, Logo');

        $logoFile = UploadedFile::fake()->image('brand-logo.png', 240, 80);
        $faviconFile = UploadedFile::fake()->image('favicon.png', 32, 32);

        $this->put('/admin/website-settings', [
            'site_name' => 'Royal Stitch Studio',
            'site_tagline' => 'Custom Bespoke & Dry Cleaning Suite',
            'site_logo_text' => 'RSS',
            'site_logo' => $logoFile,
            'site_favicon' => $faviconFile,
            'website_announcement_enabled' => '1',
            'website_announcement_text' => 'Grand Festive Offer: 20% off Annual Plans!',
            'website_announcement_link_text' => 'View Plans',
            'website_announcement_link_url' => '#pricing',
            'website_auth_notice' => 'Support desk is open 9 AM to 8 PM IST.',
            'header_links' => [
                ['label' => 'Our Features', 'url' => '#features'],
                ['label' => 'Plans', 'url' => '#pricing'],
            ],
            'website_header_login_text' => 'Owner Login',
            'website_header_cta_text' => 'Join Now',
            'website_header_show_locale' => '1',
            'website_hero_badge' => 'Trusted by 500+ Tailors',
            'website_hero_title' => 'Smart Tailoring & Laundry Software',
            'website_hero_subtitle' => 'Manage bookings, measurements, and karigars effortlessly.',
            'website_hero_primary_cta_text' => 'Create Shop Account',
            'website_hero_secondary_cta_text' => 'Counter Sign In',
            'website_show_features' => '1',
            'website_features_title' => 'Everything Your Shop Needs',
            'website_features_subtitle' => 'Built for speed at the counter.',
            'feature_items' => [
                ['badge' => 'POS', 'title' => 'Fast Billing', 'description' => 'Create orders in seconds.'],
            ],
            'website_show_workflows' => '1',
            'website_workflow_1_title' => 'Bespoke Tailoring Flow',
            'website_workflow_1_description' => 'Measure -> Cut -> Stitch -> Deliver',
            'website_workflow_2_title' => 'Express Dry Clean Flow',
            'website_workflow_2_description' => 'Tag -> Wash -> Steam -> Pack',
            'website_show_pricing' => '1',
            'website_pricing_title' => 'Transparent Pricing',
            'website_pricing_subtitle' => 'Upgrade anytime.',
            'website_pricing_cta_text' => 'Choose Plan',
            'website_footer_description' => 'All-in-one software for modern boutiques.',
            'footer_links' => [
                ['label' => 'Contact Support', 'url' => 'mailto:care@royalstitch.in'],
            ],
            'website_contact_email' => 'care@royalstitch.in',
            'website_contact_phone' => '+91 98989 11111',
            'website_contact_address' => 'Jaipur, India',
            'website_footer_copyright' => '© {year} {site_name}. Built with pride.',
            'website_footer_bottom_note' => 'v2.0 Platform',
            'website_meta_description' => 'Royal Stitch Studio tailoring POS.',
        ])->assertRedirect('/admin/website-settings');

        $website = app(PlatformSettingsService::class)->website();
        $this->assertSame('Royal Stitch Studio', $website['site_name']);
        $this->assertNotNull($website['site_logo_path']);
        $this->assertNotNull($website['site_favicon_path']);
        Storage::disk('public')->assertExists($website['site_logo_path']);
        Storage::disk('public')->assertExists($website['site_favicon_path']);

        // Storefront renders all customized sections.
        $this->get('/')
            ->assertOk()
            ->assertSee('Royal Stitch Studio')
            ->assertSee('Grand Festive Offer: 20% off Annual Plans!')
            ->assertSee('Our Features')
            ->assertSee('Open Dashboard')
            ->assertSee('Smart Tailoring &amp; Laundry Software', false)
            ->assertSee('Fast Billing')
            ->assertSee('Bespoke Tailoring Flow')
            ->assertSee('All-in-one software for modern boutiques.')
            ->assertSee('care@royalstitch.in')
            ->assertSee('+91 98989 11111')
            ->assertSee('Built with pride.')
            ->assertSee('v2.0 Platform')
            ->assertSee($website['site_logo_path']);

        // Guest storefront & auth layout show header login/CTA, branding, and auth notice when logged out.
        $this->post('/logout');
        $this->get('/')
            ->assertOk()
            ->assertSee('Owner Login')
            ->assertSee('Join Now');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Royal Stitch Studio')
            ->assertSee('Custom Bespoke &amp; Dry Cleaning Suite', false)
            ->assertSee('Support desk is open 9 AM to 8 PM IST.');

        // Re-applying from DB restores app.name and website settings after config reset.
        config(['app.name' => 'Stitch & Clean', 'stitch_clean.website.site_name' => 'Stitch & Clean']);
        app(PlatformSettingsService::class)->applyToConfig();
        $this->assertSame('Royal Stitch Studio', config('app.name'));

        // Removing uploaded logo deletes the file from storage.
        $oldLogo = $website['site_logo_path'];
        $this->actingAs($superAdmin);
        $this->put('/admin/website-settings', [
            'site_name' => 'Royal Stitch Studio',
            'site_logo_text' => 'RSS',
            'remove_site_logo' => '1',
            'website_hero_title' => 'Smart Tailoring & Laundry Software',
        ])->assertRedirect('/admin/website-settings');

        Storage::disk('public')->assertMissing($oldLogo);
        $this->assertNull(app(PlatformSettingsService::class)->website()['site_logo_path']);
    }

    public function test_super_admin_can_configure_smtp_settings_and_send_test_email(): void
    {
        $this->seed(StitchCleanSeeder::class);

        $superAdmin = User::query()->create([
            'name' => 'SMTP Admin',
            'email' => 'smtp.admin@stitchclean.com',
            'phone' => '9000000077',
            'password' => 'Password123',
            'role_type' => UserRole::SUPER_ADMIN->value,
            'status' => 'active',
        ]);

        $this->actingAs($superAdmin);

        $this->get('/admin/smtp-settings')
            ->assertOk()
            ->assertSee('SMTP &amp; Email Settings', false)
            ->assertSee('Send Test Email');

        $this->put('/admin/smtp-settings', [
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.example.org',
            'mail_port' => 465,
            'mail_encryption' => 'smtps',
            'mail_username' => 'mailer@example.org',
            'mail_password' => 'super-secret-smtp-pass',
            'mail_from_address' => 'noreply@example.org',
            'mail_from_name' => 'Royal Stitch Mailer',
            'mail_ehlo_domain' => 'example.org',
        ])->assertRedirect('/admin/smtp-settings');

        $storedPassword = PlatformSetting::query()->where('key', 'mail_password')->value('value');
        $this->assertNotNull($storedPassword);
        $this->assertNotSame('super-secret-smtp-pass', $storedPassword);
        $this->assertSame('super-secret-smtp-pass', Crypt::decryptString($storedPassword));

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.example.org', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('noreply@example.org', config('mail.from.address'));
        $this->assertSame('Royal Stitch Mailer', config('mail.from.name'));

        // Leaving password blank preserves the encrypted password while updating other fields.
        $this->put('/admin/smtp-settings', [
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.updated.org',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => 'mailer@updated.org',
            'mail_password' => '',
            'mail_from_address' => 'support@updated.org',
            'mail_from_name' => 'Updated Mailer',
        ])->assertRedirect('/admin/smtp-settings');

        $this->assertSame('super-secret-smtp-pass', Crypt::decryptString(
            (string) PlatformSetting::query()->where('key', 'mail_password')->value('value')
        ));

        config([
            'mail.default' => 'log',
            'mail.mailers.smtp.host' => null,
            'mail.mailers.smtp.password' => null,
            'mail.mailers.smtp.scheme' => null,
        ]);
        app(PlatformSettingsService::class)->applyToConfig();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.updated.org', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('smtp', config('mail.mailers.smtp.scheme'));
        $this->assertTrue((bool) config('mail.mailers.smtp.require_tls'));
        $this->assertSame('super-secret-smtp-pass', config('mail.mailers.smtp.password'));

        // Switch to log/array for in-memory test delivery and verify test email endpoint works.
        $this->put('/admin/smtp-settings', [
            'mail_mailer' => 'log',
            'mail_from_address' => 'support@updated.org',
            'mail_from_name' => 'Updated Mailer',
        ])->assertRedirect('/admin/smtp-settings');

        config(['mail.default' => 'array']);
        PlatformSetting::query()->updateOrCreate(['key' => 'mail_mailer'], ['value' => 'array']);

        $this->post('/admin/smtp-settings/test', [
            'test_email' => 'verify@example.org',
        ])->assertRedirect('/admin/smtp-settings')
            ->assertSessionHas('status');

        $sentMessages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sentMessages);
        $this->assertStringContainsString('SMTP Test Email', (string) $sentMessages[0]->getOriginalMessage()->getSubject());
    }
}
