<?php

namespace App\Providers;

use App\Modules\AuthTenant\Services\PlatformSettingsService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(PlatformSettingsService $platformSettings): void
    {
        $this->ensurePreInstallSafety();

        $platformSettings->applyToConfig();
    }

    /**
     * Prevent session/cache/encryption crashes when the web installer runs before DB setup.
     */
    private function ensurePreInstallSafety(): void
    {
        if ($this->app->runningInConsole() || $this->app->runningUnitTests()) {
            return;
        }

        $lockPath = (string) config('stitch_clean.install_lock_path', storage_path('installed'));
        if (file_exists($lockPath)) {
            return;
        }

        if (config('session.driver') === 'database' && ! $this->hasDatabaseTable('sessions')) {
            config(['session.driver' => 'file']);
        }

        if (config('cache.default') === 'database' && ! $this->hasDatabaseTable('cache')) {
            config(['cache.default' => 'file']);
        }

        if (empty(config('app.key'))) {
            $this->bootstrapInstallerAppKey();
        }
    }

    private function hasDatabaseTable(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }

    private function bootstrapInstallerAppKey(): void
    {
        $envPath = base_path('.env');
        $examplePath = base_path('.env.example');

        if (! file_exists($envPath) && file_exists($examplePath) && is_writable(base_path())) {
            @copy($examplePath, $envPath);
        }

        $key = 'base64:'.base64_encode(random_bytes(32));
        config(['app.key' => $key]);

        if (file_exists($envPath) && is_writable($envPath)) {
            $content = (string) file_get_contents($envPath);
            if (preg_match('/^#?\s*APP_KEY=.*$/m', $content)) {
                $content = (string) preg_replace('/^#?\s*APP_KEY=.*$/m', "APP_KEY={$key}", $content, 1);
            } else {
                $content .= PHP_EOL."APP_KEY={$key}";
            }
            @file_put_contents($envPath, $content);
        }
    }
}
