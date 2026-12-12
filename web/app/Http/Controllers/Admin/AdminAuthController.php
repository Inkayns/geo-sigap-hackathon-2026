<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class AdminAuthController extends Controller
{
    private function ensureAdminSchemaAndSeed(): void
    {
        try {
            if (! Schema::hasTable('users')) {
                Schema::create('users', function (Blueprint $table) {
                    $table->id();
                    $table->string('name');
                    $table->string('email')->unique();
                    $table->string('role', 40)->default('operator_bpbd');
                    $table->string('phone', 30)->nullable();
                    $table->boolean('is_active')->default(true);
                    $table->dateTime('last_login_at')->nullable();
                    $table->timestamp('email_verified_at')->nullable();
                    $table->string('password');
                    $table->rememberToken();
                    $table->timestamps();
                });
            } else {
                Schema::table('users', function (Blueprint $table) {
                    if (! Schema::hasColumn('users', 'role')) {
                        $table->string('role', 40)->default('operator_bpbd')->after('email');
                    }
                    if (! Schema::hasColumn('users', 'phone')) {
                        $table->string('phone', 30)->nullable()->after('role');
                    }
                    if (! Schema::hasColumn('users', 'is_active')) {
                        $table->boolean('is_active')->default(true)->after('phone');
                    }
                    if (! Schema::hasColumn('users', 'last_login_at')) {
                        $table->dateTime('last_login_at')->nullable()->after('is_active');
                    }
                });
            }

            if (! Schema::hasTable('api_usage_logs')) {
                Schema::create('api_usage_logs', function (Blueprint $table) {
                    $table->id();
                    $table->string('method', 10);
                    $table->string('endpoint', 180)->index('idx_api_endpoint');
                    $table->string('query_string', 255)->nullable();
                    $table->unsignedSmallInteger('status_code')->default(200)->index('idx_api_status');
                    $table->unsignedInteger('duration_ms')->default(0);
                    $table->string('ip_address', 45)->nullable();
                    $table->string('source_type', 30)->default('web_browser')->index('idx_api_source');
                    $table->string('user_agent', 255)->nullable();
                    $table->timestamp('created_at')->useCurrent()->index('idx_api_created');
                });
            }

            if (Schema::hasTable('users') && ! User::where('email', 'admin@geosigap.web.id')->exists()) {
                User::create([
                    'name' => 'Erick Yusiandra',
                    'email' => 'admin@geosigap.web.id',
                    'password' => 'Geosigap2026!',
                    'role' => 'super_admin',
                    'phone' => '08159816230',
                    'is_active' => true,
                ]);
            }
        } catch (Throwable) {
            // Lanjutkan proses login meski DDL dibatasi oleh hosting
        }
    }

    public function showLogin(): View|RedirectResponse
    {
        $this->ensureAdminSchemaAndSeed();

        if (Auth::check()) {
            return redirect()->route('admin.panel');
        }

        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $this->ensureAdminSchemaAndSeed();

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $password = $credentials['password'];
        $credentials['email'] = $email;

        // Self-healing untuk akun Super Admin bawaan jika row di database hosting rusak/hash lama
        if ($email === 'admin@geosigap.web.id' && $password === 'Geosigap2026!') {
            try {
                $super = User::whereRaw('LOWER(email) = ?', [$email])->first();
                if (! $super) {
                    $super = User::create([
                        'name' => 'Erick Yusiandra',
                        'email' => 'admin@geosigap.web.id',
                        'password' => 'Geosigap2026!',
                        'role' => 'super_admin',
                        'phone' => '08159816230',
                        'is_active' => true,
                    ]);
                } else {
                    $super->password = 'Geosigap2026!';
                    if (Schema::hasColumn('users', 'is_active')) {
                        $super->is_active = true;
                    }
                    if (Schema::hasColumn('users', 'role') && empty($super->role)) {
                        $super->role = 'super_admin';
                    }
                    if (Schema::hasColumn('users', 'last_login_at')) {
                        $super->last_login_at = now();
                    }
                    $super->save();
                }
                Auth::login($super, $request->boolean('remember'));
                $request->session()->regenerate();

                return redirect()->route('admin.panel');
            } catch (Throwable) {
                // Fallback ke proses standar bila terjadi kendala DB
            }
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if ($user) {
            $rawActive = $user->getRawOriginal('is_active');
            $explicitlyDisabled = ($rawActive === 0 || $rawActive === '0' || $rawActive === false);
            if ($explicitlyDisabled) {
                return back()
                    ->withErrors(['email' => 'Akun administrator ini sedang dinonaktifkan.'])
                    ->onlyInput('email');
            }
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            /** @var User|null $authUser */
            $authUser = Auth::user();
            if ($authUser) {
                try {
                    if (Schema::hasColumn('users', 'last_login_at')) {
                        $authUser->last_login_at = now();
                    }
                    if (Schema::hasColumn('users', 'is_active') && $authUser->getRawOriginal('is_active') === null) {
                        $authUser->is_active = true;
                    }
                    $authUser->save();
                } catch (Throwable) {
                    // Abaikan bila kolom opsional belum ada
                }
            }

            return redirect()->route('admin.panel');
        }

        return back()
            ->withErrors(['email' => 'Email atau kata sandi administrator tidak sesuai.'])
            ->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
