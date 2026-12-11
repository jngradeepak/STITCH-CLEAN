<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\AuthTenant\Enums\UserRole;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use PDO;

/**
 * Browser-based CodeCanyon setup wizard for shared hosting and VPS deployments.
 */
class InstallController extends Controller
{
    public function requirements(): View|RedirectResponse
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        $requirements = [
            'PHP >= 8.3' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'PDO Extension' => extension_loaded('pdo'),
            'PDO MySQL / SQLite' => extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite'),
            'Mbstring Extension' => extension_loaded('mbstring'),
            'OpenSSL Extension' => extension_loaded('openssl'),
            'GD Extension (Images & Barcodes)' => extension_loaded('gd'),
            'XML Extension' => extension_loaded('xml'),
            'Ctype Extension' => extension_loaded('ctype'),
            'JSON Extension' => extension_loaded('json'),
            'Fileinfo Extension' => extension_loaded('fileinfo'),
            'BCMath Extension' => extension_loaded('bcmath'),
        ];

        $permissions = [
            'storage/' => is_writable(storage_path()),
            'storage/logs/' => is_writable(storage_path('logs')),
            'bootstrap/cache/' => is_writable(base_path('bootstrap/cache')),
            '.env (or project root)' => file_exists(base_path('.env'))
                ? is_writable(base_path('.env'))
                : is_writable(base_path()),
        ];

        $allPassed = ! in_array(false, $requirements, true) && ! in_array(false, $permissions, true);

        return view('install.requirements', [
            'requirements' => $requirements,
            'permissions' => $permissions,
            'allPassed' => $allPassed,
            'phpVersion' => PHP_VERSION,
        ]);
    }

    public function database(): View|RedirectResponse
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        return view('install.database', [
            'appName' => config('app.name', 'Stitch & Clean'),
            'appUrl' => request()->getSchemeAndHttpHost(),
            'dbConnection' => config('database.default', 'mysql'),
            'saasCurrency' => config('stitch_clean.saas_currency', 'USD'),
            'currencies' => config('stitch_clean.currencies', ['USD' => 'USD — US Dollar ($)']),
        ]);
    }

    public function saveDatabase(Request $request): RedirectResponse
    {
        abort_if($this->isInstalled(), 404);

        $supportedCurrencies = array_keys((array) config('stitch_clean.currencies', ['USD' => 'USD']));

        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'app_url' => ['required', 'url', 'max:255'],
            'deployment_mode' => ['required', 'in:saas,self_hosted'],
            'saas_currency' => ['nullable', 'string', 'in:'.implode(',', $supportedCurrencies)],
            'db_connection' => ['required', 'in:mysql,sqlite'],
            'db_host' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:120'],
            'db_port' => ['required_if:db_connection,mysql', 'nullable', 'integer', 'min:1', 'max:65535'],
            'db_database' => ['required', 'string', 'max:255'],
            'db_username' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:120'],
            'db_password' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            if ($validated['db_connection'] === 'sqlite') {
                $dbPath = $validated['db_database'];
                if (! str_starts_with($dbPath, DIRECTORY_SEPARATOR) && ! preg_match('/^[A-Za-z]:\\\\/', $dbPath)) {
                    $dbPath = database_path($dbPath);
                }
                if (! file_exists($dbPath)) {
                    File::ensureDirectoryExists(dirname($dbPath));
                    touch($dbPath);
                }
                new PDO("sqlite:{$dbPath}");
            } else {
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                    $validated['db_host'],
                    (int) $validated['db_port'],
                    $validated['db_database']
                );
                new PDO($dsn, (string) $validated['db_username'], (string) ($validated['db_password'] ?? ''));
            }
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors([
                'db_connection' => 'Database connection failed: '.$e->getMessage(),
            ]);
        }

        if (! file_exists(base_path('.env')) && file_exists(base_path('.env.example'))) {
            copy(base_path('.env.example'), base_path('.env'));
        }

        $this->updateEnv([
            'APP_NAME' => $validated['app_name'],
            'APP_URL' => $validated['app_url'],
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_DEPLOYMENT_MODE' => $validated['deployment_mode'],
            'SAAS_CURRENCY' => strtoupper((string) ($validated['saas_currency'] ?? 'USD')),
            'SESSION_DRIVER' => 'file',
            'CACHE_STORE' => 'file',
            'DB_CONNECTION' => $validated['db_connection'],
            'DB_HOST' => $validated['db_host'] ?? '127.0.0.1',
            'DB_PORT' => (string) ($validated['db_port'] ?? '3306'),
            'DB_DATABASE' => $validated['db_database'],
            'DB_USERNAME' => $validated['db_username'] ?? '',
            'DB_PASSWORD' => $validated['db_password'] ?? '',
        ]);

        if (empty(config('app.key'))) {
            Artisan::call('key:generate', ['--force' => true]);
        }

        try {
            Artisan::call('config:clear');
        } catch (\Throwable) {
            // Safe fallback on hosts without writable bootstrap/cache.
        }

        return redirect()->route('install.setup')
            ->with('status', 'Database connected and .env saved. Now run migrations and create your Super Admin.');
    }

    public function setup(): View|RedirectResponse
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        return view('install.setup');
    }

    public function finish(Request $request): RedirectResponse
    {
        abort_if($this->isInstalled(), 404);

        $validated = $request->validate([
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'string', 'email', 'max:255'],
            'admin_phone' => ['required', 'string', 'max:25'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
            'load_demo_data' => ['nullable', 'boolean'],
        ]);

        try {
            DB::purge();
            Artisan::call('migrate', ['--force' => true]);

            if ($request->boolean('load_demo_data')) {
                Artisan::call('db:seed', ['--class' => DemoDataSeeder::class, '--force' => true]);
            } else {
                Artisan::call('db:seed', ['--class' => StitchCleanSeeder::class, '--force' => true]);
            }

            User::query()->updateOrCreate(
                ['email' => $validated['admin_email']],
                [
                    'name' => $validated['admin_name'],
                    'phone' => $validated['admin_phone'],
                    'password' => $validated['admin_password'],
                    'role_type' => UserRole::SUPER_ADMIN->value,
                    'status' => 'active',
                ]
            );
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors([
                'install' => 'Installation failed while migrating or seeding database: '.$e->getMessage(),
            ]);
        }

        if (empty(config('app.key'))) {
            try {
                Artisan::call('key:generate', ['--force' => true]);
            } catch (\Throwable) {
                // Keep existing runtime key if .env is read-only.
            }
        }

        $this->ensurePublicStorageLink();

        $lockPath = $this->lockPath();
        File::ensureDirectoryExists(dirname($lockPath));
        file_put_contents($lockPath, 'Installed at '.now()->toIso8601String()."\n");

        return redirect()->route('login')
            ->with('status', 'Installation complete! Sign in with your Super Admin credentials.');
    }

    private function isInstalled(): bool
    {
        if (file_exists($this->lockPath())) {
            return true;
        }

        return $this->hasExistingUsers();
    }

    private function hasExistingUsers(): bool
    {
        try {
            return Schema::hasTable('users') && User::query()->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    private function lockPath(): string
    {
        return (string) config('stitch_clean.install_lock_path', storage_path('installed'));
    }

    /**
     * Repairs broken/empty public/storage entries left after zip extraction
     * and creates the storage symlink when the host permits it.
     */
    private function ensurePublicStorageLink(): void
    {
        $linkPath = public_path('storage');
        $expectedTarget = realpath(storage_path('app/public'));

        if (is_link($linkPath)) {
            $currentTarget = realpath($linkPath);
            if ($currentTarget === false || ($expectedTarget !== false && $currentTarget !== $expectedTarget)) {
                if (! @unlink($linkPath)) {
                    @rmdir($linkPath);
                }
            }
        } elseif (is_dir($linkPath)) {
            $entries = array_values(array_diff(scandir($linkPath) ?: [], ['.', '..', '.gitignore']));
            if ($entries === []) {
                File::deleteDirectory($linkPath);
            }
        }

        if (! file_exists($linkPath) && ! is_link($linkPath)) {
            try {
                Artisan::call('storage:link');
            } catch (\Throwable) {
                // Shared hosts without symlink permission fall back to the /storage/{path} route.
            }
        }
    }

    /**
     * @param  array<string, string>  $pairs
     */
    private function updateEnv(array $pairs): void
    {
        $envPath = base_path('.env');
        $content = file_exists($envPath) ? (string) file_get_contents($envPath) : '';

        foreach ($pairs as $key => $value) {
            $cleanValue = str_replace(["\r", "\n"], '', $value);
            $formatted = preg_match('/\s|[#"\'$\\\\]/', $cleanValue)
                ? '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $cleanValue).'"'
                : $cleanValue;

            $pattern = "/^#?\s*{$key}=.*$/m";
            $replacement = "{$key}={$formatted}";

            if (preg_match($pattern, $content)) {
                $content = (string) preg_replace_callback($pattern, static fn (): string => $replacement, $content, 1);
            } else {
                $content .= PHP_EOL.$replacement;
            }
        }

        file_put_contents($envPath, $content);
    }
}
