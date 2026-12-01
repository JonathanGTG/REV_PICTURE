<?php

namespace App\Http\Controllers;

use App\Models\CustomerProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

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
