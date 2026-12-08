@extends('layouts.app')
@section('title', 'Pengaturan Akun')
@section('breadcrumb', 'System / Settings')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="lux-card overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-borderdark bg-secondary/60">
            <h3 class="text-base font-bold text-primarytext">Profil Saya</h3>
            <p class="text-xs text-muted mt-0.5">Perbarui nama, email, atau kata sandi akun Anda</p>
        </div>

        <form action="{{ route('settings.update') }}" method="POST" class="p-6 sm:p-8 space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="lux-label">Nama <span class="text-dangerx">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="lux-input" required>
                    @error('name')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">Email <span class="text-dangerx">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="lux-input" required>
                    @error('email')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="pt-5 border-t border-borderdark space-y-5">
                <p class="text-xs font-bold uppercase tracking-widest text-gold">Ganti Password (Opsional)</p>
                <div>
                    <label class="lux-label">Password Saat Ini</label>
                    <input type="password" name="current_password" class="lux-input" autocomplete="current-password" placeholder="Masukkan password saat ini...">
                    @error('current_password')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="lux-label">Password Baru</label>
                        <input type="password" name="password" class="lux-input" autocomplete="new-password" placeholder="Minimal 6 karakter">
                        @error('password')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="lux-label">Konfirmasi Password Baru</label>
                        <input type="password" name="password_confirmation" class="lux-input" autocomplete="new-password" placeholder="Ulangi password baru">
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-borderdark flex justify-end">
                <button type="submit" class="btn-gold">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    <div class="lux-card p-6 text-sm text-secondarytext flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="font-semibold text-primarytext">Informasi Sistem</p>
            <p class="text-xs text-muted mt-0.5">{{ config('app.name') }} • Environment: {{ config('app.env') }}</p>
        </div>
        <span class="text-xs font-semibold px-3 py-1 rounded-lg bg-gold/15 text-gold border border-gold/30">
            Role: {{ auth()->user()->roles->first()->display_name ?? '-' }}
        </span>
    </div>
</div>
@endsection
