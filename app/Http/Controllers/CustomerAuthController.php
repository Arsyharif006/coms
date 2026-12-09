<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Autentikasi panel pelanggan (login & registrasi pembelian tiket online).
 */
class CustomerAuthController extends Controller
{
    /**
     * Halaman login pelanggan.
     */
    public function showLogin()
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->intended(route('guest.home'));
        }

        return view('user.login');
    }

    /**
     * Proses login pelanggan (email + password).
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        $credentials = $request->only('email', 'password');
        $credentials['is_active'] = true;

        if (Auth::guard('customer')->attempt($credentials, $request->filled('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('guest.home'))
                ->with('success', 'Selamat datang, '.Auth::guard('customer')->user()->username.'!');
        }

        return back()->with('error', 'Email atau password salah, atau akun nonaktif.')->withInput();
    }

    /**
     * Halaman registrasi pelanggan (username + email + password).
     */
    public function showRegister()
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->intended(route('guest.home'));
        }

        return view('user.register');
    }

    /**
     * Proses registrasi pelanggan, langsung masuk setelah berhasil.
     */
    public function register(Request $request)
    {
        $request->validate([
            'username' => [
                'required',
                'string',
                'min:3',
                'max:30',
                'regex:/^[a-zA-Z0-9_.]+$/',
                Rule::unique('customers', 'username'),
            ],
            'email' => ['required', 'email', Rule::unique('customers', 'email')],
            'password' => 'required|string|min:6|confirmed',
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, dan underscore.',
            'username.unique' => 'Username sudah dipakai pelanggan lain.',
            'email.unique' => 'Email sudah terdaftar. Silakan login.',
        ]);

        $customer = Customer::create([
            'name' => $request->string('username')->toString(),
            'username' => $request->string('username')->toString(),
            'email' => $request->string('email')->toString(),
            'password' => $request->string('password')->toString(),
            'is_active' => true,
        ]);

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->intended(route('guest.home'))
            ->with('success', 'Registrasi berhasil! Selamat datang, '.$customer->username.'.');
    }

    /**
     * Logout panel pelanggan.
     */
    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('guest.home')->with('success', 'Anda telah berhasil logout.');
    }
}
