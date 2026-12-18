<?php

namespace App\Http\Controllers;

use App\Models\CustomerProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        // Mendukung input field name 'identity' maupun 'login' dari form
        $identityValue = $request->input('login', $request->input('identity'));
        $request->merge(['identity' => $identityValue]);

        $credentials = $request->validate([
            'identity' => ['required', 'string'], // Bisa email atau nomor HP
            'password' => ['required', 'string'],
        ], [
            'identity.required' => 'Email atau Nomor HP wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $identity = trim($credentials['identity']);

        $user = User::where('email', $identity)
            ->orWhere('phone', $identity)
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput(['login' => $identity, 'identity' => $identity])
                ->withErrors(['identity' => 'Email / Nomor HP atau kata sandi tidak sesuai.', 'login' => 'Email / Nomor HP atau kata sandi tidak sesuai.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput(['login' => $identity, 'identity' => $identity])
                ->withErrors(['identity' => 'Akun Anda sedang dinonaktifkan. Hubungi admin REV PICTURE.']);
        }

        $this->applyUserPostgresRole($user);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $this->redirectAfterLogin($user);
    }

    /**
     * Arahkan pengguna ke halaman otorisasi Google OAuth 2.0.
     */
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        $clientId = (string) config('services.google.client_id');
        $clientSecret = (string) config('services.google.client_secret');

        if ($clientId === '' || $clientSecret === '') {
            return redirect()->route('login')
                ->withErrors(['login' => 'Login dengan Google belum dikonfigurasi oleh admin server (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET belum diisi).']);
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $redirectUri = $this->resolveGoogleRedirectUri();

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    /**
     * Tangani callback OAuth 2.0 dari Google, sinkronkan akun, lalu login otomatis.
     */
    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('login')
                ->withErrors(['login' => 'Otorisasi Google dibatalkan atau ditolak.']);
        }

        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $receivedState = (string) $request->query('state', '');

        if ($expectedState === '' || ! hash_equals($expectedState, $receivedState)) {
            return redirect()->route('login')
                ->withErrors(['login' => 'Sesi login Google tidak valid atau telah kedaluwarsa. Silakan coba lagi.']);
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()->route('login')
                ->withErrors(['login' => 'Kode otorisasi Google tidak ditemukan.']);
        }

        $tokenResponse = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $this->resolveGoogleRedirectUri(),
        ]);

        if (! $tokenResponse->successful() || ! $tokenResponse->json('access_token')) {
            return redirect()->route('login')
                ->withErrors(['login' => 'Gagal memverifikasi token otorisasi Google. Silakan coba kembali.']);
        }

        $userInfoResponse = Http::withToken((string) $tokenResponse->json('access_token'))
            ->timeout(15)
            ->get('https://www.googleapis.com/oauth2/v3/userinfo');

        if (! $userInfoResponse->successful()) {
            return redirect()->route('login')
                ->withErrors(['login' => 'Gagal mengambil informasi profil akun Google.']);
        }

        $googleUser = $userInfoResponse->json();
        $googleId = (string) ($googleUser['sub'] ?? '');
        $email = strtolower(trim((string) ($googleUser['email'] ?? '')));
        $name = trim((string) ($googleUser['name'] ?? ''));
        $avatar = $googleUser['picture'] ?? null;

        if ($googleId === '' || $email === '') {
            return redirect()->route('login')
                ->withErrors(['login' => 'Akun Google tidak memberikan alamat email yang valid.']);
        }

        $user = DB::transaction(function () use ($googleId, $email, $name, $avatar) {
            $existing = User::where('google_id', $googleId)
                ->orWhere('email', $email)
                ->first();

            if ($existing) {
                $this->applyUserPostgresRole($existing);
                $existing->update([
                    'google_id' => $existing->google_id ?: $googleId,
                    'avatar' => $avatar ?: $existing->avatar,
                    'email_verified_at' => $existing->email_verified_at ?: now(),
                ]);

                return $existing;
            }

            $displayName = $name !== '' ? $name : Str::before($email, '@');

            $created = User::create([
                'name' => $displayName,
                'email' => $email,
                'google_id' => $googleId,
                'avatar' => $avatar,
                'email_verified_at' => now(),
                'password' => Hash::make(Str::random(32)),
                'role' => 'customer',
                'is_active' => true,
            ]);

            CustomerProfile::create([
                'user_id' => $created->id,
                'full_name' => $displayName,
                'phone_whatsapp' => '',
                'terms_accepted_at' => now(),
                'terms_version' => '1.0',
                'is_blacklisted' => false,
            ]);

            return $created;
        });

        if (! $user->is_active) {
            return redirect()->route('login')
                ->withErrors(['login' => 'Akun Anda sedang dinonaktifkan. Hubungi admin REV PICTURE.']);
        }

        $this->applyUserPostgresRole($user);
        Auth::login($user, true);
        $request->session()->regenerate();

        return $this->redirectAfterLogin($user);
    }

    /**
     * Sinkronkan role PostgreSQL dan app.current_user_id sebelum update/login user
     * pada request yang berawal sebagai guest.
     */
    protected function applyUserPostgresRole(User $user): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $pgRole = match ($user->role) {
            'owner' => 'role_rev_owner',
            'admin' => 'role_rev_admin',
            'crew' => 'role_rev_crew',
            default => 'role_rev_customer',
        };

        DB::statement("SET ROLE {$pgRole}");
        DB::select("SELECT set_config('app.current_user_id', ?, false)", [(string) $user->id]);
    }

    protected function resolveGoogleRedirectUri(): string
    {
        $configured = (string) config('services.google.redirect', '/auth/google/callback');

        if (Str::startsWith($configured, ['http://', 'https://'])) {
            return $configured;
        }

        return url($configured);
    }

    protected function redirectAfterLogin(User $user): RedirectResponse
    {
        if ($user->role === 'owner') {
            return redirect()->route('owner.dashboard')
                ->with('success', 'Selamat datang di Executive Dashboard, Owner!');
        } elseif ($user->role === 'admin') {
            return redirect()->route('admin.dashboard')
                ->with('success', 'Selamat bertugas di Shift Kasir & Admin, '.$user->name.'!');
        } elseif ($user->role === 'crew') {
            return redirect()->route('crew.dashboard')
                ->with('success', 'Selamat bertugas di Portal Crew & Operator Lapangan, '.$user->name.'!');
        }

        return redirect()->intended(route('catalog.index'))
            ->with('success', 'Selamat datang kembali, '.$user->name.'!');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
            'nik' => ['nullable', 'string', 'max:32', 'unique:customer_profiles,nik'],
            'instagram_handle' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'role' => 'customer',
                'is_active' => true,
            ]);

            CustomerProfile::create([
                'user_id' => $user->id,
                'full_name' => $data['name'],
                'nik' => $data['nik'] ?? null,
                'phone_whatsapp' => $data['phone'],
                'instagram_handle' => $data['instagram_handle'] ?? null,
                'address' => $data['address'] ?? null,
                'terms_accepted_at' => now(),
                'terms_version' => '1.0',
                'is_blacklisted' => false,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('catalog.index')
            ->with('success', 'Pendaftaran akun berhasil! Silakan pilih alat yang ingin disewa.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('catalog.index')
            ->with('success', 'Anda telah keluar dari akun.');
    }
}
