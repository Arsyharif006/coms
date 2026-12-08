<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('settings.index', ['user' => auth()->user()]);
    }

    public function update(Request $r)
    {
        $user = auth()->user();

        $d = $r->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'current_password' => 'nullable|required_with:password',
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        if (!empty($d['password'])) {
            if (!Hash::check($d['current_password'], $user->password)) {
                return back()->with('error', 'Password saat ini salah.')->withInput();
            }
            $user->password = Hash::make($d['password']);
        }

        $user->name = $d['name'];
        $user->email = $d['email'];
        $user->save();

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
